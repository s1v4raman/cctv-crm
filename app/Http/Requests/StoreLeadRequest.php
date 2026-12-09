<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreLeadRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $cleanGstin = strtoupper(preg_replace('/\s+/', '', (string) $this->input('gstin', '')));
        $merge = [
            'gstin' => $cleanGstin !== '' ? $cleanGstin : null,
        ];

        if (!$this->filled('company_legal_name') && $this->filled('company_name')) {
            $merge['company_legal_name'] = trim((string) $this->input('company_name'));
        }

        $this->merge($merge);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'customer_name'      => ['required', 'string', 'max:255'],
            'company_legal_name' => ['nullable', 'string', 'max:255'],
            'company_name'       => ['nullable', 'string', 'max:255'],
            'gstin'              => ['nullable', 'string', 'max:15'],
            'phone'              => ['required', 'string', 'max:20', 'regex:/^[0-9+\-\s()]+$/'],
            'email'              => ['nullable', 'email', 'max:255'],
            'site_address'       => ['nullable', 'string', 'max:1000'],
            'source'             => ['nullable', 'string', 'max:100'],
            'notes'              => ['nullable', 'string', 'max:2000'],
            'for_quote'          => ['nullable'],
            'return_to'          => ['nullable', 'string', 'max:255'],
        ];
    }
}
