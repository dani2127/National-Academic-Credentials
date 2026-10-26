<?php

namespace App\Http\Controllers\Ministry;

use App\Http\Controllers\Controller;
use App\Models\Graduate;
use App\Models\HigherEducationInstitution;
use App\Models\ApprovalWorkflow;
use App\Models\FraudFlag;
use App\Models\Verification;
use App\Services\QrCodeService;
use App\Services\PdfService;
use App\Services\CertificateNumberService;
use App\Mail\CertificateIssued;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;

class MinistryDashboardController extends Controller
{
    public function __construct(
        private QrCodeService $qrCodeService,
        private PdfService $pdfService,
        private CertificateNumberService $certService,
    ) {}

    public function index()
    {
        $stats = [
            'pending_moe'    => Graduate::vpApproved()->count(),
            'approved_today' => Graduate::moeApproved()->whereDate('moe_approved_at', today())->count(),
            'approved_month' => Graduate::moeApproved()->whereMonth('moe_approved_at', now()->month)->count(),
            'total_approved' => Graduate::moeApproved()->count(),
            'open_fraud'     => FraudFlag::where('status', 'open')->count(),
            'institutions'   => HigherEducationInstitution::count(),
        ];
        $pendingQueue = Graduate::with('institution', 'submittedBy')->vpApproved()->latest('vp_approved_at')->take(10)->get();
        $recentFraud  = FraudFlag::with('graduate.institution')->where('status', 'open')->latest()->take(5)->get();
        return view('ministry.dashboard', compact('stats', 'pendingQueue', 'recentFraud'));
    }

    public function pending()
    {
        $graduates = Graduate::with('institution', 'submittedBy', 'deanApprovedBy', 'vpApprovedBy')
            ->vpApproved()
            ->latest('vp_approved_at')
            ->paginate(20);
        return view('ministry.pending', compact('graduates'));
    }

    public function credentials()
    {
        $graduates = Graduate::with('institution')
            ->latest()
            ->paginate(20);
        return view('ministry.credentials', compact('graduates'));
    }

    public function show(Graduate $graduate)
    {
        $graduate->load('institution', 'submittedBy', 'deanApprovedBy', 'vpApprovedBy', 'documents', 'approvalWorkflows.actor');
        return view('ministry.show', compact('graduate'));
    }

    public function approve(Request $request, Graduate $graduate)
    {
        $request->validate(['remarks' => 'nullable|string|max:500']);

        // Only records the HEI has fully approved; also stops re-approval issuing a new certificate number
        if ($graduate->status !== Graduate::STATUS_VP_APPROVED) {
            return back()->with('error', 'Only credentials approved by the institution can be approved by the Ministry.');
        }

        // Generate certificate number
        $certNumber = $this->certService->generate($graduate);
        $graduate->update(['certificate_number' => $certNumber]);

        // Generate QR code
        $qrPath = $this->qrCodeService->generate($graduate);
        $graduate->update(['qr_code_path' => $qrPath]);

        // Generate PDF
        $pdfPath = $this->pdfService->generateCertificate($graduate);
        $graduate->update(['pdf_path' => $pdfPath]);

        // Update status
        $graduate->update([
            'status'          => Graduate::STATUS_MOE_APPROVED,
            'moe_approved_by' => auth()->id(),
            'moe_approved_at' => now(),
            'remarks'         => $request->remarks,
        ]);

        if (filter_var($graduate->email, FILTER_VALIDATE_EMAIL)) {
            Mail::to($graduate->email)->queue(new CertificateIssued($graduate->fresh(['institution'])));
            $graduate->update(['certificate_emailed_at' => now()]);
        } else {
            Log::warning('Approved credential has no deliverable graduate email.', [
                'graduate_id' => $graduate->id,
                'certificate_number' => $certNumber,
            ]);
        }

        // Log workflow
        ApprovalWorkflow::create([
            'graduate_id' => $graduate->id,
            'actor_id'    => auth()->id(),
            'action'      => 'moe_approved',
            'stage'       => 'moe',
            'remarks'     => $request->remarks,
            'ip_address'  => $request->ip(),
        ]);

        return redirect()->route('ministry.credentials.pending')->with('success', "Credential for {$graduate->full_name} approved. Certificate: {$certNumber}");
    }

