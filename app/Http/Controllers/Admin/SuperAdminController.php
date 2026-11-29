<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Graduate;
use App\Models\HigherEducationInstitution;
use App\Models\User;
use App\Models\FraudFlag;
use App\Services\SystemSettings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;
use Spatie\Permission\Models\Role;

class SuperAdminController extends Controller
{
    public function index()
    {
        $stats = [
            'total_users'        => User::count(),
            'total_institutions' => HigherEducationInstitution::count(),
            'total_graduates'    => Graduate::count(),
            'approved_graduates' => Graduate::moeApproved()->count(),
            'pending_graduates'  => Graduate::where('status', Graduate::STATUS_PENDING)->count() +
                                    Graduate::heiApproved()->count(),
            'flagged_graduates'  => Graduate::where('is_flagged_for_fraud', true)->count(),
        ];

        $recentUsers = User::with('roles')->latest()->take(10)->get();

        return view('admin.dashboard', compact('stats', 'recentUsers'));
    }

    // ── USERS ─────────────────────────────────────────────────
    public function users(Request $request)
    {
        $query = User::with('roles', 'institutions')->latest();

        if ($request->q) {
            $query->where(fn($q) => $q->where('name', 'like', "%{$request->q}%")
                ->orWhere('email', 'like', "%{$request->q}%"));
        }
        if ($request->role) {
            $query->whereHas('roles', fn($q) => $q->where('name', $request->role));
        }

        $users = $query->paginate(20);
        return view('admin.users', compact('users'));
    }

    public function storeUser(Request $request)
    {
        $data = $request->validate([
            'name'           => 'required|string|max:255',
            'email'          => 'required|email|unique:users',
            'role'           => 'required|string|exists:roles,name',
            'institution_id' => 'nullable|exists:higher_education_institutions,id',
            'password'       => 'required|string|min:8',
        ]);

        $user = User::create([
            'name'     => $data['name'],
            'email'    => $data['email'],
            'password' => bcrypt($data['password']),
            'is_active'=> true,
        ]);

        // The admin vouches for the address, so a graduate account can claim its record by email
        $user->forceFill(['email_verified_at' => now()])->save();

        $user->assignRole($data['role']);

        // Attach to institution via pivot if provided
        if (!empty($data['institution_id'])) {
            $user->institutions()->attach($data['institution_id'], ['role_in_hei' => $data['role']]);
        }

        activity('admin')->causedBy(auth()->user())->log("Created user {$user->email} with role {$data['role']}");

        return back()->with('success', "User {$user->name} created and assigned role '{$data['role']}'.");
    }

    public function updateRole(Request $request, User $user)
    {
        $data = $request->validate(['role' => 'required|string|exists:roles,name']);

        if ($user->is(auth()->user())) {
            return back()->with('error', 'You cannot change your own role.');
        }

        $user->syncRoles([$data['role']]);
        activity('admin')->causedBy(auth()->user())->log("Changed role of {$user->email} to {$data['role']}");
        return back()->with('success', "Role updated to '{$data['role']}'.");
    }

    public function toggleUser(User $user)
    {
        // Don't let an admin lock themselves (and possibly everyone) out
        if ($user->is(auth()->user())) {
            return back()->with('error', 'You cannot deactivate your own account.');
        }

        $user->update(['is_active' => !$user->is_active]);
        $status = $user->is_active ? 'activated' : 'deactivated';
        activity('admin')->causedBy(auth()->user())->log("User {$user->email} {$status}");
        return back()->with('success', "User {$user->name} has been {$status}.");
    }

    // ── INSTITUTIONS ───────────────────────────────────────────
    public function institutions()
    {
        $institutions = HigherEducationInstitution::withCount('graduates')->get();
        return view('admin.institutions', compact('institutions'));
    }

    public function storeInstitution(Request $request)
    {
        $data = $request->validate([
            'name'                    => 'required|string|max:255|unique:higher_education_institutions',
            // Becomes part of certificate numbers (ETH-2025-AAU-000001): letters and digits only
            'short_name'              => 'required|alpha_num:ascii|max:10|unique:higher_education_institutions',
            'institution_type'        => 'required|string',
            'moe_registration_number' => 'required|string|unique:higher_education_institutions',
            'established_year'        => 'nullable|integer|min:1900|max:' . date('Y'),
            'city'                    => 'required|string',
            'region'                  => 'required|string',
            'website'                 => 'nullable|url',
            'address'                 => 'nullable|string',
            // Staff accounts must then use this domain (StaffController)
            'email_domain'            => HigherEducationInstitution::emailDomainRules(),
        ], $this->emailDomainMessages());

        // Registration with the Ministry is the accreditation; new institutions start active
        $data['is_active']  = true;
        $data['created_by'] = $request->user()->id;
        $data['email_domain'] = isset($data['email_domain']) ? strtolower($data['email_domain']) : null;

        HigherEducationInstitution::create($data);

        return back()->with('success', "Institution '{$data['name']}' registered.");
    }

