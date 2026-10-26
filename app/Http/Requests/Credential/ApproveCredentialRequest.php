<?php

namespace App\Http\Requests\Credential;

use Illuminate\Foundation\Http\FormRequest;

/** Approve step (HEI or Ministry): remarks are optional. */
class ApproveCredentialRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // controllers authorize against the graduate via GraduatePolicy
    }

    public function rules(): array
    {
        return ['remarks' => 'nullable|string|max:500'];
    }
}
