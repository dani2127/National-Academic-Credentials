<?php

namespace App\Http\Requests\Credential;

use Illuminate\Foundation\Http\FormRequest;

/** Reject or revoke step: a reason is required so the registrar/graduate can see it. */
class RejectCredentialRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // controllers authorize against the graduate via GraduatePolicy
    }

    public function rules(): array
    {
        return ['remarks' => 'required|string|min:1|max:1000'];
    }
}
