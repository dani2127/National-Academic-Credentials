<?php

namespace App\Http\Controllers\HEI;

use App\Http\Controllers\Controller;
use App\Models\Graduate;

class HEIDashboardController extends Controller
{
    public function index()
    {
        $institution = auth()->user()->institution;

        if (!$institution) {
            return redirect()->route('dashboard')->with('error', 'You are not assigned to any institution.');
        }

        $stats = [
            'total'       => Graduate::forInstitution($institution->id)->count(),
            'pending'     => Graduate::forInstitution($institution->id)->pending()->count(),
            'hei_approved'=> Graduate::forInstitution($institution->id)->heiApproved()->count(),
            'approved'    => Graduate::forInstitution($institution->id)->moeApproved()->count(),
        ];

        $recentGraduates = Graduate::with('submittedBy')
            ->forInstitution($institution->id)
            ->latest()->take(10)->get();

        return view('hei.dashboard', compact('stats', 'recentGraduates', 'institution'));
    }

    public function approvals()
    {
        $institution = auth()->user()->institution;
        $user = auth()->user();
        
        $query = Graduate::with('submittedBy')
            ->forInstitution($institution->id)
            ->latest();
            
        if ($user->hasRole('hei-dean')) {
            $query->pending();
            $stageLabel = __('Dean Review');
            $expectedStatus = Graduate::STATUS_PENDING;
        } elseif ($user->hasRole('hei-vp')) {
            $query->deanApproved();
            $stageLabel = __('VP Review');
            $expectedStatus = Graduate::STATUS_DEAN_APPROVED;
        } elseif ($user->hasRole('hei-admin')) {
            $query->vpApproved();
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
