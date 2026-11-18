<?php

namespace App\Http\Controllers\Ministry;

use App\Http\Controllers\Controller;
use App\Models\FraudFlag;
use App\Models\Graduate;
use App\Models\HigherEducationInstitution;
use App\Models\Verification;
use App\Support\LocalDay;

/**
 * Ministry dashboard and analytics. Credential decisions live in CredentialController,
 * fraud in FraudController, error reports in ErrorReportController.
 */
class MinistryDashboardController extends Controller
{
    public function index()
    {
        // "Today" and "this month" are Ethiopian days (LocalDay), and the month is this year's
        $today = LocalDay::today();
        $stats = [
            'pending_moe'    => Graduate::vpApproved()->count(),
            'approved_today' => Graduate::moeApproved()->where('moe_approved_at', '>=', LocalDay::range($today)[0])
                ->where('moe_approved_at', '<', LocalDay::range($today)[1])->count(),
            'approved_month' => Graduate::moeApproved()->where('moe_approved_at', '>=', LocalDay::monthRange($today)[0])
                ->where('moe_approved_at', '<', LocalDay::monthRange($today)[1])->count(),
            'total_approved' => Graduate::moeApproved()->count(),
            'open_fraud'     => FraudFlag::open()->count(),
            'institutions'   => HigherEducationInstitution::count(),
        ];
        // Oldest first: the record that has waited longest is the next to decide
        $pendingQueue = Graduate::with('institution', 'submittedBy')->vpApproved()->oldest('vp_approved_at')->take(10)->get();
        $recentFraud  = FraudFlag::with('graduate.institution')->open()->latest()->take(5)->get();
        return view('ministry.dashboard', compact('stats', 'pendingQueue', 'recentFraud'));
    }

    /**
     * National analytics. The figures are worked out here and drawn straight away, so the
     * page never shows empty boxes while data loads. Every day and month in a range is
     * listed, zero included, and nothing after today is drawn.
     */
    public function analytics()
    {
        // Days and months are Ethiopian ones (LocalDay): a lookup at 01:00 in Addis Ababa is
        // today's, even though it is still yesterday in UTC
        $today = LocalDay::today();

        // Counted by the database, one row per local day, so millions of lookups or records
        // cost the same as a few
        $countPerDay = fn ($query, $from) => $query->where('created_at', '>=', LocalDay::utc($from))
            ->toBase()->selectRaw(LocalDay::dateSql('created_at') . ' as day, COUNT(*) as total')->groupBy('day')
            ->pluck('total', 'day')->map(fn ($n) => (int) $n);

        // Verification lookups per day, last 30 days (today last)
        $perDay = $countPerDay(Verification::query(), $today->subDays(29));
        $daily = collect(range(29, 0))->map(fn ($back) => $today->subDays($back))
            ->map(fn ($day) => ['date' => $day->toDateString(), 'label' => $day->format('j M'), 'count' => $perDay[$day->toDateString()] ?? 0]);

        // Records sent in by the universities per month, last 12 months (this month last);
        // at most ~365 daily rows come back and are added up per month here
        $firstMonth = $today->startOfMonth()->subMonths(11);
        $perMonth = $countPerDay(Graduate::query(), $firstMonth)
            ->groupBy(fn ($total, $day) => substr($day, 0, 7), preserveKeys: true)
            ->map(fn ($days) => $days->sum());
        $monthly = collect(range(11, 0))->map(fn ($back) => $today->startOfMonth()->subMonths($back))
            ->map(fn ($month) => ['label' => $month->format('M'), 'title' => $month->format('F Y'), 'count' => $perMonth[$month->format('Y-m')] ?? 0]);

        // Where every credential is in the approval process, in order
        $byStatus = Graduate::selectRaw('status, COUNT(*) as count')->groupBy('status')->pluck('count', 'status');
        $pipeline = [
            ['label' => __('Waiting for Dean'), 'count' => (int) ($byStatus[Graduate::STATUS_PENDING] ?? 0),       'tone' => 'waiting'],
            ['label' => __('Waiting for VP'), 'count' => (int) ($byStatus[Graduate::STATUS_DEAN_APPROVED] ?? 0), 'tone' => 'waiting'],
            ['label' => __('Waiting for Ministry'), 'count' => (int) ($byStatus[Graduate::STATUS_VP_APPROVED] ?? 0),   'tone' => 'ministry'],
            ['label' => __('Verified'),                     'count' => (int) ($byStatus[Graduate::STATUS_MOE_APPROVED] ?? 0),  'tone' => 'done'],
        ];
        $stopped = [
            ['label' => __('Rejected'), 'count' => (int) collect(Graduate::REJECTED_STATUSES)->sum(fn ($s) => $byStatus[$s] ?? 0)],
            ['label' => __('Revoked'),  'count' => (int) ($byStatus[Graduate::STATUS_REVOKED] ?? 0)],
        ];

        // Universities with the most records, and how many of those are verified
        $universities = HigherEducationInstitution::withCount([
                'graduates',
                'graduates as verified_count' => fn ($q) => $q->where('status', Graduate::STATUS_MOE_APPROVED),
            ])
            ->whereHas('graduates')   // works on MySQL and SQLite, unlike HAVING without GROUP BY
            ->orderByDesc('graduates_count')->take(10)->get(['id', 'name', 'short_name']);

        $stats = [
            'in_register' => (int) ($byStatus[Graduate::STATUS_MOE_APPROVED] ?? 0),
            'waiting'     => (int) ($byStatus[Graduate::STATUS_VP_APPROVED] ?? 0),
            'lookups'     => $daily->sum('count'),
            'universities' => HigherEducationInstitution::count(),
        ];

        return view('ministry.analytics', compact('stats', 'daily', 'monthly', 'pipeline', 'stopped', 'universities'));
    }

    public function analyticsData()
    {
        return response()->json([
            'by_status' => Graduate::selectRaw('status, COUNT(*) as count')->groupBy('status')->pluck('count', 'status'),
            // Counted per day by the database (DATE() works on MySQL and SQLite), added up per month here
            'monthly'   => Graduate::whereYear('created_at', now()->year)->toBase()
                ->selectRaw('DATE(created_at) as day, COUNT(*) as total')->groupBy('day')
                ->pluck('total', 'day')
                ->groupBy(fn ($total, $day) => (int) substr($day, 5, 2), preserveKeys: true)
                ->map(fn ($days) => (int) $days->sum())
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
