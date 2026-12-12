<?php

namespace App\Http\Requests\Portal;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateParticipantRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    /**
     * Allow either `activity`/`club` or `activity_id`/`club_id` keys.
     */
    protected function prepareForValidation(): void
    {
        if (! $this->has('activity') && $this->has('activity_id')) {
            $this->merge(['activity' => $this->input('activity_id')]);
        }
        if (! $this->has('club') && $this->has('club_id')) {
            $this->merge(['club' => $this->input('club_id')]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'full_name' => ['required', 'string', 'min:2', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'address' => ['required', 'string', 'min:5', 'max:1000'],
            'activity' => ['required', 'integer', Rule::exists('activities', 'id')],
            'club' => ['required', 'integer', Rule::exists('clubs', 'id')],
        ];
    }
}
