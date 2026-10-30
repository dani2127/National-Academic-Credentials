<?php

namespace Tests\Feature;

use App\Models\Graduate;
use App\Models\SubscriptionPayment;
use App\Models\User;
use App\Services\PaymentService;
use App\Services\SubscriptionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\CreatesNacvsData;
use Tests\TestCase;

/** Regressions for the Phase 3 security review. */
class Phase3SecurityTest extends TestCase
{
    use RefreshDatabase, CreatesNacvsData;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
    }

    // ── Demo accounts and the first admin ────────────────────────────────

    public function test_demo_accounts_are_only_seeded_in_demo_mode(): void
    {
        config(['nacvs.demo_mode' => false]);
        $this->seed();
        $this->assertFalse(User::where('email', 'admin@nacvs.gov.et')->exists());

        config(['nacvs.demo_mode' => true]);
        $this->seed();
        $this->assertTrue(User::where('email', 'admin@nacvs.gov.et')->exists());
    }

    public function test_create_admin_command_requires_a_strong_password(): void
    {
        $this->artisan('nacvs:create-admin', ['--email' => 'boss@moe.gov.et'])
            ->expectsQuestion('Password (at least 12 characters, letters and numbers)', 'short')
            ->expectsQuestion('Confirm password', 'short')
            ->assertFailed();
        $this->assertFalse(User::where('email', 'boss@moe.gov.et')->exists());

        $this->artisan('nacvs:create-admin', ['--email' => 'boss@moe.gov.et'])
            ->expectsQuestion('Password (at least 12 characters, letters and numbers)', 'Very-strong-pass-2026')
            ->expectsQuestion('Confirm password', 'Very-strong-pass-2026')
            ->assertSuccessful();

        $admin = User::where('email', 'boss@moe.gov.et')->sole();
        $this->assertTrue($admin->hasRole('super-admin'));
        $this->assertTrue($admin->hasVerifiedEmail());
    }

    // ── Payments are processed once ──────────────────────────────────────

    public function test_a_renewal_payment_cannot_be_approved_twice(): void
    {
        $this->seedPlans();
        $employer = $this->makeUser('employer');
        $subscription = $this->makeSubscription($employer, ['expires_at' => now()->addDays(10)]);
        $payment = app(SubscriptionService::class)->renewSubscription($subscription, 'bank_transfer');
        $ministry = $this->makeUser('ministry-admin');

        $this->actingAs($ministry)->post(route('ministry.payments.verify', $payment), ['action' => 'approve'])->assertSessionHas('success');
        $expiryAfterFirst = $subscription->fresh()->expires_at->timestamp;

        $this->actingAs($ministry)->post(route('ministry.payments.verify', $payment), ['action' => 'approve'])->assertSessionHas('error');
        $this->assertSame($expiryAfterFirst, $subscription->fresh()->expires_at->timestamp, 'only one month added');
    }

    public function test_failed_or_pending_payments_cannot_be_approved_or_refunded_wrongly(): void
    {
        $this->seedPlans();
        $employer = $this->makeUser('employer');
        $failed = app(SubscriptionService::class)->createSubscription($employer, 'basic', 'monthly', 'bank_transfer')['payment'];
        $failed->markAsFailed('bad receipt');
        $ministry = $this->makeUser('ministry-admin');

        $this->actingAs($ministry)->post(route('ministry.payments.verify', $failed), ['action' => 'approve'])->assertSessionHas('error');
        $this->assertSame(SubscriptionPayment::STATUS_FAILED, $failed->fresh()->status);

        $pending = app(SubscriptionService::class)->createSubscription($this->makeUser('employer'), 'basic', 'monthly', 'bank_transfer')['payment'];
        $this->expectException(\App\Exceptions\WorkflowException::class);
        app(PaymentService::class)->refundPayment($pending, 'test', $ministry->id);
    }

    // ── Chatbot diagnostics ──────────────────────────────────────────────

    public function test_chatbot_diagnostics_are_admin_only_and_never_show_the_key(): void
    {
        config(['services.groq.api_key' => 'gsk_secret_key_value_123']);
        Http::fake(['*' => Http::response(['choices' => [['message' => ['content' => 'NACVS test OK']]]])]);

        $this->get('/chatbot/diagnose')->assertNotFound();
        $this->get(route('chatbot.admin.diagnose'))->assertRedirect(route('login'));

        $this->actingAs($this->makeUser('chatbot-admin'))
            ->get(route('chatbot.admin.diagnose'))
            ->assertOk()
            ->assertDontSee('gsk_secr');
    }

    // ── Rate limits and headers ──────────────────────────────────────────

    public function test_public_lookups_are_rate_limited(): void
    {
        for ($i = 0; $i < 30; $i++) {
            $this->get(route('public.verify.show', 'ETH-2025-TU-' . str_pad($i, 6, '0', STR_PAD_LEFT)))->assertOk();
        }

        $this->get(route('public.verify.show', 'ETH-2025-TU-999999'))->assertStatus(429);
    }

    public function test_pages_send_security_headers(): void
    {
        $this->get('/')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }

    // ── Graduate account linking ─────────────────────────────────────────

    public function test_graduate_record_is_not_shown_to_an_unverified_account_with_the_same_email(): void
    {
        $this->makeGraduate($this->makeInstitution(), ['email' => 'abebe@example.com', 'status' => Graduate::STATUS_MOE_APPROVED]);

        $impostor = $this->makeUser('graduate');
        $impostor->forceFill(['email' => 'abebe@example.com', 'email_verified_at' => null])->save();

        $this->actingAs($impostor)->get(route('graduate.dashboard'))->assertOk()->assertDontSee('Kebede');
        $this->assertNull(Graduate::first()->user_id);
    }

    public function test_verified_account_claims_its_record_once(): void
    {
        $graduate = $this->makeGraduate($this->makeInstitution(), ['email' => 'abebe@example.com']);

        $owner = $this->makeUser('graduate');
        $owner->forceFill(['email' => 'abebe@example.com', 'email_verified_at' => now()])->save();

        $this->actingAs($owner)->get(route('graduate.dashboard'))->assertOk()->assertSee('Kebede');
        $this->assertSame($owner->id, $graduate->fresh()->user_id);
    }

    // ── Institution input ────────────────────────────────────────────────

    public function test_hei_user_without_an_institution_cannot_pick_one(): void
    {
        $target = $this->makeInstitution('AAU');
        $registrar = $this->makeUser('hei-registrar'); // not linked to any institution

        $this->actingAs($registrar)->post(route('hei.graduates.store'), $this->graduateForm(['institution_id' => $target->id]))
            ->assertStatus(422);

        $this->assertSame(0, Graduate::count());
    }

    public function test_institution_short_name_must_be_letters_and_digits(): void
    {
        $this->actingAs($this->makeUser('super-admin'))
            ->post(route('admin.institutions.store'), [
                'name' => 'Wildcard University', 'short_name' => 'A%U', 'institution_type' => 'public',
                'moe_registration_number' => 'MOE-WU-1', 'city' => 'Adama', 'region' => 'Oromia',
            ])->assertSessionHasErrors('short_name');
    }

    // ── Fayda lookups: signed-in employers only ──────────────────────────

    public function test_fayda_lookup_is_for_signed_in_employers_only(): void
    {
        $this->makeGraduate($this->makeInstitution(), ['status' => Graduate::STATUS_MOE_APPROVED, 'fayda_national_id' => 'FID-12345']);
        $search = ['search_type' => 'fayda_id', 'search_query' => 'FID-12345'];

        $this->post(route('public.verify.search'), $search)->assertSessionHasErrors('search_type');
        $this->actingAs($this->makeUser('ministry-admin'))->post(route('public.verify.search'), $search)->assertSessionHasErrors('search_type');

        $employer = $this->makeUser('employer');
        $this->makeSubscription($employer);
        $this->actingAs($employer)->post(route('public.verify.search'), $search)->assertOk()->assertSee('Abebe');
    }

    public function test_chatbot_refuses_fayda_lookups_for_guests(): void
    {
        config(['services.groq.api_key' => null]);
        $this->makeGraduate($this->makeInstitution(), ['status' => Graduate::STATUS_MOE_APPROVED, 'fayda_national_id' => 'FID-12345']);

        $reply = $this->postJson(route('chatbot.message'), ['message' => 'check FID-12345'])->json('reply');

        $this->assertStringContainsString('only available to signed-in employers', $reply);
        $this->assertStringNotContainsString('Abebe', $reply);
    }

    // ── Payments queue and statistics ────────────────────────────────────

    public function test_ministry_sees_all_manual_payment_methods_and_correct_statistics(): void
    {
        $this->seedPlans();
        $service = app(SubscriptionService::class);
        foreach (['bank_transfer', 'telebirr', 'mpesa'] as $method) {
            $payment = $service->createSubscription($this->makeUser('employer'), 'basic', 'monthly', $method)['payment'];
            $payment->update(['payment_proof_path' => "payment-proofs/{$method}.jpg"]);
        }
        $done = $service->createSubscription($this->makeUser('employer'), 'premium', 'monthly', 'chapa')['payment'];
        $service->completePayment($done, null);

        $payments = app(PaymentService::class);
        $this->assertSame(3, $payments->getPendingPayments()->total());

        $stats = $payments->getPaymentStatistics(30);
        $this->assertEquals(1500, $stats['total_revenue']);
        $this->assertEquals(1500, $stats['pending_revenue']);
        $this->assertSame(1, $stats['completed_count']);
        $this->assertSame(3, $stats['pending_count']);
        $this->assertSame(['count' => 1, 'amount' => 1500.0], $stats['by_method']['chapa']);
        $this->assertEquals(1500, $stats['daily_revenue'][now()->toDateString()]);
    }

    // ── Ministry approve confirmation ────────────────────────────────────

    public function test_graduate_name_cannot_break_out_of_the_approve_confirmation_script(): void
    {
        $graduate = $this->makeGraduate($this->makeInstitution(), [
            'first_name' => "O'Brien\"</button><script>alert(1)</script>",
            'last_name'  => "x');alert(2);('",
            'status'     => Graduate::STATUS_VP_APPROVED,
        ]);

        $html = $this->actingAs($this->makeUser('ministry-admin'))
            ->get(route('ministry.credentials.show', $graduate))
            ->assertOk()
            ->getContent();

        // The browser HTML-decodes the attribute before running it as JavaScript, so check the decoded script
        $this->assertSame(1, preg_match('/onclick="(return confirm\(\'Approve and issue[^"]*)"/', $html, $match));
        $script = html_entity_decode($match[1], ENT_QUOTES | ENT_HTML5);

        $name = substr($script, strlen("return confirm('Approve and issue certificate for ' + "), -strlen(" + '?')"));
        $this->assertMatchesRegularExpression("/^'[^'\"<>]*'$/", $name, 'the name must stay one quoted JavaScript string');
        $this->assertSame($graduate->full_name, json_decode('"' . substr($name, 1, -1) . '"'));
        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
    }

    private function graduateForm(array $overrides = []): array
    {
        return $overrides + [
            'first_name' => 'Abebe', 'last_name' => 'Kebede', 'student_id_number' => 'S-1',
            'program_name' => 'CS', 'field_of_study' => 'Computing', 'degree_type' => 'BSc',
            'graduation_year' => 2025, 'graduation_date' => '2025-07-01',
        ];
    }
}
