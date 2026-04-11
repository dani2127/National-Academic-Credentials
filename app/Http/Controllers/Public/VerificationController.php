<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Graduate;
use App\Models\Verification;
use App\Services\FraudDetectionService;
use Illuminate\Http\Request;

class VerificationController extends Controller
{
    public function __construct(private FraudDetectionService $fraudService) {}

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
        ]);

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
}
