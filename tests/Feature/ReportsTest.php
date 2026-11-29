<?php

namespace Tests\Feature;

use App\Models\ApprovalWorkflow;
use App\Models\Graduate;
use App\Models\Report;
use App\Services\Chatbot\GroqClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\Concerns\CreatesNacvsData;
use Tests\TestCase;

/**
 * Summary reports for the Ministry and the super admin: NACVS counts the numbers, the AI
 * only writes the summary, and a template takes over when the AI is unavailable or writes
 * a number that is not in the data. The AI is replaced by a stand-in here, never called.
 */
class ReportsTest extends TestCase
{
    use RefreshDatabase, CreatesNacvsData;

    /** @var array<int, array> Messages the stand-in AI received */
    private array $sentToAi = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
        $this->aiAnswers(null);   // AI unavailable unless a test says otherwise
    }

    /** Replace the AI: null = unavailable, a string = its answer. */
    private function aiAnswers(?string $text): void
    {
        $this->sentToAi = [];
        $ai = Mockery::mock(GroqClient::class);
        $ai->shouldReceive('isAvailable')->andReturn($text !== null);
        $ai->shouldReceive('chat')->andReturnUsing(function (array $messages) use ($text) {
            $this->sentToAi[] = $messages;

            return ['text' => $text, 'tokens' => 100, 'truncated' => false];
        });
        $this->app->instance(GroqClient::class, $ai);
    }

    private function someActivity(): Graduate
    {
        $aau = $this->makeInstitution('AAU');
        // One record this week, one in the week before
        $this->makeGraduate($aau, ['first_name' => 'Old', 'email' => 'old@example.com'])
            ->forceFill(['created_at' => now()->subDays(10)])->save();
        $graduate = $this->makeGraduate($aau, [
            'first_name' => 'Selamawit', 'email' => 'selamawit.private@example.com',
            'status' => Graduate::STATUS_VP_APPROVED, 'vp_approved_at' => now()->subDays(3),
        ]);
        ApprovalWorkflow::create(['graduate_id' => $graduate->id, 'actor_id' => $this->makeUser('hei-vp', $aau)->id, 'action' => 'vp_approved', 'stage' => 'hei_vp']);

        return $graduate;
    }

    private function row(Report $report, string $section, string $label): array
    {
        return collect($report->data['sections'][$section]['rows'])->firstWhere(0, $label);
    }

    public function test_the_ministry_generates_a_weekly_report_with_the_real_numbers(): void
    {
        $this->someActivity();
        $ministry = $this->makeUser('ministry-admin');

        $this->actingAs($ministry)->get(route('ministry.reports.index'))->assertOk()->assertSee(__('Generate report'));
        $response = $this->actingAs($ministry)->post(route('ministry.reports.store'), ['period' => 'weekly']);

        $report = Report::firstOrFail();
        $response->assertRedirect(route('ministry.reports.show', $report));
        $this->assertSame('ministry', $report->audience);
        $this->assertSame('weekly', $report->period);
        $this->assertSame(['Records entered by universities', 1, 1], $this->row($report, 'credentials', 'Records entered by universities'));
        $this->assertSame(['Approved by Vice Presidents', 1, 0], $this->row($report, 'credentials', 'Approved by Vice Presidents'));
        $this->assertSame(1, $this->row($report, 'credentials', 'Waiting for the Ministry now')[1]);
        $this->assertStringContainsString('1 credential is waiting for Ministry approval', implode(' ', $report->attention));

        $this->actingAs($ministry)->get(route('ministry.reports.show', $report))->assertOk()
            ->assertSee(__('Needs attention'))->assertSee('Records entered by universities');
    }

    public function test_without_the_ai_the_summary_uses_standard_text(): void
    {
        $this->someActivity();
        $this->actingAs($this->makeUser('ministry-admin'))->post(route('ministry.reports.store'), ['period' => 'monthly']);

        $report = Report::firstOrFail();
        $this->assertSame('template', $report->summary_source);
        $this->assertSame('ai_unavailable', $report->template_reason);
        $this->assertNotEmpty($report->summary);
        $this->assertSame([], $this->sentToAi);
    }

    public function test_the_ai_summary_is_kept_when_its_numbers_come_from_the_data(): void
    {
        $this->someActivity();
        $this->aiAnswers("HEADLINE: 1 credential waits for the Ministry.\n- Credentials: Universities entered 1 record, the same as before.\n- Verification checks: No checks this week.");
        $ministry = $this->makeUser('ministry-admin');

        $this->actingAs($ministry)->post(route('ministry.reports.store'), ['period' => 'weekly']);

        $report = Report::firstOrFail();
        $this->assertSame('ai', $report->summary_source);
        $this->assertStringContainsString('Universities entered 1 record', $report->summary);

        // Shown as a headline and short points, with numbers in bold
        $this->actingAs($ministry)->get(route('ministry.reports.show', $report))
            ->assertSee('<strong>1</strong> credential waits for the Ministry.', false)
            ->assertSee('<span class="fw-semibold">Credentials:</span>', false);
    }

    public function test_the_ai_answer_must_be_a_headline_and_points(): void
    {
        $this->someActivity();
        $this->aiAnswers('Universities entered 1 record this week. It was a quiet week overall.');

        $this->actingAs($this->makeUser('ministry-admin'))->post(route('ministry.reports.store'), ['period' => 'weekly']);

        $report = Report::firstOrFail();
        $this->assertSame('template', $report->summary_source);
        $this->assertSame('ai_bad_format', $report->template_reason);
        $this->assertStringStartsWith('HEADLINE:', $report->summary);
    }

    public function test_an_ai_summary_with_an_invented_number_is_replaced(): void
    {
        $this->someActivity();
        $this->aiAnswers("HEADLINE: Universities entered 4875 records this week.\n- Credentials: 4875 records.\n- Verification checks: none.");

        $this->actingAs($this->makeUser('ministry-admin'))->post(route('ministry.reports.store'), ['period' => 'weekly']);

        $report = Report::firstOrFail();
        $this->assertSame('template', $report->summary_source);
        $this->assertSame('number_check_failed', $report->template_reason);
        $this->assertStringNotContainsString('4875', $report->summary);
    }

    public function test_no_personal_data_is_sent_to_the_ai(): void
    {
        $graduate = $this->someActivity();
        $graduate->update(['certificate_number' => 'ETH-2026-AAU-000777']);
        $this->aiAnswers("HEADLINE: Universities entered 1 record.\n- Credentials: 1 record.\n- Verification checks: none.");

        $this->actingAs($this->makeUser('ministry-admin'))->post(route('ministry.reports.store'), ['period' => 'weekly']);

        $sent = json_encode($this->sentToAi);
        $this->assertNotEmpty($this->sentToAi);
        foreach (['Selamawit', 'selamawit.private@example.com', 'ETH-2026-AAU-000777'] as $private) {
            $this->assertStringNotContainsString($private, $sent);
        }
    }

    public function test_the_super_admin_report_adds_accounts_and_system(): void
    {
        $this->actingAs($this->makeUser('super-admin'))->post(route('admin.reports.store'), ['period' => 'daily'])->assertRedirect();
        $this->actingAs($this->makeUser('ministry-admin'))->post(route('ministry.reports.store'), ['period' => 'daily']);

        $admin = Report::for('super-admin')->firstOrFail();
        $ministry = Report::for('ministry')->firstOrFail();
        $this->assertArrayHasKey('system', $admin->data['sections']);
        $this->assertArrayNotHasKey('system', $ministry->data['sections']);
    }

    public function test_each_page_shows_only_its_own_reports(): void
    {
        $superAdmin = $this->makeUser('super-admin');
        $ministry = $this->makeUser('ministry-admin');
        $this->actingAs($superAdmin)->post(route('admin.reports.store'), ['period' => 'daily']);
        $adminReport = Report::for('super-admin')->firstOrFail();

        // The Ministry cannot open the super admin's pages or reports
        $this->actingAs($ministry)->get(route('admin.reports.index'))->assertForbidden();
        $this->actingAs($ministry)->get(route('ministry.reports.show', $adminReport))->assertNotFound();
        $this->actingAs($ministry)->get(route('ministry.reports.pdf', $adminReport))->assertNotFound();
    }

    public function test_the_report_downloads_as_a_pdf(): void
    {
        $this->someActivity();
        $ministry = $this->makeUser('ministry-admin');
        $this->actingAs($ministry)->post(route('ministry.reports.store'), ['period' => 'weekly']);

        $response = $this->actingAs($ministry)->get(route('ministry.reports.pdf', Report::firstOrFail()));

        $response->assertOk();
        $this->assertSame('application/pdf', $response->headers->get('content-type'));
        $this->assertStringStartsWith('%PDF', $response->getContent());
    }

    public function test_past_reports_are_listed(): void
    {
        $ministry = $this->makeUser('ministry-admin');
        foreach (['daily', 'weekly', 'monthly'] as $period) {
            $this->actingAs($ministry)->post(route('ministry.reports.store'), ['period' => $period]);
        }

        $page = $this->actingAs($ministry)->get(route('ministry.reports.index'));
        foreach (Report::all() as $report) {
            $page->assertSee(route('ministry.reports.show', $report));
        }
        $this->assertSame(3, Report::count());
    }

    public function test_only_the_ministry_and_super_admin_can_make_reports(): void
    {
        $aau = $this->makeInstitution('AAU');
        foreach (['hei-admin', 'hei-vp', 'graduate', 'employer', 'auditor'] as $role) {
            $user = $this->makeUser($role, $aau);
            $this->actingAs($user)->get(route('ministry.reports.index'))->assertForbidden();
            $this->actingAs($user)->post(route('ministry.reports.store'), ['period' => 'daily'])->assertForbidden();
        }
        $this->assertSame(0, Report::count());
    }

    public function test_bold_numbers_never_break_escaping(): void
    {
        $html = \App\Services\Reports\ReportSummary::emphasiseNumbers("Ministry's 12 checks <script>");

        $this->assertSame('Ministry&#039;s <strong>12</strong> checks &lt;script&gt;', $html);
    }

    public function test_an_unknown_period_is_refused(): void
    {
        $this->actingAs($this->makeUser('ministry-admin'))->post(route('ministry.reports.store'), ['period' => 'yearly'])
            ->assertSessionHasErrors('period');
        $this->assertSame(0, Report::count());
    }
}
