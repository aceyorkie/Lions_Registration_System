<?php

namespace App\Http\Requests\Portal;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdatePricingSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'registration_fee' => ['required', 'numeric', 'min:0', 'max:1000000'],
            'registration_fee_note' => ['nullable', 'string', 'max:120'],
            'raffle_ticket_price' => ['required', 'numeric', 'min:1', 'max:1000000'],
        ];
    }
}
