<?php

namespace App\Http\Requests;

use App\Enums\ActivityStatus;
use App\Enums\ClubStatus;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreParticipantRegistrationRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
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
        $maxUploadKb = max(1, (int) config('event.payment.max_upload_mb', 5)) * 1024;

        return [
            'full_name' => ['required', 'string', 'min:2', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'address' => ['required', 'string', 'min:5', 'max:1000'],
            'activity' => [
                'required',
                'integer',
                Rule::exists('activities', 'id')->where('status', ActivityStatus::Active->value),
            ],
            'club' => [
                'required',
                'integer',
                Rule::exists('clubs', 'id')->where('status', ClubStatus::Active->value),
            ],
            'payment_proof' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:'.$maxUploadKb],
            'terms' => ['accepted'],
        ];
    }

    /**
     * Get custom validation error messages.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        $maxUploadMb = (int) config('event.payment.max_upload_mb', 5);

        return [
            'full_name.required' => 'Please enter your full name.',
            'full_name.min' => 'Your name must be at least 2 characters.',
            'email.required' => 'Please enter your email address.',
            'email.email' => 'Please enter a valid email address.',
            'address.required' => 'Please enter your complete address.',
            'address.min' => 'Please provide a more complete address.',
            'activity.required' => 'Please select an activity.',
            'activity.integer' => 'The selected activity is invalid.',
            'activity.exists' => 'The selected activity is unavailable or no longer active.',
            'club.required' => 'Please select your club.',
            'club.integer' => 'The selected club is invalid.',
            'club.exists' => 'The selected club is unavailable or no longer active.',
            'payment_proof.required' => 'Please upload your proof of payment (JPG, JPEG, PNG, or PDF).',
            'payment_proof.mimes' => 'Unsupported file format. Please upload a JPG, JPEG, PNG, or PDF file.',
            'payment_proof.max' => "File exceeds the {$maxUploadMb} MB maximum upload size.",
            'terms.accepted' => 'You must agree to the Registration Terms and Privacy Policy.',
        ];
    }
}
