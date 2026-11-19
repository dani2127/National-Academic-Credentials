<?php

namespace App\Http\Controllers\Ministry;

use App\Http\Controllers\Controller;
use App\Models\ChatbotEscalation;
use App\Models\FraudFlag;
use App\Models\FraudSignal;
use App\Models\Graduate;
use Illuminate\Http\Request;

class FraudController extends Controller
{
    public function index()
    {
        $flags = FraudFlag::with('graduate.institution', 'flaggedBy')->latest()->paginate(20);
        $openCount = FraudFlag::open()->count(); // across all pages, not just this one

        // Reports from the public chat assistant (often for certificates that don't exist,
        // so they can't be FraudFlags, which belong to a graduate record)
        $publicReports = ChatbotEscalation::fraudReports()->with('resolvedBy')
            ->orderByRaw("status = 'open' desc")->orderByDesc('report_count')->latest()->take(50)->get();
        $openReportCount = ChatbotEscalation::fraudReports()->open()->count();

        // Suspicious patterns in the verification log, strongest first
        $signals = FraudSignal::open()->with('graduate')
            ->orderByRaw("case severity when 'high' then 0 when 'medium' then 1 else 2 end")
            ->latest('last_seen_at')->take(50)->get();

        return view('ministry.fraud', compact('flags', 'openCount', 'publicReports', 'openReportCount', 'signals'));
    }

    public function resolve(Request $request, FraudFlag $flag)
    {
        $flag->update([
            'status'              => FraudFlag::STATUS_RESOLVED,
            'investigation_notes' => $request->notes ?? 'Resolved by ministry admin.',
            'investigated_by'     => auth()->id(),
            'investigated_at'     => now(),
        ]);

        // Clear fraud flag on graduate if no more open flags
        if (!FraudFlag::where('graduate_id', $flag->graduate_id)->open()->exists()) {
            Graduate::where('id', $flag->graduate_id)->update(['is_flagged_for_fraud' => false]);
        }

        activity('fraud')->causedBy(auth()->user())->log("Fraud flag #{$flag->id} resolved.");
        return back()->with('success', 'Fraud flag resolved.');
    }

    /** An officer decides on a suspicious-activity lead: not a problem, or worth acting on. */
    public function reviewSignal(Request $request, FraudSignal $signal)
    {
        $data = $request->validate([
            'decision' => 'required|in:' . FraudSignal::STATUS_DISMISSED . ',' . FraudSignal::STATUS_CONFIRMED,
            'notes'    => 'nullable|string|max:1000',
        ]);

        $signal->update([
            'status'       => $data['decision'],
            'review_notes' => $data['notes'] ?? null,
            'reviewed_by'  => auth()->id(),
            'reviewed_at'  => now(),
        ]);

        activity('fraud')->causedBy(auth()->user())
            ->withProperties(['signal_id' => $signal->id, 'decision' => $data['decision']])
            ->log("Suspicious activity #{$signal->id} {$data['decision']}.");

        return back()->with('success', $data['decision'] === FraudSignal::STATUS_CONFIRMED
            ? __('Marked as suspicious. It stays in the activity log.')
            : __('Dismissed. The same pattern stays quiet for :days days.', ['days' => \App\Services\FraudDetectionService::DISMISSED_QUIET_DAYS]));
    }

    public function resolveReport(Request $request, ChatbotEscalation $report)
    {
        abort_unless($report->escalation_type === 'fraud_officer', 404);
        $data = $request->validate(['notes' => 'nullable|string|max:1000']);

        $report->update([
            'status'         => 'resolved',
            'staff_response' => $data['notes'] ?? 'Reviewed by the Ministry of Education.',
            'resolved_by'    => auth()->id(),
            'resolved_at'    => now(),
        ]);

        activity('fraud')->causedBy(auth()->user())->log("Public fraud report #{$report->id} reviewed.");
        return back()->with('success', 'Report marked as reviewed.');
    }
}
