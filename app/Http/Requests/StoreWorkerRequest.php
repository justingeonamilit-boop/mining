<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreWorkerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'department' => ['required', 'string', 'max:255'],
            'position' => ['nullable', 'string', 'max:255'],
            'title' => ['nullable', 'string', 'max:255'],
            'location' => ['required', 'string', 'max:255'],
            'birthdate' => ['nullable', 'date', 'before:today'],
            'emergency_contact_name' => ['nullable', 'string', 'max:255'],
            'emergency_contact_relationship' => ['nullable', 'string', 'max:255'],
            'emergency_contact_phone' => ['nullable', 'string', 'max:20'],
            'work_days' => ['nullable', 'array', 'min:1', 'max:7'],
            'work_days.*' => ['integer', 'between:1,7', 'distinct'],
            'shift_start_time' => ['nullable', 'date_format:H:i'],
            'shift_end_time' => ['nullable', 'date_format:H:i', 'after:shift_start_time'],
            'shift_break_minutes' => ['nullable', 'integer', 'min:0', 'max:240'],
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
        ];
    }
}
