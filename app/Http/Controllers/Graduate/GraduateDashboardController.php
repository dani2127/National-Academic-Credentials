<?php

namespace App\Http\Controllers\Graduate;

use App\Http\Controllers\Controller;
use App\Models\Graduate;
use App\Models\ErrorReport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class GraduateDashboardController extends Controller
{
    private function getGraduate(): ?Graduate
    {
        return Graduate::where('user_id', auth()->id())
            ->orWhere('email', auth()->user()->email)
            ->orWhere('fayda_national_id', auth()->user()->fayda_national_id)
            ->with('institution', 'documents', 'errorReports', 'approvalWorkflows.actor')
            ->first();
    }

    public function index()
    {
        $graduate = $this->getGraduate();
        return view('graduate.dashboard', compact('graduate'));
    }

    public function credential()
    {
        $graduate = $this->getGraduate();
        abort_if(!$graduate, 404, 'No credential record found for your account.');
        return view('graduate.credential', compact('graduate'));
    }

    public function downloadPdf(Graduate $graduate)
    {
        $g = $this->getGraduate();
        abort_if(!$g || !$g->hasPdf(), 404);
        return Storage::disk('local')->download($g->pdf_path, $g->certificate_number . '.pdf');
    }

    public function qrCode()
    {
        $graduate = $this->getGraduate();
        abort_if(!$graduate || !$graduate->hasQrCode(), 404);
        return view('graduate.qr', compact('graduate'));
    }

    public function createErrorReport()
    {
        $graduate = $this->getGraduate();
        abort_if(!$graduate, 404);
        return view('graduate.error-report', compact('graduate'));
    }

    public function storeErrorReport(Request $request)
    {
        $validated = $request->validate([
            'field_in_error' => 'required|string',
            'description'    => 'required|string|max:1000',
            'expected_value' => 'nullable|string|max:500',
        ]);

        $graduate = $this->getGraduate();
        abort_if(!$graduate, 404);

        ErrorReport::create([
            'graduate_id'    => $graduate->id,
            'reported_by'    => auth()->id(),
            'field_in_error' => $validated['field_in_error'],
            'description'    => $validated['description'],
            'expected_value' => $validated['expected_value'],
            'status'         => 'open',
        ]);

        return redirect()->route('graduate.dashboard')->with('success', 'Error report submitted. Your institution will review it shortly.');
    }
}