    public function reject(Request $request, Graduate $graduate)
    {
        $request->validate(['remarks' => 'required|string|max:500']);

        // An issued credential is withdrawn with revoke, not reject
        if ($graduate->status !== Graduate::STATUS_VP_APPROVED) {
            return back()->with('error', 'Only credentials awaiting Ministry review can be rejected.');
        }

        $graduate->update([
            'status'  => Graduate::STATUS_MOE_REJECTED,
            'remarks' => $request->remarks,
        ]);

        ApprovalWorkflow::create([
            'graduate_id' => $graduate->id,
            'actor_id'    => auth()->id(),
            'action'      => 'moe_rejected',
            'stage'       => 'moe',
            'remarks'     => $request->remarks,
            'ip_address'  => $request->ip(),
        ]);

        return redirect()->route('ministry.credentials.pending')->with('success', "Credential rejected with remarks.");
    }

    public function revoke(Request $request, Graduate $graduate)
    {
        $request->validate(['remarks' => 'required|string|max:500']);
        $graduate->update(['status' => Graduate::STATUS_REVOKED, 'remarks' => $request->remarks]);
        ApprovalWorkflow::create([
            'graduate_id' => $graduate->id,
            'actor_id'    => auth()->id(),
            'action'      => 'revoked',
            'stage'       => 'moe',
            'remarks'     => $request->remarks,
            'ip_address'  => $request->ip(),
        ]);
        return back()->with('success', 'Credential revoked.');
    }

    public function fraud()
    {
        $flags = FraudFlag::with('graduate.institution', 'flaggedBy')->latest()->paginate(20);
        return view('ministry.fraud', compact('flags'));
    }

    public function resolveFlag(Request $request, FraudFlag $flag)
    {
        $flag->update([
            'status'             => 'resolved',
            'investigation_notes'=> $request->notes ?? 'Resolved by ministry admin.',
            'investigated_by'    => auth()->id(),
            'investigated_at'    => now(),
        ]);

        // Clear fraud flag on graduate if no more open flags
        $openCount = FraudFlag::where('graduate_id', $flag->graduate_id)->where('status', 'open')->count();
        if ($openCount === 0) {
            Graduate::where('id', $flag->graduate_id)->update(['is_flagged_for_fraud' => false]);
        }

        activity('fraud')->causedBy(auth()->user())->log("Fraud flag #{$flag->id} resolved.");
        return back()->with('success', 'Fraud flag resolved.');
    }

    public function analytics()
    {
        return view('ministry.analytics');
    }

    public function analyticsData()
    {
        return response()->json([
            'by_status' => Graduate::selectRaw('status, COUNT(*) as count')->groupBy('status')->pluck('count', 'status'),
            'monthly'   => Graduate::selectRaw('MONTH(created_at) as month, COUNT(*) as count')
                ->whereYear('created_at', now()->year)
                ->groupBy('month')->pluck('count', 'month'),
            'by_institution' => Graduate::selectRaw('institution_id, COUNT(*) as count')
                ->with('institution:id,short_name')
                ->groupBy('institution_id')
                ->orderByDesc('count')->take(10)->get()
                ->map(fn($g) => ['name' => $g->institution?->short_name ?? 'Unknown', 'count' => $g->count]),
            'verifications_daily' => Verification::selectRaw('DATE(created_at) as date, COUNT(*) as count')
                ->where('created_at', '>=', now()->subDays(30))
                ->groupBy('date')->pluck('count', 'date'),
        ]);
    }

    public function deliveryDispatch(Request $request, Graduate $graduate)
    {
        abort_if($graduate->status !== Graduate::STATUS_MOE_APPROVED, 422, __('Credential must be approved before delivery tracking'));
        abort_if($graduate->certificate_dispatched_at, 422, __('Already dispatched'));

        $graduate->update(['certificate_dispatched_at' => now()]);

        ApprovalWorkflow::create([
            'graduate_id' => $graduate->id,
            'actor_id'    => auth()->id(),
            'action'      => 'certificate_dispatched',
            'stage'       => 'delivery',
            'ip_address'  => $request->ip(),
        ]);

        activity('credential')->causedBy(auth()->user())->performedOn($graduate)
            ->withProperties(['field' => 'certificate_dispatched_at'])
            ->log('Certificate marked as dispatched');

        return redirect()->back()->with('success', __('Certificate marked as dispatched'));
    }

