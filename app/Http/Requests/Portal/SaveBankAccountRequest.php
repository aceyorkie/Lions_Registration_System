<?php

namespace App\Http\Requests\Portal;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class SaveBankAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'bank_name' => trim((string) $this->input('bank_name', '')),
            'account_name' => trim((string) $this->input('account_name', '')),
            'account_number' => trim((string) $this->input('account_number', '')),
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'bank_name' => ['required', 'string', 'min:2', 'max:160'],
            'account_name' => ['required', 'string', 'min:2', 'max:200'],
            'account_number' => ['required', 'string', 'min:3', 'max:120'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }
}
