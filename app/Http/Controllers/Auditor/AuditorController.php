<?php

namespace App\Http\Controllers\Auditor;

use App\Http\Controllers\Controller;
use Spatie\Activitylog\Models\Activity;

class AuditorController extends Controller
{
    public function index()
    {
        $recentLogs = Activity::with('causer')->latest()->take(15)->get();
        return view('auditor.dashboard', compact('recentLogs'));
    }

    public function logs()
    {
        $logs = Activity::with('causer', 'subject')->latest()->paginate(50);
        return view('auditor.logs', compact('logs'));
    }
}
