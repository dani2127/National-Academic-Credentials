<?php

namespace Tests\Feature;

use App\Models\Graduate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesNacvsData;
use Tests\TestCase;

/** The graduate's "My QR Code" page: a real page with download, print and copy, not a bare image. */
class GraduateQrPageTest extends TestCase
{
    use RefreshDatabase, CreatesNacvsData;

    private function graduateUser(string $status)
    {
        $this->seedRoles();
        $user = $this->makeUser('graduate');
        $this->makeGraduate($this->makeInstitution(), [
            'user_id' => $user->id, 'status' => $status,
            'certificate_number' => 'ETH-2025-TU-000001', 'moe_approved_at' => now(),
        ]);

        return $user;
    }

    public function test_the_qr_page_shows_the_code_and_what_to_do_with_it(): void
    {
        $this->actingAs($this->graduateUser(Graduate::STATUS_MOE_APPROVED))
            ->get(route('graduate.credential.qr'))->assertOk()
            ->assertSee('<svg', false)
            ->assertSee('ETH-2025-TU-000001')
            ->assertSee('Download QR code')
            ->assertSee(route('graduate.credential.qr.svg'), false)
            ->assertSee(route('public.verify.show', 'ETH-2025-TU-000001'), false);
    }

    public function test_the_download_is_an_svg_file(): void
    {
        $this->actingAs($this->graduateUser(Graduate::STATUS_MOE_APPROVED))
            ->get(route('graduate.credential.qr.svg'))->assertOk()
            ->assertHeader('Content-Type', 'image/svg+xml')
            ->assertHeader('Content-Disposition', 'attachment; filename="ETH-2025-TU-000001-qr.svg"');
    }

    public function test_no_qr_before_the_ministry_approves(): void
    {
        $user = $this->graduateUser(Graduate::STATUS_VP_APPROVED);
        $this->actingAs($user)->get(route('graduate.credential.qr'))->assertNotFound();
        $this->actingAs($user)->get(route('graduate.credential.qr.svg'))->assertNotFound();
    }
}
