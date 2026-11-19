<?php

namespace Tests\Feature;

use App\Models\Graduate;
use App\Services\CredentialWorkflowService;
use App\Services\QrCodeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Tests\Concerns\CreatesNacvsData;
use Tests\TestCase;

/**
 * The QR code and certificate PDF must work without stored files: Render's free plan
 * wipes the disk on every restart, and seeded demo credentials never had files.
 */
class CertificateFilesTest extends TestCase
{
    use RefreshDatabase, CreatesNacvsData;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
        Storage::fake('local');   // an empty disk: nothing was ever stored
    }

    private function verifiedGraduate(): Graduate
    {
        return $this->makeGraduate($this->makeInstitution(), [
            'status'             => Graduate::STATUS_MOE_APPROVED,
            'certificate_number' => 'ETH-2025-TU-000001',
            'moe_approved_at'    => now(),
        ]);
    }

    public function test_qr_code_encodes_the_public_verification_page(): void
    {
        $verified = $this->verifiedGraduate();

        $this->assertStringContainsString('<svg', app(QrCodeService::class)->svg($verified));
        // Not approved yet: no QR code
        $this->assertNull(app(QrCodeService::class)->svg($this->makeGraduate($verified->institution, ['status' => Graduate::STATUS_PENDING])));
    }

    public function test_result_page_shows_the_qr_code_without_a_stored_file(): void
    {
        $this->verifiedGraduate();

        // The QR code is part of the employer answer; the free answer is shorter
        $this->get(route('public.verify.show', 'ETH-2025-TU-000001'))
            ->assertOk()
            ->assertDontSee('data:image/svg+xml;base64,', false);

        $employer = $this->makeUser('employer');
        $this->makeSubscription($employer);
        $this->actingAs($employer)
            ->get(route('public.verify.show', 'ETH-2025-TU-000001'))
            ->assertOk()
            ->assertSee('data:image/svg+xml;base64,', false);
    }

    public function test_graduate_downloads_a_pdf_without_a_stored_file(): void
    {
        $graduate = $this->verifiedGraduate();
        $user = $this->makeUser('graduate');
        $graduate->update(['user_id' => $user->id]);

        $response = $this->actingAs($user)->get(route('graduate.credential.pdf'))
            ->assertOk()
            ->assertDownload('ETH-2025-TU-000001_certificate.pdf');
        $this->assertStringStartsWith('%PDF', $response->getContent());
    }

    public function test_emailed_download_link_serves_the_pdf(): void
    {
        $graduate = $this->verifiedGraduate();
        $url = URL::temporarySignedRoute('public.certificate.download', now()->addDay(), ['graduate' => $graduate->id]);

        $response = $this->get($url)->assertOk();
        $this->assertStringStartsWith('%PDF', $response->getContent());
    }

    public function test_ministry_approval_stores_a_real_qr_code_and_pdf(): void
    {
        $graduate = $this->makeGraduate($this->makeInstitution(), ['status' => Graduate::STATUS_VP_APPROVED]);

        app(CredentialWorkflowService::class)->ministryApprove($graduate, $this->makeUser('ministry-admin'));
        $graduate->refresh();

        // Generated after the status change, so neither file is empty
        $this->assertStringContainsString('<svg', Storage::disk('local')->get($graduate->qr_code_path));
        $this->assertStringStartsWith('%PDF', Storage::disk('local')->get($graduate->pdf_path));
    }
}
