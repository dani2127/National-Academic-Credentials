<?php

namespace Tests\Feature;

use App\Models\ErrorReport;
use App\Models\Graduate;
use App\Models\GraduateCorrection;
use App\Models\HigherEducationInstitution;
use App\Models\User;
use App\Support\NavigationMenu;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesNacvsData;
use Tests\TestCase;

/**
 * A graduate's error report becomes a real fix: the registrar or HEI Admin corrects the record,
 * and an issued credential is only changed after the Dean, the VP and the Ministry approve.
 */
class CorrectionFlowTest extends TestCase
{
    use RefreshDatabase, CreatesNacvsData;

    private HigherEducationInstitution $aau;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
        Storage::fake('local');

        // Real (in-memory) mailer, so the plain emails to the graduate can be read back
        config(['mail.default' => 'array']);
        Mail::clearResolvedInstances();
        app()->forgetInstance('mail.manager');
        app()->forgetInstance('mailer');

        $this->aau = $this->makeInstitution('AAU');
    }

    private function issued(array $overrides = []): Graduate
    {
        return $this->makeGraduate($this->aau, array_merge([
            'status' => Graduate::STATUS_MOE_APPROVED, 'certificate_number' => 'ETH-2025-AAU-000001',
            'moe_approved_at' => now(), 'cgpa' => 3.2, 'email' => 'abebe@example.com',
        ], $overrides));
    }

    private function report(Graduate $graduate, string $field = 'cgpa', string $expected = '3.45'): ErrorReport
    {
        return ErrorReport::create([
            'graduate_id' => $graduate->id, 'field_in_error' => $field, 'expected_value' => $expected,
            'description' => 'My CGPA is wrong', 'status' => ErrorReport::STATUS_OPEN,
        ]);
    }

    private function correct(User $by, ErrorReport $report, string $value = '3.45', string $field = 'cgpa')
    {
        return $this->actingAs($by)->post(route('hei.error-reports.correct', $report), [
            'field' => $field, 'new_value' => $value, 'reason' => 'Checked the final grade sheet.',
        ]);
    }

    /** Emails sent so far: [to => text]. */
    private function mails(): array
    {
        return app('mailer')->getSymfonyTransport()->messages()
            ->map(fn ($m) => [$m->getOriginalMessage()->getTo()[0]->getAddress(), $m->getOriginalMessage()->getTextBody()])
            ->all();
    }

    private function badge(User $user, string $route): ?int
    {
        foreach ((new NavigationMenu($user))->sections() as $section) {
            foreach ($section['items'] as $item) {
                if ($item['route'] === $route) {
                    return $item['badge']['count'] ?? null;
                }
            }
        }

        return null;
    }

    public function test_an_issued_credential_is_corrected_only_after_dean_vp_and_ministry(): void
    {
        $graduate = $this->issued();
        $report = $this->report($graduate);
        $registrar = $this->makeUser('hei-registrar', $this->aau);
        $dean = $this->makeUser('hei-dean', $this->aau);
        $vp = $this->makeUser('hei-vp', $this->aau);
        $ministry = $this->makeUser('ministry-admin');

        $this->correct($registrar, $report)->assertSessionHas('success');
        $correction = GraduateCorrection::sole();
        $this->assertSame(GraduateCorrection::AWAITING_DEAN, $correction->status);
        $this->assertSame('3.2', $correction->old_value);
        $this->assertSame(3.2, $graduate->fresh()->cgpa);                 // nothing changes yet
        $this->assertSame(ErrorReport::STATUS_UNDER_REVIEW, $report->fresh()->status);

        $this->actingAs($dean)->post(route('hei.corrections.approve', $correction))->assertSessionHas('success');
        $this->actingAs($vp)->post(route('hei.corrections.approve', $correction))->assertSessionHas('success');
        $this->assertSame(GraduateCorrection::AWAITING_MINISTRY, $correction->fresh()->status);
        $this->assertSame(3.2, $graduate->fresh()->cgpa);

        $this->actingAs($ministry)->post(route('ministry.corrections.approve', $correction))->assertSessionHas('success');

        $graduate->refresh();
        $this->assertSame(3.45, $graduate->cgpa);
        $this->assertSame('ETH-2025-AAU-000001', $graduate->certificate_number);   // same number
        $this->assertNotNull($graduate->corrected_at);
        Storage::disk('local')->assertExists($graduate->pdf_path);              // certificate made again
        $this->assertSame(ErrorReport::STATUS_RESOLVED, $report->fresh()->status);
        $this->assertDatabaseHas('approval_workflows', ['graduate_id' => $graduate->id, 'action' => 'corrected', 'stage' => 'moe']);

        $this->assertContains('abebe@example.com', array_column($this->mails(), 0));
        $this->assertStringContainsString('corrected', collect($this->mails())->last()[1]);

        // The public check shows the corrected data and when it changed
        auth()->logout();
        $this->get(route('public.verify.show', 'ETH-2025-AAU-000001'))->assertOk()->assertSee(__('Corrected on'));
    }

    public function test_the_same_person_cannot_approve_two_steps(): void
    {
        $report = $this->report($this->issued());
        $deanAndRegistrar = $this->makeUser('hei-registrar', $this->aau);
        $deanAndRegistrar->assignRole('hei-dean');

        $this->correct($deanAndRegistrar, $report);
        $this->actingAs($deanAndRegistrar)->post(route('hei.corrections.approve', GraduateCorrection::sole()))->assertSessionHas('error');
        $this->assertSame(GraduateCorrection::AWAITING_DEAN, GraduateCorrection::sole()->status);
    }

    public function test_another_universitys_dean_cannot_decide(): void
    {
        $report = $this->report($this->issued());
        $this->correct($this->makeUser('hei-admin', $this->aau), $report);
        $otherDean = $this->makeUser('hei-dean', $this->makeInstitution('JU'));

        $this->actingAs($otherDean)->post(route('hei.corrections.approve', GraduateCorrection::sole()))->assertNotFound();
        $this->assertSame(GraduateCorrection::AWAITING_DEAN, GraduateCorrection::sole()->status);
    }

    public function test_a_rejected_correction_changes_nothing_and_tells_the_graduate(): void
    {
        $graduate = $this->issued();
        $report = $this->report($graduate);
        $this->correct($this->makeUser('hei-registrar', $this->aau), $report);

        $this->actingAs($this->makeUser('hei-dean', $this->aau))
            ->post(route('hei.corrections.reject', GraduateCorrection::sole()), ['note' => 'The grade sheet says 3.2.'])
            ->assertSessionHas('success');

        $this->assertSame(GraduateCorrection::REJECTED, GraduateCorrection::sole()->status);
        $this->assertSame(3.2, $graduate->fresh()->cgpa);
        $this->assertSame(ErrorReport::STATUS_DISMISSED, $report->fresh()->status);
        $this->assertStringContainsString('The grade sheet says 3.2.', collect($this->mails())->last()[1]);
    }

    public function test_a_record_not_yet_approved_is_fixed_at_once(): void
    {
        $graduate = $this->makeGraduate($this->aau, ['status' => Graduate::STATUS_PENDING, 'first_name' => 'Abeb']);
        $report = $this->report($graduate, 'first_name', 'Abebe');

        $this->correct($this->makeUser('hei-admin', $this->aau), $report, 'Abebe', 'first_name')->assertSessionHas('success');

        $this->assertSame('Abebe', $graduate->fresh()->first_name);
        $this->assertSame(Graduate::STATUS_PENDING, $graduate->fresh()->status);
        $this->assertSame(ErrorReport::STATUS_RESOLVED, $report->fresh()->status);
    }

    public function test_a_record_approved_by_the_dean_goes_back_to_the_dean(): void
    {
        $dean = $this->makeUser('hei-dean', $this->aau);
        $graduate = $this->makeGraduate($this->aau, ['status' => Graduate::STATUS_DEAN_APPROVED, 'dean_approved_by' => $dean->id, 'dean_approved_at' => now(), 'cgpa' => 3.2]);
        $report = $this->report($graduate);

        $this->correct($this->makeUser('hei-registrar', $this->aau), $report)->assertSessionHas('success');

        $graduate->refresh();
        $this->assertSame(3.45, $graduate->cgpa);
        $this->assertSame(Graduate::STATUS_PENDING, $graduate->status);
        $this->assertNull($graduate->dean_approved_by);
    }

    public function test_dismissing_tells_the_graduate_why(): void
    {
        $report = $this->report($this->issued());

        $this->actingAs($this->makeUser('hei-registrar', $this->aau))
            ->post(route('hei.error-reports.dismiss', $report), ['resolution_note' => 'Our grade sheet confirms 3.2.'])
            ->assertSessionHas('success');

        $this->assertSame(ErrorReport::STATUS_DISMISSED, $report->fresh()->status);
        [$to, $text] = collect($this->mails())->last();
        $this->assertSame('abebe@example.com', $to);
        $this->assertStringContainsString('Our grade sheet confirms 3.2.', $text);
    }

    public function test_bad_values_revoked_credentials_and_a_second_correction_are_refused(): void
    {
        $registrar = $this->makeUser('hei-registrar', $this->aau);

        $this->correct($registrar, $this->report($this->issued()), '5.2')->assertSessionHasErrors('new_value');

        $revoked = $this->issued(['status' => Graduate::STATUS_REVOKED, 'certificate_number' => 'ETH-2025-AAU-000009', 'email' => 'x@example.com']);
        $this->correct($registrar, $this->report($revoked))->assertSessionHas('error');

        $graduate = $this->issued(['certificate_number' => 'ETH-2025-AAU-000002', 'email' => 'y@example.com']);
        $this->correct($registrar, $this->report($graduate));
        $this->correct($registrar, $this->report($graduate, 'first_name', 'Abebe2'), 'Abebe2', 'first_name')->assertSessionHas('error');

        $this->assertSame(1, GraduateCorrection::count());
    }

    public function test_menus_show_a_count_for_new_reports_and_waiting_corrections(): void
    {
        $admin = $this->makeUser('hei-admin', $this->aau);
        $dean = $this->makeUser('hei-dean', $this->aau);
        $ministry = $this->makeUser('ministry-admin');
        $report = $this->report($this->issued());
        $this->report($this->makeGraduate($this->makeInstitution('JU')));   // another university

        $this->assertSame(1, $this->badge($admin, 'hei.error-reports.index'));
        $this->assertSame(2, $this->badge($ministry, 'ministry.error-reports.index'));
        $this->assertNull($this->badge($dean, 'hei.corrections.index'));

        $this->correct($admin, $report);

        $this->assertNull($this->badge($admin, 'hei.error-reports.index'));   // someone acted on it
        $this->assertSame(1, $this->badge($dean, 'hei.corrections.index'));
        $this->assertNull($this->badge($ministry, 'ministry.corrections.index'));   // not the Ministry's turn yet
    }
}
