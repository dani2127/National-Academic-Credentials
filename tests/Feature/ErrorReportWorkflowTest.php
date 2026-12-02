<?php

namespace Tests\Feature;

use App\Models\ErrorReport;
use App\Models\Graduate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesNacvsData;
use Tests\TestCase;

class ErrorReportWorkflowTest extends TestCase
{
    use RefreshDatabase, CreatesNacvsData;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
    }

    private function reportFor(Graduate $graduate, string $status = ErrorReport::STATUS_OPEN): ErrorReport
    {
        return ErrorReport::create([
            'graduate_id' => $graduate->id,
            'field_in_error' => 'cgpa',
            'description' => 'CGPA should be 3.6',
            'status' => $status,
        ]);
    }

    public function test_the_inbox_pages_explain_that_only_graduates_send_reports(): void
    {
        $institution = $this->makeInstitution();
        $who = __('Who sends these?');

        $this->actingAs($this->makeUser('hei-admin', $institution))->get(route('hei.error-reports.index'))
            ->assertOk()->assertSee('Graduate Error Reports')->assertSee($who);
        $this->actingAs($this->makeUser('ministry-admin'))->get(route('ministry.error-reports.index'))
            ->assertOk()->assertSee('Graduate Error Reports')->assertSee($who);
    }

    public function test_ministry_can_review_and_resolve(): void
    {
        $report = $this->reportFor($this->makeGraduate($this->makeInstitution()));
        $ministry = $this->makeUser('ministry-admin');

        $this->actingAs($ministry)->post(route('ministry.error-reports.under-review', $report))->assertSessionHas('success');
        $this->assertSame(ErrorReport::STATUS_UNDER_REVIEW, $report->fresh()->status);

        $this->actingAs($ministry)
            ->post(route('ministry.error-reports.resolve', $report), ['resolution_note' => 'Fixed'])
            ->assertSessionHas('success');

        $report->refresh();
        $this->assertSame(ErrorReport::STATUS_RESOLVED, $report->status);
        $this->assertSame($ministry->id, $report->resolved_by);
    }

    public function test_hei_admin_handles_their_own_institutions_reports(): void
    {
        $graduate = $this->makeGraduate($this->makeInstitution());
        $report = $this->reportFor($graduate);

        $this->actingAs($this->makeUser('hei-admin', $graduate->institution))
            ->post(route('hei.error-reports.dismiss', $report), ['resolution_note' => 'Data is correct'])
            ->assertSessionHas('success');

        $this->assertSame(ErrorReport::STATUS_DISMISSED, $report->fresh()->status);
    }

    public function test_hei_admin_cannot_touch_another_institutions_report(): void
    {
        $report = $this->reportFor($this->makeGraduate($this->makeInstitution('AAU')));
        $otherAdmin = $this->makeUser('hei-admin', $this->makeInstitution('JU'));

        $this->actingAs($otherAdmin)->get(route('hei.error-reports.show', $report))->assertForbidden();
        $this->actingAs($otherAdmin)
            ->post(route('hei.error-reports.resolve', $report), ['resolution_note' => 'x'])
            ->assertForbidden();

        $this->assertSame(ErrorReport::STATUS_OPEN, $report->fresh()->status);
    }

    public function test_closed_report_cannot_be_changed(): void
    {
        $report = $this->reportFor($this->makeGraduate($this->makeInstitution()), ErrorReport::STATUS_RESOLVED);

        $this->actingAs($this->makeUser('ministry-admin'))
            ->post(route('ministry.error-reports.under-review', $report))
            ->assertSessionHas('error');

        $this->assertSame(ErrorReport::STATUS_RESOLVED, $report->fresh()->status);
    }

    public function test_hei_list_only_shows_own_institution(): void
    {
        $mine = $this->makeGraduate($this->makeInstitution('AAU'), ['first_name' => 'Mine']);
        $this->reportFor($mine);
        $this->reportFor($this->makeGraduate($this->makeInstitution('JU'), ['first_name' => 'Theirs']));

        $this->actingAs($this->makeUser('hei-admin', $mine->institution))
            ->get(route('hei.error-reports.index'))
            ->assertOk()
            ->assertSee('Mine')
            ->assertDontSee('Theirs');
    }
}
