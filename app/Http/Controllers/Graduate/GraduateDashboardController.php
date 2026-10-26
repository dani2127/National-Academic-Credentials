<?php

namespace App\Http\Controllers\Graduate;

use App\Http\Controllers\Controller;
use App\Models\Graduate;
use App\Models\ErrorReport;
use App\Services\PdfService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class GraduateDashboardController extends Controller
{
    public function __construct(private PdfService $pdfService) {}

    /**
     * Main dashboard — finds the graduate record linked to this user.
     */
    public function index()
    {
        $graduate = Graduate::with([
            'institution', 'approvalWorkflows.actor', 'errorReports'
        ])
        ->where('user_id', auth()->id())
        ->orWhere('email', auth()->user()->email)
        ->latest()
        ->first();

        return view('graduate.dashboard', compact('graduate'));
    }

    /**
     * Full credential detail view.
     */
    public function credential()
    {
        $graduate = Graduate::with([
            'institution', 'approvalWorkflows.actor', 'errorReports'
        ])
        ->where('user_id', auth()->id())
        ->orWhere('email', auth()->user()->email)
        ->latest()
        ->first();

        // Check file existence
        $pdfExists = $graduate && $graduate->hasPdf()
            && Storage::disk('local')->exists($graduate->pdf_path);
        $qrExists = $graduate && $graduate->hasQrCode()
            && Storage::disk('local')->exists($graduate->qr_code_path);

        // Load QR SVG if available
        $qrSvg = $qrExists ? Storage::disk('local')->get($graduate->qr_code_path) : null;

        return view('graduate.credential', compact('graduate', 'pdfExists', 'qrExists', 'qrSvg'));
    }

    /**
     * Download PDF certificate.
     */
    public function downloadPdf()
    {
        $graduate = $this->getMyGraduate();
        abort_unless($graduate && $graduate->hasPdf(), 404, 'Certificate PDF not yet available.');

        $path = storage_path('app/' . $graduate->pdf_path);

        if (!file_exists($path)) {
            // Re-generate if missing
            $this->pdfService->generateCertificate($graduate);
        }

        return response()->download(
            storage_path('app/' . $graduate->pdf_path),
            $graduate->certificate_number . '_certificate.pdf'
        );
    }

    /**
     * Return/display QR code image.
     */
    public function qrCode()
    {
        $graduate = $this->getMyGraduate();
        abort_unless($graduate && $graduate->hasQrCode(), 404, 'QR code not yet available.');

        $svg = Storage::disk('local')->get($graduate->qr_code_path);
        return response($svg, 200)->header('Content-Type', 'image/svg+xml');
    }

    /**
     * Show error report form.
     */
    public function createErrorReport()
    {
        $graduate = $this->getMyGraduate();
        return view('graduate.errors.create', compact('graduate'));
    }

    /**
     * Store error report.
     */
    public function storeErrorReport(Request $request)
    {
        $data = $request->validate([
            'field_name'    => 'required|string|max:50',
            'current_value' => 'nullable|string|max:255',
            'correct_value' => 'required|string|max:255',
            'description'   => 'required|string|max:1000',
        ]);

        $graduate = $this->getMyGraduate();
        abort_unless($graduate, 404, 'No graduate record found for your account.');

        ErrorReport::create([
            'graduate_id'   => $graduate->id,
            'reported_by'   => auth()->id(),
            'field_name'    => $data['field_name'],
            'current_value' => $data['current_value'],
            'correct_value' => $data['correct_value'],
            'description'   => $data['description'],
            'status'        => 'pending',
        ]);

        activity('error_report')->causedBy(auth()->user())
            ->log("Error report filed for graduate #{$graduate->id}: field '{$data['field_name']}'");

        return redirect()->route('graduate.dashboard')
            ->with('success', 'Error report submitted. Your institution will review it shortly.');
    }

    private function getMyGraduate(): ?Graduate
    {
        return Graduate::with('institution')
            ->where('user_id', auth()->id())
            ->orWhere('email', auth()->user()->email)
            ->latest()
            ->first();
    }
}
