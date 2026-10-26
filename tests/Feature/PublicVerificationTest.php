<?php

namespace Tests\Feature;

use App\Models\Graduate;
use App\Models\Verification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesNacvsData;
use Tests\TestCase;

class PublicVerificationTest extends TestCase
{
    use RefreshDatabase, CreatesNacvsData;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
    }

    public function test_anyone_can_verify_an_approved_certificate(): void
    {
        $this->makeGraduate($this->makeInstitution(), [
            'status' => Graduate::STATUS_MOE_APPROVED,
            'certificate_number' => 'ETH-2025-TU-000001',
        ]);

        $this->post(route('public.verify.search'), [
            'search_type' => 'certificate_number',
            'search_query' => 'ETH-2025-TU-000001',
        ])->assertOk()->assertSee('Abebe');

        $log = Verification::latest('id')->first();
        $this->assertTrue((bool) $log->was_found);
        $this->assertTrue((bool) $log->was_valid);
    }

    public function test_unknown_certificate_is_logged_as_not_found(): void
    {
        $this->post(route('public.verify.search'), [
            'search_type' => 'certificate_number',
            'search_query' => 'ETH-0000-XX-999999',
        ])->assertOk();

        $this->assertFalse((bool) Verification::latest('id')->first()->was_found);
    }

    public function test_revoked_certificate_is_found_but_not_valid(): void
    {
        $this->makeGraduate($this->makeInstitution(), [
            'status' => Graduate::STATUS_REVOKED,
            'certificate_number' => 'ETH-2025-TU-000002',
        ]);

        $this->get(route('public.verify.show', 'ETH-2025-TU-000002'))->assertOk();

        $log = Verification::latest('id')->first();
        $this->assertTrue((bool) $log->was_found);
        $this->assertFalse((bool) $log->was_valid);
    }

    public function test_employer_without_a_subscription_is_turned_away(): void
    {
        $employer = $this->makeUser('employer');

        $this->actingAs($employer)
            ->from(route('public.verify'))
            ->post(route('public.verify.search'), [
                'search_type' => 'certificate_number',
                'search_query' => 'ETH-2025-TU-000001',
            ])->assertSessionHas('error');

        $this->assertSame(0, Verification::count());
    }

    public function test_employer_lookup_uses_one_unit_of_quota(): void
    {
        $employer = $this->makeUser('employer');
        $subscription = $this->makeSubscription($employer);

        $this->actingAs($employer)->post(route('public.verify.search'), [
            'search_type' => 'certificate_number',
            'search_query' => 'ETH-2025-TU-000001',
        ])->assertOk();

        $this->assertSame(1, $subscription->fresh()->quota_used);
    }
}
