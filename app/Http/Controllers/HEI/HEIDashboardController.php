<?php

namespace App\Http\Controllers\HEI;

use App\Http\Controllers\Controller;
use App\Models\Graduate;
use App\Models\ApprovalWorkflow;
use Illuminate\Http\Request;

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
        $pendingGraduates = Graduate::with('submittedBy')
            ->forInstitution($institution->id)
            ->pending()
            ->latest()
            ->paginate(20);

        return view('hei.approvals', compact('pendingGraduates', 'institution'));
    }
}
