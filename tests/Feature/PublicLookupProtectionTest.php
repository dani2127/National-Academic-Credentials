<?php

namespace Tests\Feature;

use App\Models\ChatbotEscalation;
use App\Models\FraudFlag;
use App\Models\FraudSignal;
use App\Models\Graduate;
use App\Services\PublicLookupGuard;
use App\Services\VerificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesNacvsData;
use Tests\TestCase;

/**
 * Visitors without an employer account: strict limits, suspicious patterns as leads for
 * the Ministry (never automatic fraud marks), merged public reports, a shorter free answer.
 */
class PublicLookupProtectionTest extends TestCase
{
    use RefreshDatabase, CreatesNacvsData;

    private Graduate $graduate;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
        $this->travelTo('2026-11-19 09:00:00');
        $this->graduate = $this->makeGraduate($this->makeInstitution(), [
            'student_id_number' => 'A', 'status' => Graduate::STATUS_MOE_APPROVED,
            'certificate_number' => 'ETH-2025-TU-000001', 'moe_approved_at' => now(),
        ]);
    }

    private function check(string $number, string $ip = '10.0.0.1')
    {
        return $this->withServerVariables(['REMOTE_ADDR' => $ip])
            ->post(route('public.verify.search'), ['search_type' => 'certificate_number', 'search_query' => $number]);
    }

    private function lookup(string $number, string $ip): void
    {
        app(VerificationService::class)->verify('certificate_number', $number, 'certificate_number', ['verifier_ip' => $ip]);
    }

    // ── Limits ────────────────────────────────────────────────────────

    public function test_three_checks_a_minute_then_a_friendly_wait(): void
    {
        foreach (range(1, 3) as $i) {
            $this->check('ETH-2025-TU-000001')->assertOk();
        }

        $this->check('ETH-2025-TU-000001')->assertStatus(429)
            ->assertSee('Please wait a little')
            ->assertSee('check again in 1 minute')
            ->assertSee('Sign up as an employer');

        $this->travel(61)->seconds();
        $this->check('ETH-2025-TU-000001')->assertOk();
    }

    public function test_four_numbers_that_do_not_exist_mean_an_hour_wait(): void
    {
        // The user's example: 6 tries in 9 minutes, the first 4 don't exist
        foreach (range(1, 4) as $i) {
            $this->check("ETH-2025-TU-90000{$i}")->assertOk()->assertSee('Not found in the national register');
            $this->travel(2)->minutes();
        }

        $this->check('ETH-2025-TU-000001')->assertStatus(429)->assertSee('check again in 58 minutes');
        $this->check('ETH-2025-TU-000001', '10.0.0.2')->assertOk();   // other visitors are not affected

        $this->travel(57)->minutes();
        $this->check('ETH-2025-TU-000001')->assertStatus(429);
        $this->travel(2)->minutes();
        $this->check('ETH-2025-TU-000001')->assertOk()->assertSee('Credential verified');
    }

    /** Four numbers that don't exist, two minutes apart, then the time until the wait ends. */
    private function guessFour(string $ip, string $prefix): void
    {
        foreach (range(1, 4) as $i) {
            $this->lookup("ETH-2025-TU-{$prefix}{$i}", $ip);
            $this->travel(2)->minutes();
        }
    }

    public function test_guessing_again_makes_the_wait_longer_one_six_then_twenty_four_hours(): void
    {
        $guard = app(PublicLookupGuard::class);

        $this->guessFour('10.0.3.1', '9100');                  // 1st time: 1 hour from the 4th miss
        $this->assertSame(58 * 60, $guard->waitSeconds('10.0.3.1'));
        $this->travel(1)->hours();

        $this->guessFour('10.0.3.1', '9200');                  // 2nd time: 6 hours
        $this->assertSame(6 * 3600 - 120, $guard->waitSeconds('10.0.3.1'));
        $this->check('ETH-2025-TU-000001', '10.0.3.1')->assertStatus(429)->assertSee('check again in 6 hours');
        $this->travel(6)->hours();

        $this->guessFour('10.0.3.1', '9300');                  // 3rd time and after: 24 hours
        $this->assertSame(24 * 3600 - 120, $guard->waitSeconds('10.0.3.1'));
        $this->travel(24)->hours();
        $this->guessFour('10.0.3.1', '9400');
        $this->assertSame(24 * 3600 - 120, $guard->waitSeconds('10.0.3.1'));

        // Trying again while waiting changes nothing
        foreach (range(1, 5) as $i) {
            $this->check('ETH-2025-TU-000001', '10.0.3.1')->assertStatus(429);
        }
        $this->assertSame(24 * 3600 - 120, $guard->waitSeconds('10.0.3.1'));
    }

    public function test_two_quiet_days_start_the_wait_again_at_one_hour(): void
    {
        $guard = app(PublicLookupGuard::class);
        $this->guessFour('10.0.3.2', '9100');
        $this->travel(1)->hours();
        $this->guessFour('10.0.3.2', '9200');                  // 6 hours

        $this->travel(PublicLookupGuard::REPEAT_MEMORY_HOURS + 1)->hours();
        $this->guessFour('10.0.3.2', '9300');
        $this->assertSame(58 * 60, $guard->waitSeconds('10.0.3.2'));
    }

    public function test_hourly_and_daily_limits(): void
    {
        foreach (range(1, 15) as $i) {
            $this->check('ETH-2025-TU-000001')->assertOk();
            $this->travel(3)->minutes();
        }
        $this->check('ETH-2025-TU-000001')->assertStatus(429);

        $this->assertSame(0, app(PublicLookupGuard::class)->waitSeconds('10.0.0.9'));
    }

    public function test_employers_with_a_plan_are_limited_by_their_quota_instead(): void
    {
        foreach (range(1, 6) as $i) {
            $this->lookup("ETH-2025-TU-80000{$i}", '10.0.0.5');
        }

        $guard = app(PublicLookupGuard::class);
        $this->assertGreaterThan(0, $guard->waitSeconds('10.0.0.5'));
        $employer = $this->makeUser('employer');
        $this->assertGreaterThan(0, $guard->waitSeconds('10.0.0.5', $employer));   // signing up is free: no plan, same limits
        $this->makeSubscription($employer);
        $this->assertSame(0, $guard->waitSeconds('10.0.0.5', $employer->fresh()));
    }

    public function test_the_chat_assistant_is_not_a_way_around_the_limits(): void
    {
        foreach (range(1, 3) as $i) {
            $this->check('ETH-2025-TU-000001');
        }

        $reply = $this->postJson(route('chatbot.message'), ['message' => 'ETH-2025-TU-000001'])->json('reply');
        $this->assertStringContainsString('many checks in a short time', $reply);
        $this->assertStringNotContainsString($this->graduate->first_name, $reply);
    }

    // ── Suspicious patterns ───────────────────────────────────────────

    public function test_guessing_numbers_becomes_a_lead(): void
    {
        foreach (range(1, 4) as $i) {
            $this->lookup("ETH-2025-TU-70000{$i}", '10.0.0.7');
        }

        $signal = FraudSignal::sole();
        $this->assertSame(['guessing', '10.0.0.7', 'high', 4], [$signal->kind, $signal->subject, $signal->severity, $signal->checks_count]);
        $this->assertStringContainsString('4 numbers that do not exist were tried from address 10.0.0.7 in under a minute', $signal->summary);
    }

    public function test_one_employer_rechecking_a_genuine_certificate_does_not_mark_the_graduate(): void
    {
        foreach (range(1, 5) as $i) {
            $this->lookup('ETH-2025-TU-000001', '10.0.0.1');
        }

        $signal = FraudSignal::sole();
        $this->assertSame(['repeat_one_address', 'low', 1], [$signal->kind, $signal->severity, $signal->distinct_addresses]);
        $this->assertSame(0, FraudFlag::count());
        $this->assertFalse($this->graduate->fresh()->is_flagged_for_fraud);
    }

    public function test_many_addresses_and_repeated_fakes_are_stronger_leads(): void
    {
        foreach (range(1, 5) as $i) {
            $this->lookup('ETH-2025-TU-000001', "10.0.1.{$i}");
            $this->lookup('ETH-2025-TU-666666', "10.0.2.{$i}");
        }

        $this->assertSame('medium', FraudSignal::where('kind', 'busy_genuine')->sole()->severity);
        $fake = FraudSignal::where('kind', 'repeated_fake')->sole();
        $this->assertSame([5, 5], [$fake->checks_count, $fake->distinct_addresses]);
    }

    public function test_the_ministry_reviews_leads_and_dismissed_ones_stay_quiet(): void
    {
        foreach (range(1, 5) as $i) {
            $this->lookup('ETH-2025-TU-666666', "10.0.2.{$i}");
        }
        $signal = FraudSignal::sole();
        $ministry = $this->makeUser('ministry-admin');

        $this->actingAs($ministry)->get(route('ministry.fraud'))->assertOk()
            ->assertSee('Suspicious activity')
            ->assertSee('Fake number checked again and again')
            ->assertSee('The non-existent number ETH-2025-TU-666666 was checked 5 times');

        $this->actingAs($ministry)->post(route('ministry.fraud.signals.review', $signal), ['decision' => 'dismissed', 'notes' => 'Training session'])
            ->assertSessionHas('success');
        $this->assertSame('dismissed', $signal->fresh()->status);

        $this->lookup('ETH-2025-TU-666666', '10.0.2.9');
        $this->assertSame(1, FraudSignal::count());

        $this->actingAs($ministry)->post(route('ministry.fraud.signals.review', $signal), ['decision' => 'delete'])
            ->assertSessionHasErrors('decision');
    }

    // ── Public reports ────────────────────────────────────────────────

    public function test_reports_of_one_number_are_merged_and_counted(): void
    {
        $this->postJson(route('chatbot.report-fraud'), ['cert_number' => 'eth-2099-fake-000001'])->assertOk();
        $this->flushSession();
        $this->postJson(route('chatbot.report-fraud'), ['cert_number' => 'ETH-2099-FAKE-000001', 'details' => 'Shown at our interview'])->assertOk();

        $report = ChatbotEscalation::fraudReports()->sole();
        $this->assertSame(['ETH-2099-FAKE-000001', 2], [$report->reported_certificate, $report->report_count]);
        $this->assertStringContainsString('Shown at our interview', $report->user_question);

        $this->actingAs($this->makeUser('ministry-admin'))->get(route('ministry.fraud'))->assertSee('reported 2 times');
    }

    public function test_a_visitor_can_send_a_few_reports_a_day(): void
    {
        foreach (range(1, 5) as $i) {
            $this->postJson(route('chatbot.report-fraud'), ['cert_number' => "ETH-2099-FAKE-00000{$i}"])->assertOk();
            $this->travel(1)->minutes();
        }

        $reply = $this->postJson(route('chatbot.report-fraud'), ['cert_number' => 'ETH-2099-FAKE-000009'])->json('reply');
        $this->assertStringContainsString('already sent several reports today', $reply);
        $this->assertSame(5, ChatbotEscalation::fraudReports()->count());
    }

    // ── Free answer is shorter ────────────────────────────────────────

    public function test_the_free_answer_is_shorter_than_the_employer_one(): void
    {
        $this->check('ETH-2025-TU-000001')->assertOk()
            ->assertSee('Credential verified')
            ->assertSee($this->graduate->full_name)
            ->assertDontSee('Approved on')
            ->assertSee('Employer accounts also see the approval date');

        $employer = $this->makeUser('employer');
        $this->makeSubscription($employer);
        $this->actingAs($employer);
        $html = view('public.result', ['graduate' => $this->graduate, 'query' => 'ETH-2025-TU-000001'])
            ->with('errors', new \Illuminate\Support\ViewErrorBag)->render();
        $this->assertStringContainsString('Approved on', $html);
        $this->assertStringNotContainsString('Employer accounts also see', $html);
    }
}
