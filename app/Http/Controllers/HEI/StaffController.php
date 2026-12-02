<?php

namespace App\Http\Controllers\HEI;

use App\Http\Controllers\Controller;
use App\Mail\StaffInvitation;
use App\Models\HigherEducationInstitution;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

/**
 * The university's staff.
 *
 * Registrars and deans cannot sign up on the public form. Two people create their account:
 * 1. the HEI Admin adds the person (the account stays switched off, no email yet);
 * 2. the university's Vice President confirms (or declines);
 * 3. only then the person receives an invitation email and chooses their own password
 *    (StaffInvitationController). Nobody else ever sees or chooses that password.
 * The super admin can confirm when a university has no Vice President.
 */
class StaffController extends Controller
{
    public function index(): View
    {
        $admin = auth()->user();
        $institution = $this->institutionOf($admin) ?? ($admin->hasRole('hei-vp') ? $admin->institutions->first() : null);

        $staff = $this->staffQuery($admin)
            ->with(['roles', 'institutions', 'inviter', 'switchedOffBy'])
            ->orderBy('name')
            ->get()
            // People who need something done come first: waiting for the VP, then invited
            ->sortBy(fn (User $u) => $u->awaitsVpConfirmation() ? 0 : ($u->awaitsInvitation() ? 1 : 2))
            ->values();

        $requests = StaffRequestController::pendingFor($admin)
            ->with('institutions')
            ->oldest('email_verified_at')
            ->get();

        return view('hei.staff', [
            'institution' => $institution,
            'staff' => $staff,
            'requests' => $admin->hasRole('hei-vp') ? collect() : $requests,
            'roleLabels' => self::roleLabels(),
            'inviteRoles' => User::STAFF_INVITE_ROLES,
            'canAdd' => $this->institutionOf($admin) !== null,
            'canConfirm' => $admin->hasAnyRole(['hei-vp', 'super-admin']),
            'toConfirm' => $staff->filter->awaitsVpConfirmation()->count(),
            'reasonLabels' => User::switchOffReasonLabels(),
        ]);
    }

