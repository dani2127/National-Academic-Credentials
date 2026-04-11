<?php

namespace App\Http\Controllers\Employer;

use App\Http\Controllers\Controller;

class EmployerController extends Controller
{
    public function index()
    {
        $history = auth()->user()->bulkVerifications()->latest()->take(10)->get();
        return view('employer.dashboard', compact('history'));
    }

    public function verify()
    {
        return view('employer.verify');
    }

    public function bulkUpload(\Illuminate\Http\Request $request)
    {
        $request->validate(['file' => 'required|mimes:xlsx,xls,csv|max:5120']);
        // Store and dispatch job
        $path = $request->file('file')->store('bulk-uploads');
        $bulk = auth()->user()->bulkVerifications()->create([
            'file_path'         => $path,
            'original_filename' => $request->file('file')->getClientOriginalName(),
            'status'            => 'processing',
        ]);
        // TODO: Dispatch ProcessBulkVerification job
        return back()->with('success', 'File uploaded. Results will be ready shortly.');
    }
}
