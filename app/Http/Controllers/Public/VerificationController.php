<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Graduate;
use App\Services\PdfService;
use App\Services\SubscriptionService;
use App\Services\VerificationService;
use Illuminate\Http\Request;

class VerificationController extends Controller
{
    public function __construct(
        private VerificationService $verifier,
        private SubscriptionService $subscriptionService
    ) {}

    public function index()
    {
        return view('public.verify');
    }

    public function search(Request $request)
    {
        $user = auth()->user();

        // Fayda ID lookups are for signed-in employers only (see User::canLookupByFayda)
        $allowedTypes = $user?->canLookupByFayda()
            ? [VerificationService::TYPE_CERTIFICATE, VerificationService::TYPE_FAYDA]
            : [VerificationService::TYPE_CERTIFICATE];

        $request->validate([
            'search_type'  => 'required|in:' . implode(',', $allowedTypes),
            'search_query' => 'required|string|min:3|max:100',
        ], [
            'search_type.in' => __('Searching by Fayda National ID is only available to signed-in employers. Please use the certificate number.'),
        ]);
        $subscription = null;

        // Employers verify against their subscription quota (taken atomically up front)
        if ($user && $user->hasRole('employer')) {
            $subscription = $user->activeSubscription();

            if (!$subscription || !$this->subscriptionService->consumeQuota($subscription)) {
                return back()->with('error', __('nacvs.no_quota_available'));
            }
        }

        $result = $this->verifier->verify($request->search_type, $request->search_query, $request->search_type, [
            'verifier_name'   => $request->verifier_name,
            'verifier_ip'     => $request->ip(),
            'user_agent'      => $request->userAgent(),
            'verified_by'     => $user?->id,
            'subscription_id' => $subscription?->id,
            'is_premium'      => $subscription !== null,
        ]);

        if ($subscription) {
            $this->subscriptionService->recordVerificationUsage($subscription, $result->log->id);
        }

        return view('public.result', [
            'graduate'   => $result->graduate,
            'query'      => $result->log->search_query,
            'searchType' => $request->search_type,   // to search again the same way from the result page
        ]);
    }

    public function show(string $certificate)
    {
        $result = $this->verifier->verify(VerificationService::TYPE_CERTIFICATE, $certificate, 'qr_code', [
            'verifier_ip' => request()->ip(),
        ]);

        return view('public.result', ['graduate' => $result->graduate, 'certificate' => $certificate]);
    }

    public function downloadCertificate(Graduate $graduate, PdfService $pdf)
    {
        abort_unless($graduate->hasPdf(), 403, 'This credential is not available for download.');

        return response($pdf->render($graduate), 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $graduate->certificate_number . '_certificate.pdf"',
        ]);
    }
}
