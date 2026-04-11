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
use Illuminate\Http\Request;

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
            'pending_moe'    => Graduate::heiApproved()->count(),
            'approved_today' => Graduate::moeApproved()->whereDate('moe_approved_at', today())->count(),
            'approved_month' => Graduate::moeApproved()->whereMonth('moe_approved_at', now()->month)->count(),
            'total_approved' => Graduate::moeApproved()->count(),
            'open_fraud'     => FraudFlag::where('status', 'open')->count(),
            'institutions'   => HigherEducationInstitution::count(),
        ];
        $pendingQueue = Graduate::with('institution', 'submittedBy')->heiApproved()->latest('hei_approved_at')->take(10)->get();
        $recentFraud  = FraudFlag::with('graduate.institution')->where('status', 'open')->latest()->take(5)->get();
        return view('ministry.dashboard', compact('stats', 'pendingQueue', 'recentFraud'));
    }

    public function pending()
    {
        $graduates = Graduate::with('institution', 'submittedBy', 'heiApprovedBy')
            ->heiApproved()
            ->latest('hei_approved_at')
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
        $graduate->load('institution', 'submittedBy', 'heiApprovedBy', 'documents', 'approvalWorkflows.actor');
        return view('ministry.show', compact('graduate'));
    }

    public function approve(Request $request, Graduate $graduate)
    {
        $request->validate(['remarks' => 'nullable|string|max:500']);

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

        // Log workflow
        ApprovalWorkflow::create([
            'graduate_id' => $graduate->id,
            'actor_id'    => auth()->id(),
            'action'      => 'moe_approved',
            'stage'       => 'moe',
            'remarks'     => $request->remarks,
            'ip_address'  => $request->ip(),
        ]);

        // TODO: Send email notification to graduate

        return redirect()->route('ministry.credentials.pending')->with('success', "Credential for {$graduate->full_name} approved. Certificate: {$certNumber}");
    }

    public function reject(Request $request, Graduate $graduate)
    {
        $request->validate(['remarks' => 'required|string|max:500']);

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
}
