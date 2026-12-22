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
        if (! $this->has('activities')) {
            $singleActivity = $this->input('activity', $this->input('activity_id'));
            if ($singleActivity !== null && $singleActivity !== '') {
                $this->merge(['activities' => is_array($singleActivity) ? $singleActivity : [$singleActivity]]);
            } elseif ($this->has('activity') || $this->has('activity_id')) {
                $this->merge(['activities' => []]);
            }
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
            'mobile_number' => ['nullable', 'string', 'min:7', 'max:25', 'regex:/^[0-9+\-\s()]+$/'],
            'address' => ['nullable', 'string', 'max:1000'],
            'region' => ['nullable', 'string', 'max:120'],
            'province' => ['nullable', 'string', 'max:120'],
            'city' => ['nullable', 'string', 'max:120'],
            'barangay' => ['nullable', 'string', 'max:120'],
            'activities' => ['nullable', 'array'],
            'activities.*' => ['integer', 'distinct', Rule::exists('activities', 'id')],
            'club' => ['required', 'integer', Rule::exists('clubs', 'id')],
        ];
    }
}
