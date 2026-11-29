<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>NACVS {{ $report->periodLabel() }} report</title>
    <style>
        @page { margin: 28px 32px; }
        /* A built-in PDF font: nothing to embed, so the file stays small (reports are English only) */
        body { font-family: Helvetica, Arial, sans-serif; font-size: 11px; color: #1f2937; line-height: 1.5; }
        .flag { height: 5px; }
        .flag span { display: inline-block; width: 33.33%; height: 5px; }
        h1 { font-size: 20px; color: #0a3d62; margin: 14px 0 2px; }
        h2 { font-size: 13px; color: #0a3d62; margin: 18px 0 6px; border-bottom: 1px solid #d1d5db; padding-bottom: 3px; }
        .meta { color: #6b7280; font-size: 10px; }
        .source { display: inline-block; font-size: 9px; padding: 1px 6px; border-radius: 8px; background: #e0f2fe; color: #075985; }
        p { margin: 0 0 8px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 4px 6px; border-bottom: 1px solid #e5e7eb; text-align: left; }
        th { background: #f3f4f6; font-size: 10px; }
        td.num, th.num { text-align: right; }
        .muted { color: #6b7280; }
        .attention li { margin-bottom: 3px; }
        .headline { font-size: 13px; font-weight: bold; margin: 4px 0 8px; }
        .points { margin: 0; padding-left: 16px; }
        .points li { margin-bottom: 5px; }
        .footer { margin-top: 18px; font-size: 9px; color: #6b7280; }
    </style>
</head>
<body>
    @php
        $fmt = fn ($n) => is_null($n) ? '' : (floor($n) == $n ? number_format($n) : number_format($n, 2));
    @endphp
    <div class="flag"><span style="background:#078930"></span><span style="background:#fcdd09"></span><span style="background:#da121a"></span></div>

    <h1>NACVS {{ $report->periodLabel() }} report</h1>
    <div class="meta">
        {{ $report->rangeLabel() }} (Ethiopian time) · Made by {{ $report->generatedBy?->name ?? '-' }} on {{ $report->created_at->copy()->timezone(config('nacvs.timezone'))->format('d M Y, H:i') }}
        · {{ $report->audience === 'super-admin' ? 'Super admin report' : 'Ministry of Education report' }}
    </div>

    <h2>Summary <span class="source">{{ $report->writtenByAi() ? 'Written by AI from the numbers in this report' : 'Standard text' }}</span></h2>
    @php($summary = \App\Services\Reports\ReportSummary::parse($report->summary))
    @if($summary['headline'])
        <p class="headline">{!! \App\Services\Reports\ReportSummary::emphasiseNumbers($summary['headline']) !!}</p>
    @endif
    @if($summary['points'])
        <ul class="points">
            @foreach($summary['points'] as $point)
                <li>@if($point['topic'])<strong>{{ $point['topic'] }}:</strong> @endif{!! \App\Services\Reports\ReportSummary::emphasiseNumbers($point['text']) !!}</li>
            @endforeach
        </ul>
    @endif
    @foreach($summary['paragraphs'] as $paragraph)
        <p>{!! \App\Services\Reports\ReportSummary::emphasiseNumbers($paragraph) !!}</p>
    @endforeach

    <h2>Needs attention</h2>
    @if(empty($report->attention))
        <p class="muted">Nothing needs attention.</p>
    @else
        <ul class="attention">
            @foreach($report->attention as $item)<li>{{ $item }}</li>@endforeach
        </ul>
    @endif

    @foreach($report->data['sections'] as $section)
        <h2>{{ $section['title'] }}</h2>
        <table>
            <thead><tr><th>Measure</th><th class="num">This period</th><th class="num">Previous period</th></tr></thead>
            <tbody>
                @foreach($section['rows'] as [$label, $current, $previous])
                <tr>
                    <td>{{ $label }}</td>
                    <td class="num"><strong>{{ $fmt($current) }}</strong></td>
                    <td class="num muted">{{ is_null($previous) ? '(now)' : $fmt($previous) }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    @endforeach

    @if(!empty($report->data['institutions']))
        <h2>By university</h2>
        <table>
            <thead><tr><th>University</th><th class="num">Entered</th><th class="num">Issued</th><th class="num">Waiting at university</th><th class="num">Waiting for Ministry</th></tr></thead>
            <tbody>
                @foreach($report->data['institutions'] as $row)
                <tr>
                    <td>{{ $row['name'] }}</td>
                    <td class="num">{{ $row['entered'] }}</td>
                    <td class="num">{{ $row['issued'] }}</td>
                    <td class="num">{{ $row['waiting_university'] }}</td>
                    <td class="num">{{ $row['waiting_ministry'] }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <div class="footer">National Academic Credentials Verification System · Ministry of Education, Federal Democratic Republic of Ethiopia. The numbers are counted by NACVS; the summary text only restates them.</div>
</body>
</html>
