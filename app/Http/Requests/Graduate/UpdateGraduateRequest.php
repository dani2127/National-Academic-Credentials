<?php

namespace App\Http\Requests\Graduate;

use App\Models\Graduate;
use Illuminate\Foundation\Http\FormRequest;

class UpdateGraduateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('graduate'));
    }

    public function rules(): array
    {
        return [
            'first_name'       => 'required|string|max:100',
            'last_name'        => 'required|string|max:100',
            'grandfather_name' => 'nullable|string|max:100',
            'program_name'     => 'required|string|max:200',
            'field_of_study'   => 'required|string|max:200',
            'degree_type'      => 'required|in:' . implode(',', Graduate::DEGREE_TYPES),
            'graduation_year'  => 'required|digits:4',
            'graduation_date'  => 'required|date',
            'cgpa'             => 'nullable|numeric|min:0|max:4',
        ];
    }
}
