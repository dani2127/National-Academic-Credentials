<?php

namespace App\Http\Controllers\HEI;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Mail;

/**
 * People who signed up as registrar, dean or vice president of a university and confirmed
 * their email, before the public sign-up form was closed to staff. Their university's admin
 * still decides. The list itself is shown on the Staff page (StaffController).
 */
class StaffRequestController extends Controller
{
    /** The old Staff Requests page now lives on the Staff page. */
    public function index(): RedirectResponse
    {
        return redirect()->route('hei.staff.index');
    }

    public function approve(User $user): RedirectResponse
    {
        $user = self::pendingFor(auth()->user())->findOrFail($user->id);   // only requests for the admin's own university
        $user->grantRequestedRole();

        activity('user')->causedBy(auth()->user())->performedOn($user)->log('Staff sign-up approved');

        // A courtesy note; the approval stands even if the mail can't be sent
        rescue(fn () => Mail::raw(
            __('Your NACVS account has been approved. You can sign in at :url', ['url' => route('login')]),
            fn ($message) => $message->to($user->email)->subject(__('Your NACVS account is approved'))
        ), report: true);

        return back()->with('success', __(':name can now sign in.', ['name' => $user->name]));
    }

    public function reject(User $user): RedirectResponse
    {
        $user = self::pendingFor(auth()->user())->findOrFail($user->id);

        // The account stays switched off and is no longer linked to the university
        $user->institutions()->detach();
        $user->forceFill(['requested_role' => null])->save();

        activity('user')->causedBy(auth()->user())->performedOn($user)->log('Staff sign-up rejected');

        return back()->with('success', __('Request from :name rejected.', ['name' => $user->name]));
    }

    /** Confirmed, still switched-off staff sign-ups for the admin's university (all, for super admins). */
    public static function pendingFor(User $admin): Builder
    {
        return User::query()
            ->whereIn('requested_role', User::STAFF_SIGNUP_ROLES)
            ->whereNotNull('email_verified_at')
            ->where('is_active', false)
            ->when(!$admin->hasRole('super-admin'), fn ($q) => $q->whereHas('institutions',
                fn ($i) => $i->whereIn('higher_education_institutions.id', $admin->institutions->pluck('id'))
            ));
    }
}
