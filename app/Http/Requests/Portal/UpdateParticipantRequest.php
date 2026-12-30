<?php

namespace App\Http\Requests\Portal;

use App\Enums\ShirtCategory;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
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

        if ($this->has('shirt_category')) {
            $category = trim((string) $this->input('shirt_category'));
            $this->merge([
                'shirt_category' => $category !== '' ? Str::lower($category) : null,
            ]);
        }

        if ($this->has('shirt_size')) {
            $size = trim((string) $this->input('shirt_size'));
            $this->merge([
                'shirt_size' => $size !== '' ? Str::upper($size) : null,
            ]);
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
            'shirt_category' => ['nullable', 'string', Rule::enum(ShirtCategory::class), 'required_with:shirt_size'],
            'shirt_size' => [
                'nullable',
                'string',
                'required_with:shirt_category',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if ($value === null || $value === '') {
                        return;
                    }
                    $allowed = ShirtCategory::sizesFor($this->input('shirt_category'));
                    if ($allowed === [] || ! in_array(Str::upper(trim((string) $value)), $allowed, true)) {
                        $fail('Please select a valid shirt size for the chosen fit category.');
                    }
                },
            ],
        ];
    }
}
