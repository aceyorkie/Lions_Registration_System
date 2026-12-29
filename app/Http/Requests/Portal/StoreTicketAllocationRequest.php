<?php

namespace App\Http\Requests\Portal;

use App\Enums\UserRole;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTicketAllocationRequest extends FormRequest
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
        $max = (int) config('event.tickets.max_number', 30000);

        return [
            'council_user_id' => [
                'nullable',
                'integer',
                'required_without:council',
                Rule::exists('users', 'id')->where('role', UserRole::Council->value),
            ],
            'council' => ['nullable', 'string', 'min:2', 'max:120', 'required_without:council_user_id'],
            'council_email' => ['nullable', 'string', 'email', 'max:255'],
            'quantity' => ['nullable', 'integer', 'min:1', 'max:'.$max, 'required_without:end_number'],
            'start_number' => ['nullable', 'integer', 'min:1', 'max:'.$max],
            'end_number' => ['nullable', 'integer', 'min:1', 'max:'.$max, 'required_without:quantity'],
            'price_per_ticket' => ['nullable', 'numeric', 'min:1', 'max:1000000'],
            'payment_deadline' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'council_user_id.required_without' => 'Please select a Council Member.',
            'council_user_id.exists' => 'Selected Council Member was not found.',
            'quantity.required_without' => 'Please enter the number of tickets to allocate.',
            'quantity.min' => 'Ticket quantity must be at least 1.',
            'quantity.max' => 'Ticket quantity exceeds the available ticket pool.',
        ];
    }
}
