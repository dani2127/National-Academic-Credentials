<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\RedirectResponse;

class VerifyEmailController extends Controller
{
    /**
     * Confirm an email address from the signed link in the confirmation message.
     * Works without a session: new accounts stay switched off until they confirm.
     */
    public function __invoke(string $id, string $hash): RedirectResponse
    {
        $user = User::findOrFail($id);

        // The link is signed; the hash also ties it to the address it was sent to
        abort_unless(hash_equals(sha1($user->getEmailForVerification()), $hash), 403);

        if ($user->markEmailAsVerified()) {
            event(new Verified($user));
            $user->activateAfterEmailConfirmed();
        }

        if (auth()->check()) {
            return redirect()->intended(route('dashboard', absolute: false).'?verified=1');
        }

        return redirect()->route('login')->with('status', match (true) {
            $user->awaitsStaffApproval()    => __('Email confirmed. Your university admin will now review your account; you can sign in once they approve it.'),
            $user->awaitsMinistryApproval() => __("Email confirmed. The Ministry of Education will now check your organisation's documents; we will email you once your account is approved."),
            default                         => __('Email confirmed. You can sign in now.'),
        });
    }
}
