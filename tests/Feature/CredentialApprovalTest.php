<?php

namespace Tests\Feature;

use App\Mail\CertificateIssued;
use App\Models\Graduate;
use Illuminate\Foundation\Testing\RefreshDatabase;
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

    public function test_hei_admin_rejection_is_recorded_as_hei_rejected(): void
    {
        $hei = $this->makeInstitution();
        $graduate = $this->makeGraduate($hei, ['status' => Graduate::STATUS_VP_APPROVED]);

        $this->actingAs($this->makeUser('hei-admin', $hei))
            ->post(route('hei.graduates.reject', $graduate), ['remarks' => 'Wrong CGPA']);

        $graduate->refresh();
        $this->assertSame(Graduate::STATUS_HEI_REJECTED, $graduate->status);
        $this->assertSame('Rejected by HEI Admin', $graduate->status_label);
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
