<?php

namespace App\Http\Requests\Portal;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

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
            'council' => ['required', 'string', 'min:2', 'max:120'],
            'start_number' => ['required', 'integer', 'min:1', 'max:'.$max],
            'end_number' => ['required', 'integer', 'gte:start_number', 'max:'.$max],
            'can_approve_payments' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }
}
