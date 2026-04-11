<?php

namespace App\Http\Controllers\Employer;

use App\Http\Controllers\Controller;
use App\Models\Graduate;
use App\Models\Verification;
use Illuminate\Http\Request;

class EmployerController extends Controller
{
    public function index()
    {
        $recentVerifications = Verification::with('graduate')
            ->where('verified_by_user_id', auth()->id())
            ->latest()
            ->take(5)
            ->get();

        $history = auth()->user()->bulkVerifications()->latest()->take(10)->get();

        $stats = [
            'total_searches'  => Verification::where('verified_by_user_id', auth()->id())->count(),
            'verified_found'  => Verification::where('verified_by_user_id', auth()->id())->where('result', 'verified')->count(),
            'not_found'       => Verification::where('verified_by_user_id', auth()->id())->where('result', 'not_found')->count(),
            'bulk_uploads'    => auth()->user()->bulkVerifications()->count(),
        ];

        return view('employer.dashboard', compact('history', 'stats', 'recentVerifications'));
    }

    public function verify()
    {
        $recentVerifications = Verification::with('graduate')
            ->where('verified_by_user_id', auth()->id())
            ->latest()
            ->take(10)
            ->get();

        return view('employer.verify', compact('recentVerifications'));
    }

    public function bulkUpload(Request $request)
    {
        $request->validate(['file' => 'required|mimes:xlsx,xls,csv|max:5120']);

        $path = $request->file('file')->store('bulk-uploads');

        auth()->user()->bulkVerifications()->create([
            'file_path'         => $path,
            'original_filename' => $request->file('file')->getClientOriginalName(),
            'status'            => 'processing',
        ]);

        // TODO: Dispatch ProcessBulkVerification job via queue
        return back()->with('success', 'File uploaded successfully. Verification results will be ready shortly.');
    }
}
