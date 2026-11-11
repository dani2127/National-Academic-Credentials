<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\EmployerProfile;
use App\Models\HigherEducationInstitution;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create(): View
    {
        return view('auth.register', [
            'institutions' => HigherEducationInstitution::active()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    /**
     * Handle an incoming registration request.
     *
     * New accounts start switched off. Confirming the email switches on graduates;
     * registrars, deans and vice presidents also need their university admin, and employers
     * the Ministry, which checks the organisation's TIN and trade license.
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'role' => ['required', Rule::in(User::SELF_SIGNUP_ROLES)],
            'institution_id' => [
                Rule::requiredIf(in_array($request->input('role'), User::STAFF_SIGNUP_ROLES, true)),
                'nullable',
                Rule::exists('higher_education_institutions', 'id')->where('is_active', true),
            ],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            ...$this->employerRules($request),
        ], [
            'institution_id.required' => __('Choose the university you work at.'),
            'tin.regex' => __('The TIN is the 10-digit Taxpayer Identification Number on your tax registration.'),
            'license.max' => __('The trade license file must be smaller than 2 MB.'),
        ]);

        $user = DB::transaction(function () use ($data) {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => Hash::make($data['password']),
                'is_active' => false,
                'requested_role' => $data['role'],
            ]);

            if (in_array($data['role'], User::STAFF_SIGNUP_ROLES, true)) {
                $user->institutions()->attach($data['institution_id'], ['role_in_hei' => $data['role']]);
            }

            if ($data['role'] === 'employer') {
                $license = $data['license'];
                $user->employerProfile()->create([
                    'organization_name' => $data['organization_name'],
                    'organization_type' => $data['organization_type'],
                    'tin'               => $data['tin'],
                    'contact_title'     => $data['contact_title'],
                    'contact_phone'     => $data['contact_phone'],
                    'license_name'      => $license->getClientOriginalName(),
                    'license_mime'      => $license->getMimeType(),
                    'license_data'      => base64_encode($license->get()),
                ]);
            }

            return $user;
        });

        // Sends the "confirm your email" link. A mail failure must not lose the account:
        // signing in later sends a new link.
        try {
            event(new Registered($user));
        } catch (Throwable $e) {
            Log::error('Confirmation email could not be sent', ['user_id' => $user->id, 'type' => get_class($e)]);

            return redirect()->route('login')->with('status',
                __('Your account was created, but we could not send the confirmation email. Sign in to get a new link.'));
        }

        return redirect()->route('login')->with('status', __(
            'Almost done! We sent a confirmation link to :email. Open it to activate your account (check the spam folder too).',
            ['email' => $user->email]
        ));
    }

    /** Employers sign up for an organisation: the Ministry checks its TIN and trade license. */
    private function employerRules(Request $request): array
    {
        if ($request->input('role') !== 'employer') {
            return [];
        }

        return [
            'organization_name' => ['required', 'string', 'max:200'],
            'organization_type' => ['required', Rule::in(array_keys(EmployerProfile::ORGANIZATION_TYPES))],
            'tin'               => ['required', 'regex:/^\d{10}$/'],
            'contact_title'     => ['required', 'string', 'max:120'],
            'contact_phone'     => ['required', 'string', 'max:30', 'regex:/^\+?[0-9 ]{9,20}$/'],
            'license'           => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:2048'],
        ];
    }
}
