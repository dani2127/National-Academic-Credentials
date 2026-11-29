<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Controllers\HEI\StaffController;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\Rules;
use Illuminate\View\View;

/**
 * The page behind the link in a staff invitation email: the person chooses their own password.
 *
 * The link is signed and expires (checked here, to show a clear message), and it carries a
 * fingerprint of the current password, so it works only once and only for the latest
 * invitation. Setting the password also confirms the email, because only the owner of the
 * mailbox could open the link.
 */
class StaffInvitationController extends Controller
{
    public function show(Request $request, User $user, string $hash): View|RedirectResponse
    {
        if (! $request->hasValidSignature()) {
            return $this->expired();
        }
        if (! $this->isValid($user, $hash)) {
            return $this->usedOrReplaced();
        }

        $acceptUrl = URL::temporarySignedRoute(
            'staff-invitation.accept',
            Carbon::createFromTimestamp((int) $request->query('expires')),
            ['user' => $user->id, 'hash' => $hash]
        );

        return view('auth.staff-invitation', [
            'staff' => $user,
            'institution' => $user->institutions->first(),
            'roleLabel' => StaffController::roleLabels()[$user->requested_role] ?? $user->requested_role,
            'acceptUrl' => $acceptUrl,
        ]);
    }

    public function accept(Request $request, User $user, string $hash): RedirectResponse
    {
        if (! $request->hasValidSignature()) {
            return $this->expired();
        }
        if (! $this->isValid($user, $hash)) {
            return $this->usedOrReplaced();
        }

        $request->validate([
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        $user->forceFill([
            'password' => $request->string('password')->toString(),
            'email_verified_at' => now(),
        ])->save();
        $user->grantRequestedRole();

        activity('user')->causedBy($user)->performedOn($user)->log('Staff invitation accepted');

        return redirect()->route('login')->with('status', __('Your password is set. You can sign in now.'));
    }

    private function isValid(User $user, string $hash): bool
    {
        return $user->awaitsInvitation() && hash_equals($user->invitationFingerprint(), $hash);
    }

    private function expired(): RedirectResponse
    {
        return redirect()->route('login')->withErrors([
            'email' => __('This invitation link has expired or is not complete. Ask your HEI Admin to send a new invitation.'),
        ]);
    }

    private function usedOrReplaced(): RedirectResponse
    {
        return redirect()->route('login')->withErrors([
            'email' => __('This invitation link has already been used or was replaced by a newer one. Sign in, or ask your HEI Admin to send a new invitation.'),
        ]);
    }
}
