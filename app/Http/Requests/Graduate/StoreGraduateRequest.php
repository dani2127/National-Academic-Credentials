<?php

namespace App\Http\Requests\Graduate;

use App\Models\Graduate;
use Illuminate\Foundation\Http\FormRequest;

class StoreGraduateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // route middleware limits this to HEI staff
    }

    public function rules(): array
    {
        return [
            'first_name'        => 'required|string|max:100',
            'last_name'         => 'required|string|max:100',
            'grandfather_name'  => 'nullable|string|max:100',
            'date_of_birth'     => 'nullable|date',
            'gender'            => 'nullable|in:Male,Female',
            'fayda_national_id' => 'nullable|string|max:20',
            'student_id_number' => 'required|string|max:50',
            'email'             => 'nullable|email',
            'phone'             => 'nullable|string|max:20',
            'program_name'      => 'required|string|max:200',
            'field_of_study'    => 'required|string|max:200',
            'degree_type'       => 'required|in:' . implode(',', Graduate::DEGREE_TYPES),
            'graduation_year'   => 'required|digits:4|integer|min:1990|max:' . (date('Y') + 1),
            'graduation_date'   => 'required|date',
            'cgpa'              => 'nullable|numeric|min:0|max:4',
        ];
    }
}
