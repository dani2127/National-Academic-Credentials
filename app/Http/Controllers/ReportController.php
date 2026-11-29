<?php

namespace App\Http\Controllers;

use App\Models\Report;
use App\Services\Reports\ReportGenerator;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Summary reports for the Ministry (/ministry/reports) and the super admin (/admin/reports).
 * The route sets the audience; each page only shows its own audience's reports.
 */
class ReportController extends Controller
{
    /** How many past reports the page lists. */
    private const HISTORY = 30;

    public function index(Request $request): View
    {
        $audience = $this->audience($request);

        return view('reports.index', [
            'audience' => $audience,
            'reports' => Report::for($audience)->with('generatedBy')->latest()->limit(self::HISTORY)->get(),
            'periods' => Report::PERIODS,
            'routePrefix' => $this->prefix($audience),
        ]);
    }

    public function store(Request $request, ReportGenerator $generator): RedirectResponse
    {
        $audience = $this->audience($request);
        $data = $request->validate(['period' => ['required', Rule::in(array_keys(Report::PERIODS))]]);

        $report = $generator->generate($data['period'], $audience, $request->user());

        return redirect()->route($this->prefix($audience).'.show', $report)->with('success', $report->writtenByAi()
            ? __('Report ready. The summary was written by AI from the numbers below.')
            : __('Report ready. The AI was not available, so the summary uses standard sentences.'));
    }

    public function show(Request $request, Report $report): View
    {
        $audience = $this->audience($request);
        abort_unless($report->audience === $audience, 404);

        return view('reports.show', ['report' => $report, 'routePrefix' => $this->prefix($audience)]);
    }

    public function pdf(Request $request, Report $report): Response
    {
        $audience = $this->audience($request);
        abort_unless($report->audience === $audience, 404);

        $name = 'nacvs-'.$report->period.'-report-'.$report->ends_at->copy()->timezone(config('nacvs.timezone'))->format('Y-m-d').'.pdf';

        return Pdf::loadView('pdf.report', ['report' => $report])->setPaper('a4')->download($name);
    }

    private function audience(Request $request): string
    {
        return $request->route('audience') === Report::AUDIENCE_SUPER_ADMIN
            ? Report::AUDIENCE_SUPER_ADMIN
            : Report::AUDIENCE_MINISTRY;
    }

    private function prefix(string $audience): string
    {
        return $audience === Report::AUDIENCE_SUPER_ADMIN ? 'admin.reports' : 'ministry.reports';
    }
}
