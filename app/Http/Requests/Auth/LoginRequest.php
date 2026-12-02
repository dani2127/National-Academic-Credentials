<?php

namespace App\Http\Requests\Auth;

use Illuminate\Auth\Events\Lockout;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ];
    }

    /**
     * Attempt to authenticate the request's credentials.
     *
     * @throws ValidationException
     */
    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();

        if (! Auth::attempt($this->only('email', 'password'), $this->boolean('remember'))) {
            RateLimiter::hit($this->throttleKey());

            throw ValidationException::withMessages([
                'email' => trans('auth.failed'),
            ]);
        }

        // Deactivated (or not-yet-activated) accounts may not sign in; say what is missing
        $user = Auth::user();
        if (! $user->is_active) {
            Auth::guard('web')->logout();

            throw ValidationException::withMessages(['email' => $this->inactiveMessage($user)]);
        }

        RateLimiter::clear($this->throttleKey());
    }

    /**
     * Ensure the login request is not rate limited.
     *
     * @throws ValidationException
     */
    public function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), 5)) {
            return;
        }

        event(new Lockout($this));

        $seconds = RateLimiter::availableIn($this->throttleKey());

        throw ValidationException::withMessages([
            'email' => trans('auth.throttle', [
                'seconds' => $seconds,
                'minutes' => ceil($seconds / 60),
            ]),
        ]);
    }

    /**
     * Why a switched-off account can't sign in. An unconfirmed email gets a fresh link
     * (at most one a minute), since the first one may have gone to spam or expired.
     */
    private function inactiveMessage(\App\Models\User $user): string
    {
        if (! $user->hasVerifiedEmail() && $user->requested_role) {
            if (RateLimiter::attempt('confirm-email:'.$user->id, 1, fn () => rescue(fn () => $user->sendEmailVerificationNotification(), report: true), 60)) {
                return __('Please confirm your email first. We sent a new confirmation link to :email.', ['email' => $user->email]);
            }

            return __('Please confirm your email first. Use the link we sent to :email.', ['email' => $user->email]);
        }

        if ($user->awaitsMinistryApproval()) {
            return __("Your email is confirmed. The Ministry of Education is checking your organisation's documents; you will get an email once your account is approved.");
        }

        if ($user->awaitsStaffApproval()) {
            return __('Your email is confirmed. Your university admin still needs to approve your account.');
        }

        if ($user->isSwitchedOff()) {
            return __("Your university switched off this account on :date. If this is a mistake, contact your university's Vice President.", [
                'date' => $user->switched_off_at->timezone(config('nacvs.timezone'))->format('d M Y'),
            ]);
        }

        return __('Your account is not active. Please contact an administrator.');
    }

    /**
     * Get the rate limiting throttle key for the request.
     */
    public function throttleKey(): string
    {
        return Str::transliterate(Str::lower($this->string('email')).'|'.$this->ip());
    }
}
