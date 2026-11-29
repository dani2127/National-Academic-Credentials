<?php

namespace App\Http\Controllers\Ministry;

use App\Http\Controllers\Controller;
use App\Http\Controllers\HEI\StaffController;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Staff accounts created by universities, seen by the Ministry.
 *
 * Every staff member a university adds and its Vice President confirms is listed here (the
 * Ministry is also emailed). At a university without an official email domain, the Ministry
 * must approve the person before the invitation is sent.
 */
class StaffAccountController extends Controller
{
    /** How many recent staff accounts the page lists. */
    private const RECENT = 100;

    public function index(): View
    {
        $waiting = User::awaitingMinistryStaffCheck()
            ->with(['institutions', 'inviter'])
            ->oldest('staff_confirmed_at')
            ->get();

        $recent = User::whereNotNull('invited_by')
            ->whereNotIn('id', $waiting->pluck('id'))
            ->with(['institutions', 'inviter', 'roles'])
            ->latest()
            ->limit(self::RECENT)
            ->get();

        $confirmers = User::whereIn('id', $waiting->pluck('staff_confirmed_by')->merge($recent->pluck('staff_confirmed_by'))->filter()->unique())
            ->pluck('name', 'id');

        return view('ministry.staff', [
            'waiting' => $waiting,
            'recent' => $recent,
            'confirmers' => $confirmers,
            'roleLabels' => StaffController::roleLabels(),
            'limit' => self::RECENT,
        ]);
    }

    /** Approve a staff member at a university without an official email domain: send the invitation. */
    public function approve(User $user): RedirectResponse
    {
        $staff = User::awaitingMinistryStaffCheck()->findOrFail($user->id);

        $staff->forceFill([
            'ministry_approved_at' => now(),
            'ministry_approved_by' => auth()->id(),
            'invited_at' => now(),
        ])->save();

        activity('user')->causedBy(auth()->user())->performedOn($staff)->log('Staff member approved by the Ministry, invitation sent');

        if (! StaffController::deliverInvitation($staff, $staff->institutions->first())) {
            return back()->with('error', __('The approval for :name is saved, but the invitation email could not be sent. The university HEI Admin can use "Send again".', ['name' => $staff->name]));
        }

        return back()->with('success', __(':name is approved. They will get an email to set their password.', ['name' => $staff->name]));
    }

    /** Decline: the unused account is deleted. */
    public function decline(User $user): RedirectResponse
    {
        $staff = User::awaitingMinistryStaffCheck()->findOrFail($user->id);

        activity('user')->causedBy(auth()->user())
            ->withProperties(['name' => $staff->name, 'email' => $staff->email, 'role' => $staff->requested_role,
                'institution_id' => $staff->institutions->first()?->id, 'added_by' => $staff->invited_by,
                'confirmed_by' => $staff->staff_confirmed_by])
            ->log('Staff member declined by the Ministry');

        // The account was never used: no password set, no records, no invitation sent
        $staff->delete();

        return back()->with('success', __(':name was declined and removed.', ['name' => $staff->name]));
    }
}
