<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'type' => ['required', 'in:attendance,payroll,compliance,summary'],
            'period' => ['required', 'in:daily,weekly,monthly,yearly'],
        ];
    }

    public function messages(): array
    {
        return [
            'type.required' => 'A report type is required.',
            'type.in' => 'The selected report type is invalid.',
            'period.required' => 'A time period is required.',
            'period.in' => 'The selected time period is invalid.',
        ];
    }
}
