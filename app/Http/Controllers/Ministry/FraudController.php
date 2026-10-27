<?php

namespace App\Http\Controllers\Ministry;

use App\Http\Controllers\Controller;
use App\Models\ChatbotEscalation;
use App\Models\FraudFlag;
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
            ->orderByRaw("status = 'open' desc")->latest()->take(50)->get();
        $openReportCount = ChatbotEscalation::fraudReports()->open()->count();

        return view('ministry.fraud', compact('flags', 'openCount', 'publicReports', 'openReportCount'));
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
