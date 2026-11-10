<?php

namespace App\Http\Controllers\HEI;

use App\Http\Controllers\Controller;
use App\Models\Graduate;
use App\Services\CredentialWorkflowService;

class HEIDashboardController extends Controller
{
    public function __construct(private CredentialWorkflowService $workflow) {}

    public function index()
    {
        $user = auth()->user();
        $institution = $user->institution;

        if (!$institution) {
            return redirect()->route('dashboard')->with('error', 'You are not assigned to any institution.');
        }

        $stats = [
            'total'         => Graduate::forInstitution($institution->id)->count(),
            // Still inside the university: waiting for the Dean or the VP
            'in_review'     => Graduate::forInstitution($institution->id)
                ->whereIn('status', [Graduate::STATUS_PENDING, Graduate::STATUS_DEAN_APPROVED])->count(),
            'with_ministry' => Graduate::forInstitution($institution->id)->vpApproved()->count(),
            'approved'      => Graduate::forInstitution($institution->id)->moeApproved()->count(),
        ];

        // Dean, VP and HEI admin: what is waiting for them right now (null for other roles)
        $queue = $this->workflow->awaitingApproval($user)?->forInstitution($institution->id);
        $awaitingCount = $queue ? (clone $queue)->count() : null;
        $awaiting = $queue ? $queue->oldest()->take(5)->get() : collect();

        $recentGraduates = Graduate::with('submittedBy')
            ->forInstitution($institution->id)
            ->latest()->take(10)->get();

        $canAddGraduates = $user->hasAnyRole(['hei-admin', 'hei-registrar', 'super-admin']);

        return view('hei.dashboard', compact('stats', 'recentGraduates', 'institution', 'awaitingCount', 'awaiting', 'canAddGraduates'));
    }

    public function approvals()
    {
        $institution = auth()->user()->institution;
        $user = auth()->user();
        
        $query = Graduate::with('submittedBy')
            ->forInstitution($institution->id)
            ->latest();
            
        // Same queue as the dashboard: records waiting for this user's step
        if ($user->hasRole('hei-dean')) {
            $query = $this->workflow->awaitingApproval($user)->with('submittedBy')->forInstitution($institution->id)->latest();
            $stageLabel = __('Dean Review');
            $expectedStatus = Graduate::STATUS_PENDING;
        } elseif ($user->hasRole('hei-vp')) {
            $query = $this->workflow->awaitingApproval($user)->with('submittedBy')->forInstitution($institution->id)->latest();
            $stageLabel = __('VP Review');
            $expectedStatus = Graduate::STATUS_DEAN_APPROVED;
        } elseif ($user->hasRole('hei-admin')) {
            // Not yet signed off by the admin (signed records stay vp_approved for the Ministry)
            $query = $this->workflow->awaitingApproval($user)->with('submittedBy')->forInstitution($institution->id)->latest();
            $stageLabel = __('HEI Admin Review');
            $expectedStatus = Graduate::STATUS_VP_APPROVED;
        } else {
            // super-admin sees all pending HEI stages
            $query->whereIn('status', [
                Graduate::STATUS_PENDING,
                Graduate::STATUS_DEAN_APPROVED,
                Graduate::STATUS_VP_APPROVED,
            ]);
            $stageLabel = __('All HEI Stages');
            $expectedStatus = null;
        }

        $pendingGraduates = $query->paginate(50);

        return view('hei.approvals', compact('pendingGraduates', 'institution', 'stageLabel', 'expectedStatus'));
    }
}