    /**
     * Set or clear a university's official staff email domain. Without one, any email is
     * allowed for staff but the Ministry must approve each new staff account.
     */
    public function updateEmailDomain(Request $request, HigherEducationInstitution $institution)
    {
        $data = $request->validate([
            'email_domain' => HigherEducationInstitution::emailDomainRules(),
        ], $this->emailDomainMessages());

        $old = $institution->email_domain;
        $institution->update(['email_domain' => isset($data['email_domain']) ? strtolower($data['email_domain']) : null]);

        activity('admin')->causedBy($request->user())->performedOn($institution)
            ->withProperties(['old' => $old, 'new' => $institution->email_domain])
            ->log('Staff email domain changed');

        return back()->with('success', $institution->email_domain
            ? __('Staff of :name must now use @:domain addresses.', ['name' => $institution->name, 'domain' => $institution->email_domain])
            : __(':name has no official email domain: the Ministry approves each new staff account.', ['name' => $institution->name]));
    }

    private function emailDomainMessages(): array
    {
        return [
            'email_domain.regex' => __('Enter only the part after @, for example aau.edu.et.'),
            'email_domain.not_in' => __('A free mailbox provider cannot be a university\'s official domain.'),
        ];
    }

    // ── SETTINGS ───────────────────────────────────────────────
    /** Public-check limits on the Settings page (PublicLookupGuard): setting key => highest allowed value */
    private const PUBLIC_LIMITS = [
        'public_checks_per_minute' => 60,
        'public_checks_per_hour'   => 1000,
        'public_checks_per_day'    => 10000,
        'public_miss_limit'        => 50,
        'public_miss_wait_minutes' => 1440,
        'fraud_reports_per_day'    => 100,
    ];

    public function settings(SystemSettings $systemSettings)
    {
        $settings = [
            'cert_prefix'      => $systemSettings->get('cert_prefix'),
            'fraud_threshold'  => $systemSettings->int('fraud_lookup_threshold'),
            'max_bulk'         => $systemSettings->int('max_bulk_records'),
            ...collect(self::PUBLIC_LIMITS)->keys()->mapWithKeys(fn ($key) => [$key => $systemSettings->int($key)])->all(),
            'system_email'     => config('mail.from.address'),
            'maintenance_mode' => app()->isDownForMaintenance(),
        ];
        return view('admin.settings', compact('settings'));
    }

    public function updateSettings(Request $request, SystemSettings $systemSettings)
    {
        $validated = $request->validate([
            'cert_prefix'     => 'required|alpha|max:5',
            'fraud_threshold' => 'required|integer|min:1|max:100',
            'max_bulk'        => 'required|integer|min:10|max:5000',
            ...collect(self::PUBLIC_LIMITS)->map(fn ($max) => "required|integer|min:1|max:{$max}")->all(),
        ]);

        $systemSettings->save([
            'cert_prefix'            => strtoupper($validated['cert_prefix']),
            'fraud_lookup_threshold' => $validated['fraud_threshold'],
            'max_bulk_records'       => $validated['max_bulk'],
            ...collect(self::PUBLIC_LIMITS)->keys()->mapWithKeys(fn ($key) => [$key => $validated[$key]])->all(),
        ]);

        activity('settings')->causedBy(auth()->user())->withProperties($validated)->log('System settings updated');

        return back()->with('success', 'Settings saved.');
    }

    public function clearCaches()
    {
        Artisan::call('cache:clear');
        Artisan::call('config:clear');
        Artisan::call('route:clear');
        Artisan::call('view:clear');
        return back()->with('success', 'All caches cleared.');
    }

    /** Sends one short e-mail right away, to check the mail set-up (Brevo key, sender address). */
    public function sendTestEmail(Request $request)
    {
        $to = $request->validate(['email' => 'required|email:rfc|max:255'])['email'];

        try {
            Mail::raw(
                'This is a test email from NACVS (' . config('app.url') . '). If you can read this, email sending works.',
                fn ($message) => $message->to($to)->subject('NACVS test email')
            );
        } catch (Throwable $e) {
            // The provider's message says what is wrong (bad key, unverified sender) without the key itself
            Log::error('Test email failed', ['mailer' => config('mail.default'), 'error' => Str::limit($e->getMessage(), 300)]);

            return back()->with('error', 'Sending failed (' . config('mail.default') . '): ' . Str::limit($e->getMessage(), 200));
        }

        return back()->with('success', "Test email sent to {$to} via " . config('mail.default') . '. Check the inbox and the spam folder.');
    }
}
