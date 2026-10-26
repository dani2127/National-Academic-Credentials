<?php

namespace App\Http\Requests\ErrorReport;

use Illuminate\Foundation\Http\FormRequest;

/** Resolve or dismiss an error report: a note explaining the outcome is required. */
class CloseErrorReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('errorReport'));
    }

    public function rules(): array
    {
        return ['resolution_note' => 'required|string|min:1|max:1000'];
    }
}
