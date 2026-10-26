<?php

namespace Tests\Feature;

use App\Models\Graduate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesNacvsData;
use Tests\TestCase;

class CertificateDeliveryTest extends TestCase
{
    use RefreshDatabase, CreatesNacvsData;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
    }

    private function issuedGraduate(string $hei = 'AAU'): Graduate
    {
        return $this->makeGraduate($this->makeInstitution($hei), [
            'status' => Graduate::STATUS_MOE_APPROVED,
            'certificate_number' => "ETH-2025-{$hei}-000001",
        ]);
    }

    public function test_ministry_can_dispatch_then_deliver(): void
    {
        $graduate = $this->issuedGraduate();
        $ministry = $this->makeUser('ministry-admin');

        $this->actingAs($ministry)->post(route('ministry.credentials.delivery.dispatch', $graduate))->assertSessionHas('success');
        $this->actingAs($ministry)->post(route('ministry.credentials.delivery.deliver', $graduate))->assertSessionHas('success');

        $graduate->refresh();
        $this->assertNotNull($graduate->certificate_dispatched_at);
        $this->assertNotNull($graduate->certificate_delivered_at);
    }

    public function test_hei_admin_can_track_their_own_graduates(): void
    {
        $graduate = $this->issuedGraduate();
        $admin = $this->makeUser('hei-admin', $graduate->institution);

        $this->actingAs($admin)->post(route('hei.graduates.delivery.dispatch', $graduate))->assertSessionHas('success');

        $this->assertNotNull($graduate->fresh()->certificate_dispatched_at);
    }

    public function test_hei_admin_cannot_track_another_institutions_graduate(): void
    {
        $graduate = $this->issuedGraduate('AAU');
        $otherAdmin = $this->makeUser('hei-admin', $this->makeInstitution('JU'));

        $this->actingAs($otherAdmin)->post(route('hei.graduates.delivery.dispatch', $graduate))->assertForbidden();

        $this->assertNull($graduate->fresh()->certificate_dispatched_at);
    }

    public function test_cannot_deliver_before_dispatch(): void
    {
        $graduate = $this->issuedGraduate();

        $this->actingAs($this->makeUser('ministry-admin'))
            ->post(route('ministry.credentials.delivery.deliver', $graduate))
            ->assertSessionHas('error');

        $this->assertNull($graduate->fresh()->certificate_delivered_at);
    }
}
