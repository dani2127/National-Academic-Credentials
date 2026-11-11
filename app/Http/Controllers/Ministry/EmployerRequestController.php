<?php

namespace App\Http\Controllers\Ministry;

use App\Http\Controllers\Controller;
use App\Models\EmployerProfile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;

/**
 * Organisations that signed up as employers and confirmed their email. The Ministry checks
 * the TIN and trade license before the account can verify credentials.
 */
class EmployerRequestController extends Controller
{
    public function index(): View
    {
        $requests = EmployerProfile::awaitingReview()->with('user')->oldest()->get();

        $recent = EmployerProfile::whereIn('status', [EmployerProfile::STATUS_APPROVED, EmployerProfile::STATUS_REJECTED])
            ->with('user', 'reviewer')->latest('reviewed_at')->take(10)->get();

        return view('ministry.employer-requests', compact('requests', 'recent'));
    }

    /** The uploaded trade license, opened in the browser. */
    public function license(EmployerProfile $profile): Response
    {
        $profile->makeVisible('license_data');

        // A safe name and type only: both come from the uploader
        $mime = in_array($profile->license_mime, ['application/pdf', 'image/jpeg', 'image/png'], true)
            ? $profile->license_mime : 'application/octet-stream';
        $name = preg_replace('/[^A-Za-z0-9._-]/', '_', $profile->license_name);

        return response(base64_decode($profile->license_data), 200, [
            'Content-Type'           => $mime,
            'Content-Disposition'    => 'inline; filename="'.$name.'"',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; img-src 'self'; style-src 'unsafe-inline'",
        ]);
    }

    public function approve(EmployerProfile $profile): RedirectResponse
    {
        $profile = EmployerProfile::awaitingReview()->findOrFail($profile->id);
        $user = $profile->user;

        // New sign-ups are switched on here; accounts from before this check already are
        if ($user->requested_role === 'employer') {
            $user->grantRequestedRole();
        }
        $profile->update([
            'status'      => EmployerProfile::STATUS_APPROVED,
            'reviewed_by' => auth()->id(),
            'reviewed_at' => now(),
        ]);

        activity('user')->causedBy(auth()->user())->performedOn($user)->log('Employer sign-up approved');

        // A courtesy note; the approval stands even if the mail can't be sent
        rescue(fn () => Mail::raw(
            __(':org has been approved on NACVS. You can sign in at :url', ['org' => $profile->organization_name, 'url' => route('login')]),
            fn ($message) => $message->to($user->email)->subject(__('Your NACVS employer account is approved'))
        ), report: true);

        return back()->with('success', __(':org can now sign in.', ['org' => $profile->organization_name]));
    }

    public function reject(Request $request, EmployerProfile $profile): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:500']]);
        $profile = EmployerProfile::awaitingReview()->findOrFail($profile->id);
        $user = $profile->user;

        // A new sign-up stays switched off; an existing account stays locked to Employer →
        // Organisation, where it can correct the details. The rejection email says why.
        $user->forceFill(['requested_role' => null])->save();
        $profile->update([
            'status'           => EmployerProfile::STATUS_REJECTED,
            'reviewed_by'      => auth()->id(),
            'reviewed_at'      => now(),
            'rejection_reason' => $data['reason'],
        ]);

        activity('user')->causedBy(auth()->user())->performedOn($user)->log('Employer sign-up rejected');

        rescue(fn () => Mail::raw(
            __("The Ministry of Education could not approve :org on NACVS.\n\nReason: :reason\n\nPlease contact the Ministry if you have questions.", [
                'org' => $profile->organization_name, 'reason' => $data['reason'],
            ]),
            fn ($message) => $message->to($user->email)->subject(__('Your NACVS employer account was not approved'))
        ), report: true);

        return back()->with('success', __('Request from :org rejected.', ['org' => $profile->organization_name]));
    }
}
