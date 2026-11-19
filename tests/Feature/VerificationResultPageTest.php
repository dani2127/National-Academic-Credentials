<?php

namespace Tests\Feature;

use App\Models\Graduate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesNacvsData;
use Tests\TestCase;

/** The public result page: helpful when nothing is found, and the fraud report really reaches the Ministry. */
class VerificationResultPageTest extends TestCase
{
    use RefreshDatabase, CreatesNacvsData;

    private function search(string $query)
    {
        return $this->post(route('public.verify.search'), ['search_type' => 'certificate_number', 'search_query' => $query]);
    }

    public function test_not_found_helps_and_reports_through_the_assistant(): void
    {
        $this->search('eth-2024-aau-999999')
            ->assertOk()
            ->assertSee('Not found in the national register')
            ->assertSee('Check the number again')
            ->assertSee('value="eth-2024-aau-999999"', false)               // the search box keeps what was typed
            ->assertSee('data-chat-ask="ETH-2024-AAU-999999"', false)       // the assistant checks it and offers a report
            ->assertDontSee('mailto:fraud@nacvs.gov.et', false);           // the old address did not exist
    }

    public function test_not_a_certificate_number_starts_the_fraud_conversation(): void
    {
        $this->search('search')->assertOk()
            ->assertSee('data-chat-ask="I want to report a fake certificate"', false);
    }

    public function test_verified_and_not_approved_results(): void
    {
        $hei = $this->makeInstitution();
        $this->makeGraduate($hei, ['student_id_number' => 'A', 'status' => Graduate::STATUS_MOE_APPROVED,
            'certificate_number' => 'ETH-2025-TU-000001', 'moe_approved_at' => now()]);
        $this->makeGraduate($hei, ['student_id_number' => 'B', 'status' => Graduate::STATUS_REVOKED,
            'certificate_number' => 'ETH-2025-TU-000002']);

        $this->search('ETH-2025-TU-000001')->assertSee('Credential verified')->assertDontSee('Report a suspected fake');
        $this->search('ETH-2025-TU-000002')->assertSee('Not approved yet')->assertSee('Revoked');
    }

    public function test_search_form_is_simple_for_the_public_and_shows_quota_errors(): void
    {
        $this->get(route('public.verify'))->assertOk()
            ->assertSee('<input type="hidden" name="search_type" value="certificate_number">', false)  // no one-option dropdown
            ->assertDontSee('id="type-fayda"', false)
            ->assertSee('Printed on the certificate');

        $this->withSession(['error' => 'No verifications left'])->get(route('public.verify'))->assertSee('No verifications left');
    }
}
