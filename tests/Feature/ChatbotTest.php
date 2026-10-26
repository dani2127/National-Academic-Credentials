<?php

namespace Tests\Feature;

use App\Models\ChatbotEscalation;
use App\Models\Graduate;
use App\Models\Verification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesNacvsData;
use Tests\TestCase;

class ChatbotTest extends TestCase
{
    use RefreshDatabase, CreatesNacvsData;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.groq.api_key' => null]); // never call the real AI in tests
    }

    public function test_certificate_number_is_looked_up_even_when_a_keyword_matches(): void
    {
        $this->makeGraduate($this->makeInstitution(), [
            'status' => Graduate::STATUS_MOE_APPROVED,
            'certificate_number' => 'ETH-2025-TU-000001',
        ]);

        $this->postJson(route('chatbot.message'), ['message' => 'Please verify certificate ETH-2025-TU-000001'])
            ->assertOk()
            ->assertJsonPath('type', 'database')
            ->assertJsonFragment(['type' => 'database']);

        $this->assertSame(1, Verification::where('search_type', 'chatbot')->where('was_valid', true)->count());
    }

    public function test_unverified_credential_does_not_reveal_the_holder(): void
    {
        $this->makeGraduate($this->makeInstitution(), [
            'status' => Graduate::STATUS_VP_APPROVED,
            'certificate_number' => 'ETH-2025-TU-000002',
        ]);

        $reply = $this->postJson(route('chatbot.message'), ['message' => 'ETH-2025-TU-000002'])->json('reply');

        $this->assertStringContainsString('Not a verified credential', $reply);
        $this->assertStringNotContainsString('Abebe', $reply);
    }

    public function test_fraud_report_is_recorded_without_a_prior_conversation(): void
    {
        $this->postJson(route('chatbot.report-fraud'), ['cert_number' => 'ETH-9999-XX-000001', 'details' => 'Looks forged'])
            ->assertOk();

        $this->assertSame(1, ChatbotEscalation::where('escalation_type', 'fraud_officer')->count());
    }
}
