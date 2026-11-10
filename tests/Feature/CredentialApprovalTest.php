<?php

namespace Tests\Feature;

use App\Mail\CertificateIssued;
use App\Models\Graduate;
use App\Services\PdfService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesNacvsData;
use Tests\TestCase;

class CredentialApprovalTest extends TestCase
{
    use RefreshDatabase, CreatesNacvsData;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
        Storage::fake('local');
        Mail::fake();
    }

    public function test_full_chain_dean_then_vp_then_ministry_issues_certificate(): void
    {
        $hei = $this->makeInstitution();
        $graduate = $this->makeGraduate($hei);

        $this->actingAs($this->makeUser('hei-dean', $hei))
            ->post(route('hei.graduates.approve', $graduate));
        $this->assertSame(Graduate::STATUS_DEAN_APPROVED, $graduate->fresh()->status);

        $this->actingAs($this->makeUser('hei-vp', $hei))
            ->post(route('hei.graduates.approve', $graduate));
        $this->assertSame(Graduate::STATUS_VP_APPROVED, $graduate->fresh()->status);

        $this->actingAs($this->makeUser('ministry-admin'))
            ->post(route('ministry.credentials.approve', $graduate))
            ->assertRedirect(route('ministry.credentials.pending'));

        $graduate->refresh();
        $this->assertSame(Graduate::STATUS_MOE_APPROVED, $graduate->status);
        $this->assertNotEmpty($graduate->certificate_number);
        Storage::disk('local')->assertExists($graduate->qr_code_path);
        Storage::disk('local')->assertExists($graduate->pdf_path);
        Mail::assertQueued(CertificateIssued::class, fn ($mail) => $mail->hasTo('abebe@example.com'));
        $this->assertSame(3, $graduate->approvalWorkflows()->count());
    }

    public function test_vp_cannot_skip_the_dean(): void
    {
        $hei = $this->makeInstitution();
        $graduate = $this->makeGraduate($hei);

        $this->actingAs($this->makeUser('hei-vp', $hei))
            ->post(route('hei.graduates.approve', $graduate))
            ->assertSessionHas('error');

        $this->assertSame(Graduate::STATUS_PENDING, $graduate->fresh()->status);
    }

    public function test_ministry_cannot_approve_a_record_the_institution_has_not_approved(): void
    {
        $hei = $this->makeInstitution();
        $graduate = $this->makeGraduate($hei);

        $this->actingAs($this->makeUser('ministry-admin'))
            ->post(route('ministry.credentials.approve', $graduate))
            ->assertSessionHas('error');

        $graduate->refresh();
        $this->assertSame(Graduate::STATUS_PENDING, $graduate->status);
        $this->assertNull($graduate->certificate_number);
    }

    public function test_ministry_cannot_reapprove_and_change_the_certificate_number(): void
    {
        $hei = $this->makeInstitution();
        $graduate = $this->makeGraduate($hei, [
            'status' => Graduate::STATUS_MOE_APPROVED,
            'certificate_number' => 'ETH-2025-TU-000001',
        ]);

        $this->actingAs($this->makeUser('ministry-admin'))
            ->post(route('ministry.credentials.approve', $graduate))
            ->assertSessionHas('error');

        $this->assertSame('ETH-2025-TU-000001', $graduate->fresh()->certificate_number);
    }

    public function test_hei_admin_manages_but_does_not_approve_or_reject(): void
    {
        $hei = $this->makeInstitution();
        $graduate = $this->makeGraduate($hei, ['status' => Graduate::STATUS_VP_APPROVED]);
        $admin = $this->makeUser('hei-admin', $hei);

        $this->actingAs($admin)->post(route('hei.graduates.approve', $graduate))->assertForbidden();
        $this->actingAs($admin)->post(route('hei.graduates.reject', $graduate), ['remarks' => 'Wrong CGPA'])->assertForbidden();
        $this->actingAs($admin)->get(route('hei.approvals'))->assertForbidden();
        $this->assertSame(Graduate::STATUS_VP_APPROVED, $graduate->fresh()->status);
    }

    public function test_super_admin_rejection_is_recorded_as_rejected_by_university(): void
    {
        $graduate = $this->makeGraduate($this->makeInstitution(), ['status' => Graduate::STATUS_VP_APPROVED]);

        $this->actingAs($this->makeUser('super-admin'))
            ->post(route('hei.graduates.reject', $graduate), ['remarks' => 'Wrong CGPA']);

        $graduate->refresh();
        $this->assertSame(Graduate::STATUS_HEI_REJECTED, $graduate->status);
        $this->assertSame('Rejected by University', $graduate->status_label);
    }

    public function test_dean_cannot_reject_a_record_already_past_their_stage(): void
    {
        $hei = $this->makeInstitution();
        $graduate = $this->makeGraduate($hei, ['status' => Graduate::STATUS_VP_APPROVED]);

        $this->actingAs($this->makeUser('hei-dean', $hei))
            ->post(route('hei.graduates.reject', $graduate), ['remarks' => 'Too late'])
            ->assertSessionHas('error');

        $this->assertSame(Graduate::STATUS_VP_APPROVED, $graduate->fresh()->status);
    }

    public function test_failed_pdf_generation_leaves_the_record_untouched(): void
    {
        $graduate = $this->makeGraduate($this->makeInstitution(), ['status' => Graduate::STATUS_VP_APPROVED]);
        $this->mock(PdfService::class)->shouldReceive('generateCertificate')->andThrow(new RuntimeException('PDF engine down'));

        $this->withoutExceptionHandling();
        try {
            $this->actingAs($this->makeUser('ministry-admin'))
                ->post(route('ministry.credentials.approve', $graduate));
            $this->fail('Expected the PDF failure to surface');
        } catch (RuntimeException $e) {
            $this->assertSame('PDF engine down', $e->getMessage());
        }

        $graduate->refresh();
        $this->assertSame(Graduate::STATUS_VP_APPROVED, $graduate->status);
        $this->assertNull($graduate->certificate_number);
        $this->assertNull($graduate->qr_code_path);
        $this->assertEmpty(Storage::disk('local')->allFiles());
        Mail::assertNothingQueued();
    }

    public function test_approved_credential_cannot_be_edited(): void
    {
        $hei = $this->makeInstitution();
        $graduate = $this->makeGraduate($hei, ['status' => Graduate::STATUS_MOE_APPROVED]);
        $registrar = $this->makeUser('hei-registrar', $hei);

        $this->actingAs($registrar)->get(route('hei.graduates.edit', $graduate))->assertForbidden();
        $this->actingAs($registrar)->put(route('hei.graduates.update', $graduate), [
            'first_name' => 'Changed', 'last_name' => 'Kebede', 'program_name' => 'CS',
            'field_of_study' => 'Computing', 'degree_type' => 'BSc',
            'graduation_year' => '2025', 'graduation_date' => '2025-07-01',
        ])->assertForbidden();

        $this->assertSame('Abebe', $graduate->fresh()->first_name);
    }

    public function test_only_issued_credentials_can_be_revoked(): void
    {
        $hei = $this->makeInstitution();
        $pending = $this->makeGraduate($hei);
        $issued = $this->makeGraduate($hei, ['status' => Graduate::STATUS_MOE_APPROVED, 'certificate_number' => 'ETH-2025-TU-000003']);
        $ministry = $this->makeUser('ministry-admin');

        $this->actingAs($ministry)->post(route('ministry.credentials.revoke', $pending), ['remarks' => 'x'])->assertSessionHas('error');
        $this->actingAs($ministry)->post(route('ministry.credentials.revoke', $issued), ['remarks' => 'Forged'])->assertSessionHas('success');

        $this->assertSame(Graduate::STATUS_PENDING, $pending->fresh()->status);
        $this->assertSame(Graduate::STATUS_REVOKED, $issued->fresh()->status);
    }

    public function test_staff_cannot_act_on_another_institutions_graduate(): void
    {
        $graduate = $this->makeGraduate($this->makeInstitution('AAU'));
        $otherDean = $this->makeUser('hei-dean', $this->makeInstitution('JU'));

        $this->actingAs($otherDean)
            ->post(route('hei.graduates.approve', $graduate))
            ->assertForbidden();

        $this->assertSame(Graduate::STATUS_PENDING, $graduate->fresh()->status);
    }
}
