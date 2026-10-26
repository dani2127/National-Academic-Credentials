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
        $graduate = $this->getMyGraduate(['institution', 'approvalWorkflows.actor', 'errorReports']);

        return view('graduate.dashboard', compact('graduate'));
    }

    /**
     * Full credential detail view.
     */
    public function credential()
    {
        $graduate = $this->getMyGraduate(['institution', 'approvalWorkflows.actor', 'errorReports']);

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

        // Re-generate if the file went missing, and keep the path it was written to
        if (!Storage::disk('local')->exists($graduate->pdf_path)) {
            $graduate->update(['pdf_path' => $this->pdfService->generateCertificate($graduate)]);
        }

        return Storage::disk('local')->download(
            $graduate->pdf_path,
            $graduate->certificate_number . '_certificate.pdf',
            ['Content-Type' => 'application/pdf'],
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
            'field_name'    => 'required|in:' . implode(',', array_keys(ErrorReport::FIELDS)),
            'current_value' => 'nullable|string|max:255',
            'correct_value' => 'required|string|max:255',
            'description'   => 'required|string|max:1000',
        ]);

        $graduate = $this->getMyGraduate();
        abort_unless($graduate, 404, 'No graduate record found for your account.');

        // Form field names differ from the table: field_name → field_in_error, correct_value → expected_value
        ErrorReport::create([
            'graduate_id'    => $graduate->id,
            'reported_by'    => auth()->id(),
            'field_in_error' => $data['field_name'],
            'expected_value' => $data['correct_value'],
            'description'    => filled($data['current_value'])
                ? $data['description'] . "\n\nCurrently shown as: " . $data['current_value']
                : $data['description'],
            'status'         => ErrorReport::STATUS_OPEN,
        ]);

        activity('error_report')->causedBy(auth()->user())
            ->log("Error report filed for graduate #{$graduate->id}: field '{$data['field_name']}'");

        return redirect()->route('graduate.dashboard')
            ->with('success', 'Error report submitted. Your institution will review it shortly.');
    }

    /**
     * The graduate record linked to this account. Records are matched by user_id only;
     * matching on email alone let anyone with a graduate's email address (sign-up does
     * not prove ownership) see and download that person's certificate.
     *
     * An unlinked record with the same email is claimed once, and only when the
     * account's email is verified (admin-created and seeded accounts are).
     */
    private function getMyGraduate(array $with = ['institution']): ?Graduate
    {
        $user = auth()->user();

        $graduate = Graduate::with($with)->where('user_id', $user->id)->latest()->first();

        if (!$graduate && $user->hasVerifiedEmail()) {
            $graduate = Graduate::with($with)
                ->whereNull('user_id')
                ->where('email', $user->email)
                ->latest()
                ->first();

            $graduate?->update(['user_id' => $user->id]);
        }

        return $graduate;
    }
}
