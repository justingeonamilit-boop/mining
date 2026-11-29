<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreContractorRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->role === 'super_admin'
            || ($this->user()?->role === 'admin' && $this->user()?->organization?->is_company === true);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'contact_email' => ['nullable', 'email', 'max:255'],
            'status' => ['required', 'in:active,suspended'],
            'subscription_status' => ['sometimes', 'in:trial,active,past_due,cancelled'],
            'payment_status' => ['sometimes', 'in:paid,pending,failed'],
            'subscription_renews_at' => ['sometimes', 'nullable', 'date'],
        ];
    }
}
