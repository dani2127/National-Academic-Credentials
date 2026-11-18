<?php

namespace App\Http\Controllers\Ministry;

use App\Http\Controllers\Controller;
use App\Models\FraudFlag;
use App\Models\Graduate;
use App\Models\HigherEducationInstitution;
use App\Models\Verification;

/**
 * Ministry dashboard and analytics. Credential decisions live in CredentialController,
 * fraud in FraudController, error reports in ErrorReportController.
 */
class MinistryDashboardController extends Controller
{
    public function index()
    {
        $stats = [
            'pending_moe'    => Graduate::vpApproved()->count(),
            'approved_today' => Graduate::moeApproved()->whereDate('moe_approved_at', today())->count(),
            'approved_month' => Graduate::moeApproved()->whereMonth('moe_approved_at', now()->month)->count(),
            'total_approved' => Graduate::moeApproved()->count(),
            'open_fraud'     => FraudFlag::open()->count(),
            'institutions'   => HigherEducationInstitution::count(),
        ];
        // Oldest first: the record that has waited longest is the next to decide
        $pendingQueue = Graduate::with('institution', 'submittedBy')->vpApproved()->oldest('vp_approved_at')->take(10)->get();
        $recentFraud  = FraudFlag::with('graduate.institution')->open()->latest()->take(5)->get();
        return view('ministry.dashboard', compact('stats', 'pendingQueue', 'recentFraud'));
    }

    public function analytics()
    {
        return view('ministry.analytics');
    }

    public function analyticsData()
    {
        return response()->json([
            'by_status' => Graduate::selectRaw('status, COUNT(*) as count')->groupBy('status')->pluck('count', 'status'),
            // Grouped in PHP: MONTH() exists in MySQL but not SQLite
            'monthly'   => Graduate::whereYear('created_at', now()->year)
                ->pluck('created_at')
                ->countBy(fn ($createdAt) => (int) $createdAt->format('n'))
                ->sortKeys(),
            'by_institution' => Graduate::selectRaw('institution_id, COUNT(*) as count')
                ->with('institution:id,short_name')
                ->groupBy('institution_id')
                ->orderByDesc('count')->take(10)->get()
                ->map(fn($g) => ['name' => $g->institution?->short_name ?? 'Unknown', 'count' => $g->count]),
            'verifications_daily' => Verification::selectRaw('DATE(created_at) as date, COUNT(*) as count')
                ->where('created_at', '>=', now()->subDays(30))
                ->groupBy('date')->pluck('count', 'date'),
        ]);
    }
}
