<?php

namespace App\Http\Requests\Portal;

use App\Enums\ActivityStatus;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateActivityRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:255'],
            'venue' => ['required', 'string', 'min:2', 'max:255'],
            'schedule' => ['nullable', 'string', 'max:255'],
            'starts_at' => ['nullable', 'date'],
            'description' => ['required', 'string', 'min:5', 'max:2000'],
            'availability' => ['required', 'string', Rule::in(['Open', 'Limited Slots', 'Closed'])],
            'status' => ['required', 'string', Rule::enum(ActivityStatus::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Please enter an activity name.',
            'venue.required' => 'Please enter an assigned venue.',
            'description.required' => 'Please enter a brief activity description.',
        ];
    }
}
