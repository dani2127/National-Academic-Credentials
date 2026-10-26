<?php

namespace App\Http\Controllers\Ministry;

use App\Http\Controllers\Controller;
use App\Models\FraudFlag;
use App\Models\Graduate;
use Illuminate\Http\Request;

class FraudController extends Controller
{
    public function index()
    {
        $flags = FraudFlag::with('graduate.institution', 'flaggedBy')->latest()->paginate(20);
        $openCount = FraudFlag::open()->count(); // across all pages, not just this one
        return view('ministry.fraud', compact('flags', 'openCount'));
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
}