    /**
     * Add a registrar or dean. The account stays switched off and no email is sent until the
     * Vice President confirms.
     */
    public function store(Request $request): RedirectResponse
    {
        $admin = $request->user();
        $institution = $this->institutionOf($admin);
        abort_unless($institution, 403, __('Only a university HEI Admin can add staff here.'));

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class,
                // With an official domain, only university mailboxes are accepted
                function (string $attribute, mixed $value, \Closure $fail) use ($institution) {
                    if (! $institution->acceptsStaffEmail((string) $value)) {
                        $fail(__('Use an official :university address ending in @:domain.', [
                            'university' => $institution->name, 'domain' => $institution->email_domain,
                        ]));
                    }
                },
            ],
            'role' => ['required', Rule::in(User::STAFF_INVITE_ROLES)],
        ], [
            'email.unique' => __('An account with this email already exists.'),
            'role.in' => __('You can add registrars and deans. Vice presidents are added by the Ministry.'),
        ]);

        $staff = DB::transaction(function () use ($data, $admin, $institution) {
            $staff = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                // Unknown to everyone; the person replaces it through the invitation link
                'password' => Str::random(64),
                'is_active' => false,
                'requested_role' => $data['role'],
            ]);
            $staff->forceFill([
                'invited_by' => $admin->id,
                // No official domain: the Ministry also checks this person
                'ministry_check_required' => ! $institution->email_domain,
            ])->save();
            $staff->institutions()->attach($institution->id, ['role_in_hei' => $data['role']]);

            return $staff;
        });

        activity('user')->causedBy($admin)->performedOn($staff)
            ->withProperties(['role' => $data['role'], 'institution_id' => $institution->id])
            ->log('Staff member added, waiting for the Vice President');

        $vps = $this->vicePresidentsOf($institution);
        $role = self::roleLabels()[$data['role']];
        foreach ($vps as $vp) {
            // A courtesy note; the request is on the Staff page either way
            rescue(fn () => Mail::raw(
                __(':admin added :name (:email) as :role at :university. Please confirm or decline on the Staff page: :url', [
                    'admin' => $admin->name, 'name' => $staff->name, 'email' => $staff->email, 'role' => $role,
                    'university' => $institution->name, 'url' => route('hei.staff.index'),
                ]),
                fn ($message) => $message->to($vp->email)->subject(__('NACVS: a new staff member needs your confirmation'))
            ), report: true);
        }

        $next = $vps->isNotEmpty()
            ? __('The Vice President must confirm before the invitation is sent.')
            : __('Your university has no Vice President account yet, so the Ministry will confirm before the invitation is sent.');
        if ($staff->ministry_check_required) {
            $next .= ' '.__('Because your university has no official email domain, the Ministry will also check this person.');
        }

        return back()->with('success', __(':name was added.', ['name' => $staff->name]).' '.$next);
    }

    /**
     * The Vice President (or the super admin) confirms. The invitation is sent now, unless the
     * university has no official email domain: then the Ministry must approve first.
     * The Ministry is told about every confirmed staff member either way.
     */
    public function confirm(User $user): RedirectResponse
    {
        $actor = auth()->user();
        $staff = $this->staffQuery($actor)->findOrFail($user->id);
        abort_unless($staff->awaitsVpConfirmation(), 404);
        abort_if($staff->invited_by === $actor->id, 403, __('Someone else must confirm a staff member you added.'));

        $needsMinistry = $staff->ministry_check_required;

        $staff->forceFill([
            'staff_confirmed_at' => now(),
            'staff_confirmed_by' => $actor->id,
            'invited_at' => $needsMinistry ? null : now(),
        ])->save();

        activity('user')->causedBy($actor)->performedOn($staff)
            ->log($needsMinistry ? 'Staff member confirmed, waiting for the Ministry' : 'Staff member confirmed, invitation sent');

        self::notifyMinistry($staff, $actor, $needsMinistry);

        if ($needsMinistry) {
            return back()->with('success', __(':name is confirmed. The Ministry will check this person before the invitation is sent.', ['name' => $staff->name]));
        }

        return $this->sendInvitation($staff, $staff->institutions->first(), __(':name is confirmed.', ['name' => $staff->name]));
    }

    /**
     * Tell the Ministry's admins about a newly confirmed staff member: a notice, or a request
     * to approve when the university has no official email domain.
     */
    public static function notifyMinistry(User $staff, User $confirmedBy, bool $needsApproval): void
    {
        $institution = $staff->institutions->first();
        $role = self::roleLabels()[$staff->requested_role] ?? $staff->requested_role;
        $ministry = User::role('ministry-admin')->where('is_active', true)->get();

        $text = __(':name (:email) was added as :role at :university and confirmed by :confirmer.', [
            'name' => $staff->name, 'email' => $staff->email, 'role' => $role,
            'university' => $institution?->name, 'confirmer' => $confirmedBy->name,
        ]).' '.($needsApproval
            ? __('The university has no official email domain, so the invitation waits for your approval: :url', ['url' => route('ministry.staff.index')])
            : __('The invitation has been sent. All new staff accounts are listed here: :url', ['url' => route('ministry.staff.index')]));

        foreach ($ministry as $admin) {
            rescue(fn () => Mail::raw($text, fn ($message) => $message->to($admin->email)
                ->subject($needsApproval ? __('NACVS: a new staff account needs Ministry approval') : __('NACVS: new staff account'))
            ), report: true);
        }
    }

    /** The Vice President (or the super admin) declines: the unused account is deleted. */
    public function decline(User $user): RedirectResponse
    {
        $actor = auth()->user();
        $staff = $this->staffQuery($actor)->findOrFail($user->id);
        abort_unless($staff->awaitsVpConfirmation(), 404);

        activity('user')->causedBy($actor)
            ->withProperties(['name' => $staff->name, 'email' => $staff->email, 'role' => $staff->requested_role,
                'institution_id' => $staff->institutions->first()?->id, 'added_by' => $staff->invited_by])
            ->log('Staff member declined by the Vice President');

        // The account was never used: no password set, no records, no email sent
        $staff->delete();

        return back()->with('success', __(':name was declined and removed.', ['name' => $staff->name]));
    }

    /**
     * Switch off a registrar or dean, for example when they leave the university. The HEI
     * Admin or the Vice President can do it; it takes effect at once (EnsureUserIsActive
     * ends any open session on the next click). The super admin can also switch off a VP.
     */
    public function switchOff(Request $request, User $user): RedirectResponse
    {
        $actor = $request->user();
        $staff = $this->staffQuery($actor)->findOrFail($user->id);
        abort_if($staff->id === $actor->id, 403, __('You cannot switch off your own account.'));
        abort_unless($staff->is_active && $this->canSwitch($actor, $staff), 404);

        $data = $request->validate(['reason' => ['required', Rule::in(User::SWITCH_OFF_REASONS)]], [
            'reason.required' => __('Choose why this account is being switched off.'),
        ]);

        DB::transaction(function () use ($staff, $actor, $data) {
            $staff->forceFill([
                'is_active' => false,
                'switched_off_at' => now(),
                'switched_off_by' => $actor->id,
                'switched_off_reason' => $data['reason'],
                // "Remember me" cookies stop working too
                'remember_token' => Str::random(60),
            ])->save();

            // Close sessions on other devices now rather than on their next click
            if (config('session.driver') === 'database') {
                DB::table(config('session.table', 'sessions'))->where('user_id', $staff->id)->delete();
            }
        });

        activity('user')->causedBy($actor)->performedOn($staff)
            ->withProperties(['reason' => $data['reason']])
            ->log('Staff account switched off');

        $reason = User::switchOffReasonLabels()[$data['reason']];
        $this->tellManagers($staff, $actor, __(':actor switched off the NACVS account of :name (:email). Reason: :reason. They can no longer sign in. Staff page: :url', [
            'actor' => $actor->name, 'name' => $staff->name, 'email' => $staff->email, 'reason' => $reason, 'url' => route('hei.staff.index'),
        ]), __('NACVS: a staff account was switched off'));

        return back()->with('success', __(':name is switched off and can no longer sign in.', ['name' => $staff->name]));
    }

    /**
     * Switch a staff account back on. Only the Vice President (or the super admin) can, because
     * it gives access again; the other managers are told.
     */
    public function switchOn(Request $request, User $user): RedirectResponse
    {
        $actor = $request->user();
        $staff = $this->staffQuery($actor)->findOrFail($user->id);
        abort_unless($staff->isSwitchedOff() && $this->canSwitch($actor, $staff), 404);

        $staff->forceFill(['is_active' => true, 'switched_off_at' => null, 'switched_off_by' => null, 'switched_off_reason' => null])->save();

        activity('user')->causedBy($actor)->performedOn($staff)->log('Staff account switched back on');

        $this->tellManagers($staff, $actor, __(':actor switched the NACVS account of :name (:email) back on. They can sign in again. Staff page: :url', [
            'actor' => $actor->name, 'name' => $staff->name, 'email' => $staff->email, 'url' => route('hei.staff.index'),
        ]), __('NACVS: a staff account was switched back on'));

        return back()->with('success', __(':name is switched back on.', ['name' => $staff->name]));
    }

    /** Registrars and deans can be switched by their university; a VP only by the super admin. */
    public static function canSwitch(User $actor, User $staff): bool
    {
        if ($actor->hasRole('super-admin')) {
            return $staff->hasAnyRole(User::STAFF_SIGNUP_ROLES);
        }

        return $staff->hasAnyRole(User::STAFF_INVITE_ROLES);
    }

    /** Email the university's HEI Admins and Vice Presidents (not the person who acted). */
    private function tellManagers(User $staff, User $actor, string $text, string $subject): void
    {
        $institutionIds = $staff->institutions->pluck('id');
        $managers = User::role(['hei-admin', 'hei-vp'])->where('is_active', true)->where('id', '!=', $actor->id)
            ->whereHas('institutions', fn ($i) => $i->whereIn('higher_education_institutions.id', $institutionIds))
            ->get();

        foreach ($managers as $manager) {
            rescue(fn () => Mail::raw($text, fn ($message) => $message->to($manager->email)->subject($subject)), report: true);
        }
    }

    /** Active Vice Presidents of a university. */
    private function vicePresidentsOf(HigherEducationInstitution $institution)
    {
        return User::role('hei-vp')->where('is_active', true)
            ->whereHas('institutions', fn ($i) => $i->where('higher_education_institutions.id', $institution->id))
            ->get();
    }

    /** Send a new invitation; the previous link stops working. */
    public function resend(User $user): RedirectResponse
    {
        $admin = auth()->user();
        $staff = $this->staffQuery($admin)->findOrFail($user->id);
        abort_unless($staff->awaitsInvitation(), 404);

        $institution = $staff->institutions->first() ?? $this->institutionOf($admin);

        // A new unknown password changes the link's fingerprint, so older links stop working
        $staff->forceFill(['password' => Str::random(64), 'invited_at' => now()])->save();

        activity('user')->causedBy($admin)->performedOn($staff)->log('Staff invitation sent again');

        return $this->sendInvitation($staff, $institution, __('A new invitation was sent to :email.', ['email' => $staff->email]));
    }

    private function sendInvitation(User $staff, HigherEducationInstitution $institution, string $success): RedirectResponse
    {
        if (! self::deliverInvitation($staff, $institution)) {
            return back()->with('error', __('The account for :name is saved, but the invitation email could not be sent. Try "Send again" later.', ['name' => $staff->name]));
        }

        return back()->with('success', $success.' '.__('They will get an email to set their password.'));
    }

    /** Email the invitation link. False when the email could not be sent. */
    public static function deliverInvitation(User $staff, HigherEducationInstitution $institution): bool
    {
        $role = self::roleLabels()[$staff->requested_role] ?? $staff->requested_role;

        try {
            Mail::to($staff->email)->send(new StaffInvitation($staff, $institution, $role, $staff->invitationUrl()));
        } catch (Throwable $e) {
            report($e);

            return false;
        }

        return true;
    }

    /** Staff of the admin's university (all universities for the super admin). */
    private function staffQuery(User $admin): Builder
    {
        return User::query()
            ->where(fn ($q) => $q
                ->whereHas('roles', fn ($r) => $r->whereIn('name', User::STAFF_SIGNUP_ROLES))
                ->orWhereNotNull('invited_by'))
            ->when(! $admin->hasRole('super-admin'), fn ($q) => $q->whereHas('institutions',
                fn ($i) => $i->whereIn('higher_education_institutions.id', $admin->institutions->pluck('id'))
            ));
    }

    /** The university an HEI Admin manages; null for the super admin. */
    private function institutionOf(User $admin): ?HigherEducationInstitution
    {
        return $admin->hasRole('hei-admin') ? $admin->institutions->first() : null;
    }

    public static function roleLabels(): array
    {
        return [
            'hei-registrar' => __('Registrar'),
            'hei-dean' => __('Dean'),
            'hei-vp' => __('Vice President'),
        ];
    }
}
