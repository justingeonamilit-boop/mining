<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateWorkerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'department' => ['sometimes', 'required', 'string', 'max:255'],
            'position' => ['sometimes', 'nullable', 'string', 'max:255'],
            'title' => ['sometimes', 'nullable', 'string', 'max:255'],
            'location' => ['sometimes', 'required', 'string', 'max:255'],
            'birthdate' => ['sometimes', 'nullable', 'date', 'before:today'],
            'status' => ['sometimes', 'required', 'string', 'in:active,inactive'],
            'base_salary' => ['sometimes', 'required', 'numeric', 'min:0'],
            'deductions' => ['sometimes', 'required', 'numeric', 'min:0'],
            'emergency_contact_name' => ['sometimes', 'nullable', 'string', 'max:255'],
            'emergency_contact_relationship' => ['sometimes', 'nullable', 'string', 'max:255'],
            'emergency_contact_phone' => ['sometimes', 'nullable', 'string', 'max:20'],
            'org_position_id' => ['sometimes', 'nullable', 'exists:org_positions,id'],
            'work_days' => ['sometimes', 'array', 'min:1', 'max:7'],
            'work_days.*' => ['integer', 'between:1,7', 'distinct'],
            'shift_start_time' => ['sometimes', 'required', 'date_format:H:i'],
            'shift_end_time' => ['sometimes', 'required', 'date_format:H:i', 'after:shift_start_time'],
            'shift_break_minutes' => ['sometimes', 'required', 'integer', 'min:0', 'max:240'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'A worker name is required.',
            'department.required' => 'A department is required.',
            'location.required' => 'A location is required.',
            'birthdate.date' => 'Birthdate must be a valid date.',
            'birthdate.before' => 'Birthdate must be before today.',
            'status.in' => 'Worker status must be either active or inactive.',
            'base_salary.min' => 'Base salary must be zero or greater.',
            'deductions.min' => 'Deductions must be zero or greater.',
        ];
    }
}
