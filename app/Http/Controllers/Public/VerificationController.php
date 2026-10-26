<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Graduate;
use App\Models\Verification;
use App\Services\FraudDetectionService;
use App\Services\SubscriptionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class VerificationController extends Controller
{
    public function __construct(
        private FraudDetectionService $fraudService,
        private SubscriptionService $subscriptionService
    ) {}

    public function index()
    {
        return view('public.verify');
    }

    public function search(Request $request)
    {
        $request->validate([
            'search_type'  => 'required|in:certificate_number,fayda_id',
            'search_query' => 'required|string|min:3|max:100',
        ]);

        $user = auth()->user();
        $subscription = null;

        // Check subscription for authenticated employers
        if ($user && $user->hasRole('employer')) {
            $subscription = $user->activeSubscription();
            
            // Check if employer has quota available
            if (!$subscription || !$subscription->hasQuotaAvailable()) {
                return back()->with('error', __('nacvs.no_quota_available'));
            }
        }

        $graduate = null;
        $query = trim($request->search_query);

        if ($request->search_type === 'certificate_number') {
            $graduate = Graduate::with('institution')
                ->where('certificate_number', $query)->first();
        } else {
            $graduate = Graduate::with('institution')
                ->where('fayda_national_id', $query)->first();
        }

        // Log verification attempt
        $log = Verification::create([
            'verifier_name'    => $request->verifier_name,
            'verifier_ip'      => $request->ip(),
            'search_type'      => $request->search_type,
            'search_query'     => $query,
            'graduate_id'      => $graduate?->id,
            'was_found'        => $graduate !== null,
            'was_valid'        => $graduate?->isVerified() ?? false,
            'user_agent'       => $request->userAgent(),
            'verified_by'      => auth()->id(),
            'subscription_id'  => $subscription?->id,
            'is_premium'       => $subscription !== null,
        ]);

        // Record subscription usage for authenticated employers
        if ($subscription) {
            $this->subscriptionService->recordVerificationUsage($subscription, $log->id);
        }

        // Run fraud detection
        if ($graduate) {
            $this->fraudService->checkAfterVerification($query, $request->ip());
        }

        return view('public.result', compact('graduate', 'query'));
    }

    public function show(string $certificate)
    {
        $graduate = Graduate::with('institution')->where('certificate_number', $certificate)->first();

        Verification::create([
            'verifier_ip'  => request()->ip(),
            'search_type'  => 'qr_code',
            'search_query' => $certificate,
            'graduate_id'  => $graduate?->id,
            'was_found'    => $graduate !== null,
            'was_valid'    => $graduate?->isVerified() ?? false,
        ]);

        if ($graduate) {
            $this->fraudService->checkAfterVerification($certificate, request()->ip());
        }

        return view('public.result', compact('graduate', 'certificate'));
    }

    public function downloadCertificate(Graduate $graduate)
    {
        abort_unless($graduate->isVerified(), 403, 'This credential is not available for download.');
        abort_unless($graduate->pdf_path && Storage::disk('local')->exists($graduate->pdf_path), 404, 'Certificate PDF not available.');

        return Storage::disk('local')->download(
            $graduate->pdf_path,
            $graduate->certificate_number . '_certificate.pdf',
            ['Content-Type' => 'application/pdf'],
        );
    }
}