    public function deliveryDeliver(Request $request, Graduate $graduate)
    {
        abort_if($graduate->status !== Graduate::STATUS_MOE_APPROVED, 422, __('Credential must be approved before delivery tracking'));
        abort_if(!$graduate->certificate_dispatched_at, 422, __('Certificate must be dispatched first'));
        abort_if($graduate->certificate_delivered_at, 422, __('Already delivered'));

        $graduate->update(['certificate_delivered_at' => now()]);

        ApprovalWorkflow::create([
            'graduate_id' => $graduate->id,
            'actor_id'    => auth()->id(),
            'action'      => 'certificate_delivered',
            'stage'       => 'delivery',
            'ip_address'  => $request->ip(),
        ]);

        activity('credential')->causedBy(auth()->user())->performedOn($graduate)
            ->withProperties(['field' => 'certificate_delivered_at'])
            ->log('Certificate marked as delivered');

        return redirect()->back()->with('success', __('Certificate marked as delivered'));
    }

    public function deliveryReturn(Request $request, Graduate $graduate)
    {
        abort_if($graduate->status !== Graduate::STATUS_MOE_APPROVED, 422, __('Credential must be approved before delivery tracking'));
        abort_if(!$graduate->certificate_dispatched_at, 422, __('Certificate must be dispatched first'));
        abort_if($graduate->certificate_delivered_at, 422, __('Cannot mark as returned if already delivered'));
        abort_if($graduate->certificate_returned_at, 422, __('Already returned'));

        $graduate->update(['certificate_returned_at' => now()]);

        ApprovalWorkflow::create([
            'graduate_id' => $graduate->id,
            'actor_id'    => auth()->id(),
            'action'      => 'certificate_returned',
            'stage'       => 'delivery',
            'ip_address'  => $request->ip(),
        ]);

        activity('credential')->causedBy(auth()->user())->performedOn($graduate)
            ->withProperties(['field' => 'certificate_returned_at'])
            ->log('Certificate marked as returned');

        return redirect()->back()->with('success', __('Certificate marked as returned'));
    }

    public function errorReports()
    {
        $reports = \App\Models\ErrorReport::with(['graduate.institution', 'reportedBy', 'resolvedBy'])
            ->latest()
            ->paginate(20);

        return view('ministry.error-reports.index', compact('reports'));
    }

    public function showErrorReport(\App\Models\ErrorReport $errorReport)
    {
        $errorReport->load([
            'graduate.institution',
            'graduate.approvalWorkflows.actor',
            'reportedBy',
            'resolvedBy'
        ]);

        return view('ministry.error-reports.show', compact('errorReport'));
    }

    public function markErrorUnderReview(Request $request, \App\Models\ErrorReport $errorReport)
    {
        abort_if(in_array($errorReport->status, ['resolved', 'dismissed']), 422, 'Cannot modify a resolved or dismissed report.');

        $errorReport->update(['status' => 'under_review']);

        activity('error_report')
            ->causedBy(auth()->user())
            ->performedOn($errorReport)
            ->log('Error report marked as under review');

        return redirect()->back()->with('success', __('Error report marked as under review.'));
    }

    public function resolveErrorReport(Request $request, \App\Models\ErrorReport $errorReport)
    {
        abort_if(in_array($errorReport->status, ['resolved', 'dismissed']), 422, 'Cannot modify a resolved or dismissed report.');

        $request->validate([
            'resolution_note' => 'required|string|min:1|max:1000',
        ]);

        $errorReport->update([
            'status'          => 'resolved',
            'resolved_by'     => auth()->id(),
            'resolved_at'     => now(),
            'resolution_note' => $request->resolution_note,
        ]);

        activity('error_report')
            ->causedBy(auth()->user())
            ->performedOn($errorReport)
            ->log('Error report resolved');

        return redirect()->back()->with('success', __('Error report resolved successfully.'));
    }

    public function dismissErrorReport(Request $request, \App\Models\ErrorReport $errorReport)
    {
        abort_if(in_array($errorReport->status, ['resolved', 'dismissed']), 422, 'Cannot modify a resolved or dismissed report.');

        $request->validate([
            'resolution_note' => 'required|string|min:1|max:1000',
        ]);

        $errorReport->update([
            'status'          => 'dismissed',
            'resolved_by'     => auth()->id(),
            'resolved_at'     => now(),
            'resolution_note' => $request->resolution_note,
        ]);

        activity('error_report')
            ->causedBy(auth()->user())
            ->performedOn($errorReport)
            ->log('Error report dismissed');

        return redirect()->back()->with('success', __('Error report dismissed.'));
    }
}
