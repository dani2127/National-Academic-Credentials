<?php

namespace Tests\Feature;

use App\Mail\CertificateIssued;
use App\Mail\FraudFlagRaised;
use App\Models\ErrorReport;
use App\Models\Graduate;
use App\Models\User;
use App\Services\CertificateNumberService;
use App\Services\FraudDetectionService;
use App\Services\PdfService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesNacvsData;
use Tests\TestCase;

/** Regressions for the Phase 2 bug review: files, reports, admin safety, numbering, demo mode. */
class Phase2RegressionTest extends TestCase
{
    use RefreshDatabase, CreatesNacvsData;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
        Storage::fake('local');
    }

    private function issuedGraduateWithPdf(): Graduate
    {
        Storage::disk('local')->put('credentials/ETH-2025-TU-000001.pdf', '%PDF-1.4 test');

        return $this->makeGraduate($this->makeInstitution(), [
            'status' => Graduate::STATUS_MOE_APPROVED,
            'certificate_number' => 'ETH-2025-TU-000001',
            'pdf_path' => 'credentials/ETH-2025-TU-000001.pdf',
        ]);
    }

    public function test_certificate_email_attaches_a_freshly_rendered_pdf(): void
    {
        $graduate = $this->issuedGraduateWithPdf()->load('institution');
        Storage::disk('local')->delete($graduate->pdf_path);   // e.g. wiped by a redeploy

        $this->mock(PdfService::class, fn ($mock) => $mock->shouldReceive('render')->andReturn('%PDF-1.4 fresh'));
        $mail = new CertificateIssued($graduate);

        $mail->assertHasAttachedData('%PDF-1.4 fresh', 'ETH-2025-TU-000001_certificate.pdf', ['mime' => 'application/pdf']);
    }

    public function test_graduate_can_download_their_pdf(): void
    {
        $graduate = $this->issuedGraduateWithPdf();
        $user = $this->makeUser('graduate');
        $graduate->update(['user_id' => $user->id]);

        $this->actingAs($user)->get(route('graduate.credential.pdf'))
            ->assertOk()
            ->assertDownload('ETH-2025-TU-000001_certificate.pdf');
    }

    public function test_graduate_can_report_an_error(): void
    {
        $graduate = $this->makeGraduate($this->makeInstitution());
        $user = $this->makeUser('graduate');
        $graduate->update(['user_id' => $user->id]);

        $this->actingAs($user)->post(route('graduate.errors.store'), [
            'field_name' => 'cgpa',
            'current_value' => '3.1',
            'correct_value' => '3.6',
            'description' => 'My CGPA is wrong',
        ])->assertRedirect(route('graduate.dashboard'));

        $report = ErrorReport::sole();
        $this->assertSame('cgpa', $report->field_in_error);
        $this->assertSame('3.6', $report->expected_value);
        $this->assertSame(ErrorReport::STATUS_OPEN, $report->status);
        $this->assertStringContainsString('3.1', $report->description);
    }

    public function test_admin_cannot_deactivate_or_demote_themselves(): void
    {
        $admin = $this->makeUser('super-admin');

        $this->actingAs($admin)->post(route('admin.users.toggle', $admin))->assertSessionHas('error');
        $this->actingAs($admin)->patch(route('admin.users.role', $admin), ['role' => 'employer'])->assertSessionHas('error');

        $admin->refresh();
        $this->assertTrue((bool) $admin->is_active);
        $this->assertTrue($admin->hasRole('super-admin'));
    }

    public function test_certificate_numbers_do_not_collide_after_a_soft_delete(): void
    {
        $hei = $this->makeInstitution();
        foreach ([1, 2, 3] as $n) {
            $this->makeGraduate($hei, ['certificate_number' => sprintf('ETH-2025-TU-%06d', $n), 'status' => Graduate::STATUS_MOE_APPROVED]);
        }
        Graduate::where('certificate_number', 'ETH-2025-TU-000002')->first()->delete();

        $next = app(CertificateNumberService::class)->generate($this->makeGraduate($hei)->load('institution'));

        $this->assertSame('ETH-2025-TU-000004', $next);
    }

    public function test_ministry_analytics_data_works_on_sqlite(): void
    {
        $this->makeGraduate($this->makeInstitution());

        $this->actingAs($this->makeUser('ministry-admin'))
            ->getJson(route('ministry.analytics.data'))
            ->assertOk()
            ->assertJsonPath('monthly.' . now()->month, 1);
    }

    public function test_fraud_flag_emails_ministry_admins(): void
    {
        Mail::fake();
        $ministry = $this->makeUser('ministry-admin');
        $graduate = $this->makeGraduate($this->makeInstitution());

        app(FraudDetectionService::class)->createFlag($graduate->id, 'suspicious_pattern', 'Searched 9 times');

        Mail::assertQueued(FraudFlagRaised::class, fn ($mail) => $mail->hasTo($ministry->email));
    }

    public function test_demo_password_reset_only_runs_in_demo_mode(): void
    {
        $admin = User::factory()->create(['email' => 'admin@nacvs.gov.et', 'password' => Hash::make('strong-real-password')]);

        config(['nacvs.demo_mode' => false]);
        $this->artisan('nacvs:reset-demo-passwords')->assertSuccessful();
        $this->assertTrue(Hash::check('strong-real-password', $admin->fresh()->password));

        config(['nacvs.demo_mode' => true, 'nacvs.demo_password' => 'demo-pass']);
        $this->artisan('nacvs:reset-demo-passwords')->assertSuccessful();
        $this->assertTrue(Hash::check('demo-pass', $admin->fresh()->password));
    }
}
