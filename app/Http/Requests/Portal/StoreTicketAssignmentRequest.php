<?php

namespace App\Http\Requests\Portal;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreTicketAssignmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && ($user->isAdmin() || $user->isCouncil());
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $max = (int) config('event.tickets.max_number', 30000);

        return [
            'participant_name' => ['required', 'string', 'min:2', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'contact_number' => ['nullable', 'string', 'max:50'],
            'start_number' => ['required', 'integer', 'min:1', 'max:'.$max],
            'end_number' => ['required', 'integer', 'gte:start_number', 'max:'.$max],
            'price_per_ticket' => ['required', 'numeric', 'min:1', 'max:1000000'],
        ];
    }
}
