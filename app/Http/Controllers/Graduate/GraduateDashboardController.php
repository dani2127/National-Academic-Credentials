<?php

namespace App\Http\Controllers\Graduate;

use App\Http\Controllers\Controller;
use App\Models\Graduate;
use App\Models\ErrorReport;
use App\Services\PdfService;
use App\Services\QrCodeService;
use Illuminate\Http\Request;

class GraduateDashboardController extends Controller
{
    public function __construct(private PdfService $pdfService, private QrCodeService $qrCodeService) {}

    /**
     * Main dashboard — finds the graduate record linked to this user.
     */
    public function index()
    {
        $graduate = $this->getMyGraduate(['institution', 'approvalWorkflows.actor', 'errorReports.correction']);

        return view('graduate.dashboard', compact('graduate'));
    }

    /**
     * Full credential detail view.
     */
    public function credential()
    {
        $graduate = $this->getMyGraduate(['institution', 'approvalWorkflows.actor', 'errorReports.correction']);

        // Both are built on demand for a verified credential, so no stored file is needed
        $pdfExists = $graduate && $graduate->hasPdf();
        $qrExists = $graduate && $graduate->hasQrCode();
        $qrSvg = $qrExists ? $this->qrCodeService->svg($graduate) : null;

        return view('graduate.credential', compact('graduate', 'pdfExists', 'qrExists', 'qrSvg'));
    }

    /**
     * Download PDF certificate.
     */
    public function downloadPdf()
    {
        $graduate = $this->getMyGraduate();
        abort_unless($graduate && $graduate->hasPdf(), 404, 'Certificate PDF not yet available.');

        return response($this->pdfService->render($graduate), 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $graduate->certificate_number . '_certificate.pdf"',
        ]);
    }

    /**
     * Return/display QR code image.
     */
    /** The QR code page: the code large, what it is for, and download / print / copy. */
    public function qrPage()
    {
        $graduate = $this->getMyGraduate();
        abort_unless($graduate && $graduate->hasQrCode(), 404, 'QR code not yet available.');

        return view('graduate.qr', [
            'graduate' => $graduate,
            'qrSvg'    => $this->qrCodeService->svg($graduate),
            'link'     => route('public.verify.show', $graduate->certificate_number),
        ]);
    }

    /** The QR code as an image file (the Download button). */
    public function qrCode()
    {
        $graduate = $this->getMyGraduate();
        abort_unless($graduate && $graduate->hasQrCode(), 404, 'QR code not yet available.');

        return response($this->qrCodeService->svg($graduate), 200, [
            'Content-Type'        => 'image/svg+xml',
            'Content-Disposition' => 'attachment; filename="' . $graduate->certificate_number . '-qr.svg"',
        ]);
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
