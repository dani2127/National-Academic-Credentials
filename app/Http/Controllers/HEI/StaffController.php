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
 * The university's staff, managed by its HEI Admin.
 *
 * Registrars and deans cannot sign up on the public form. The HEI Admin creates their
 * account here; the person receives an invitation email and chooses their own password
 * (StaffInvitationController). The HEI Admin never sees or chooses a password.
 */
class StaffController extends Controller
{
    public function index(): View
    {
        $admin = auth()->user();
        $institution = $this->institutionOf($admin);

        $staff = $this->staffQuery($admin)
            ->with(['roles', 'institutions'])
            ->orderBy('name')
            ->get();

        $requests = StaffRequestController::pendingFor($admin)
            ->with('institutions')
            ->oldest('email_verified_at')
            ->get();

        return view('hei.staff', [
            'institution' => $institution,
            'staff' => $staff,
            'requests' => $requests,
            'roleLabels' => self::roleLabels(),
            'inviteRoles' => User::STAFF_INVITE_ROLES,
        ]);
    }

    /** Create a registrar or dean account and email the invitation. */
    public function store(Request $request): RedirectResponse
    {
        $admin = $request->user();
        $institution = $this->institutionOf($admin);
        abort_unless($institution, 403, __('Only a university HEI Admin can add staff here.'));

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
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
            $staff->forceFill(['invited_at' => now(), 'invited_by' => $admin->id])->save();
            $staff->institutions()->attach($institution->id, ['role_in_hei' => $data['role']]);

            return $staff;
        });

        activity('user')->causedBy($admin)->performedOn($staff)
            ->withProperties(['role' => $data['role'], 'institution_id' => $institution->id])
            ->log('Staff member invited');

        return $this->sendInvitation($staff, $institution, __(':name was added.', ['name' => $staff->name]));
    }

    /** Send a new invitation; the previous link stops working. */
    public function resend(User $user): RedirectResponse
    {
        $admin = auth()->user();
        $staff = $this->staffQuery($admin)->findOrFail($user->id);
        abort_unless($staff->awaitsInvitation(), 404);

        $institution = $staff->institutions->first() ?? $this->institutionOf($admin);

        // A new unknown password changes the link's fingerprint, so older links stop working
        $staff->forceFill(['password' => Str::random(64), 'invited_at' => now(), 'invited_by' => $admin->id])->save();

        activity('user')->causedBy($admin)->performedOn($staff)->log('Staff invitation sent again');

        return $this->sendInvitation($staff, $institution, __('A new invitation was sent to :email.', ['email' => $staff->email]));
    }

    private function sendInvitation(User $staff, HigherEducationInstitution $institution, string $success): RedirectResponse
    {
        $role = self::roleLabels()[$staff->requested_role] ?? $staff->requested_role;

        try {
            Mail::to($staff->email)->send(new StaffInvitation($staff, $institution, $role, $staff->invitationUrl()));
        } catch (Throwable $e) {
            report($e);

            return back()->with('error', __('The account for :name is saved, but the invitation email could not be sent. Try "Send again" later.', ['name' => $staff->name]));
        }

        return back()->with('success', $success.' '.__('They will get an email to set their password.'));
    }

    /** Staff of the admin's university (all universities for the super admin). */
    private function staffQuery(User $admin): Builder
    {
        return User::query()
            ->where(fn ($q) => $q
                ->whereHas('roles', fn ($r) => $r->whereIn('name', User::STAFF_SIGNUP_ROLES))
                ->orWhereNotNull('invited_at'))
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
