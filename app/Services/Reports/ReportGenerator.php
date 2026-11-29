<?php

namespace App\Services\Reports;

use App\Models\Report;
use App\Models\User;

/**
 * Builds and saves a report: NACVS counts the numbers (ReportData), then the summary is
 * written (ReportWriter, AI or template).
 */
class ReportGenerator
{
    public function __construct(private ReportData $data, private ReportWriter $writer) {}

    public function generate(string $period, string $audience, User $by): Report
    {
        $collected = $this->data->collect($period, $audience);
        $label = Report::PERIODS[$period][0];

        $written = $this->writer->write($label, $collected['sections'], $collected['institutions']);

        $report = Report::create([
            'audience' => $audience,
            'period' => $period,
            'starts_at' => $collected['start'],
            'ends_at' => $collected['end'],
            'data' => ['sections' => $collected['sections'], 'institutions' => $collected['institutions']],
            'attention' => $collected['attention'],
            'summary' => $written['summary'],
            'summary_source' => $written['source'],
            'template_reason' => $written['reason'],
            'generated_by' => $by->id,
        ]);

        activity('report')->causedBy($by)->performedOn($report)
            ->withProperties(['period' => $period, 'audience' => $audience, 'summary_source' => $written['source']])
            ->log('Report generated');

        return $report;
    }
}
