<?php

namespace App\Http\Requests\Portal;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateEventDetailsSettingsRequest extends FormRequest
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
            'event_name' => ['required', 'string', 'min:2', 'max:160'],
            'event_tagline' => ['nullable', 'string', 'max:255'],
            'event_headline_before' => ['required', 'string', 'max:255'],
            'event_headline_highlight' => ['required', 'string', 'max:255'],
            'event_headline_after' => ['nullable', 'string', 'max:255'],
            'event_intro' => ['required', 'string', 'max:1500'],
            'event_date' => ['required', 'string', 'max:160'],
            'event_time' => ['required', 'string', 'max:160'],
            'event_venue' => ['required', 'string', 'max:255'],
            'event_starts_at' => ['nullable', 'date'],
            'contact_email' => ['nullable', 'email:rfc', 'max:255'],
            'contact_phone' => ['nullable', 'string', 'max:80'],
            'contact_address' => ['nullable', 'string', 'max:255'],
        ];
    }
}
