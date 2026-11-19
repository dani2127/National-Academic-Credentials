<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * The phone-only "Scan the QR code" button: in the page but hidden until the script finds
 * a phone with a camera (resources/js/components/qr-scan.js), so desktop never shows it.
 */
class QrScanButtonTest extends TestCase
{
    public function test_home_and_verify_pages_have_a_hidden_scan_button_and_its_camera_window(): void
    {
        foreach ([route('home'), route('public.verify')] as $page) {
            $this->get($page)->assertOk()
                ->assertSee('data-qr-scan=', false)
                ->assertSeeInOrder(['data-qr-scan=', 'hidden>'], false)
                ->assertSee('<dialog id=', false)
                ->assertSee('data-verify-base="' . url('/verify') . '"', false)
                ->assertSee('This QR code is not from NACVS', false);
        }
    }
}
