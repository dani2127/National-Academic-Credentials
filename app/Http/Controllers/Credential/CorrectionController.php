<?php

namespace App\Http\Controllers\Credential;

use App\Exceptions\WorkflowException;
use App\Http\Controllers\Controller;
use App\Models\GraduateCorrection;
use App\Services\CorrectionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Corrections of issued credentials, shared by the HEI (hei.corrections.*) and Ministry
 * (ministry.corrections.*) route groups. University staff see their own university's;
 * the Dean, VP and Ministry approve their step (CorrectionService::blockReason).
 */
class CorrectionController extends Controller
{
    public function __construct(private CorrectionService $corrections) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $prefix = $this->prefix($request);

        $query = GraduateCorrection::with(['graduate.institution', 'requestedBy', 'deanApprovedBy', 'vpApprovedBy', 'moeApprovedBy', 'rejectedBy'])
            ->when($prefix === 'hei' && ! $user->hasRole('super-admin'),
                fn ($q) => $q->forInstitutions($user->institutions->pluck('id')));

        // Waiting for this person first, then everything else still waiting, then the decided ones
        $mine = (clone $query)->awaitingStepOf($user)->pluck('id');
        $corrections = $query
            ->orderByRaw('case when status in (?, ?, ?) then 0 else 1 end', GraduateCorrection::PENDING)
            ->latest()
            ->paginate(20);

        return view('corrections.index', [
            'corrections' => $corrections,
            'mine' => $mine,
            'prefix' => $prefix,
            'blockReason' => fn (GraduateCorrection $c) => $this->corrections->blockReason($c, $user),
        ]);
    }

    public function approve(Request $request, GraduateCorrection $correction): RedirectResponse
    {
        $this->ensureVisible($request, $correction);

        try {
            $message = $this->corrections->approve($correction, $request->user());
        } catch (WorkflowException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', $message);
    }

    public function reject(Request $request, GraduateCorrection $correction): RedirectResponse
    {
        $this->ensureVisible($request, $correction);
        $note = $request->validate(['note' => ['required', 'string', 'max:1000']], [], ['note' => __('reason')])['note'];

        try {
            $this->corrections->reject($correction, $request->user(), $note);
        } catch (WorkflowException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', __('The correction was not approved. The graduate was told why.'));
    }

    /** University staff only reach their own university's corrections. */
    private function ensureVisible(Request $request, GraduateCorrection $correction): void
    {
        $user = $request->user();
        if ($this->prefix($request) === 'hei' && ! $user->hasRole('super-admin')) {
            abort_unless($user->belongsToInstitution($correction->graduate->institution_id), 404);
        }
    }

    private function prefix(Request $request): string
    {
        return str_starts_with((string) $request->route()?->getName(), 'ministry.') ? 'ministry' : 'hei';
    }
}
