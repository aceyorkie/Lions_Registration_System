<?php

namespace App\Http\Requests;

use App\Enums\ActivityStatus;
use App\Enums\ClubStatus;
use App\Enums\ShirtCategory;
use App\Support\PhilippineLocations;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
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
        if (! $this->has('activities')) {
            $singleActivity = $this->input('activity', $this->input('activity_id'));
            if ($singleActivity !== null && $singleActivity !== '') {
                $this->merge(['activities' => is_array($singleActivity) ? $singleActivity : [$singleActivity]]);
            }
        } elseif (is_array($this->input('activities'))) {
            $this->merge([
                'activities' => array_values(array_filter(
                    $this->input('activities'),
                    static fn (mixed $v): bool => $v !== null && $v !== '',
                )),
            ]);
        }

        if (! $this->has('club') && $this->has('club_id')) {
            $this->merge(['club' => $this->input('club_id')]);
        }

        if ($this->has('shirt_category')) {
            $this->merge([
                'shirt_category' => Str::lower(trim((string) $this->input('shirt_category'))),
            ]);
        }

        if ($this->has('shirt_size')) {
            $this->merge([
                'shirt_size' => Str::upper(trim((string) $this->input('shirt_size'))),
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
        $maxUploadKb = max(1, (int) config('event.payment.max_upload_mb', 5)) * 1024;
        $region = trim((string) $this->input('region', ''));
        $province = trim((string) $this->input('province', ''));

        return [
            'full_name' => ['required', 'string', 'min:2', 'max:255'],
            'mobile_number' => ['required', 'string', 'min:7', 'max:25', 'regex:/^[0-9+\-\s()]+$/'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'region' => [
                'required',
                'string',
                'max:120',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (! PhilippineLocations::isValidRegion(trim((string) $value))) {
                        $fail('Please select a valid region.');
                    }
                },
            ],
            'province' => [
                'required',
                'string',
                'max:120',
                function (string $attribute, mixed $value, Closure $fail) use ($region): void {
                    if ($region !== '' && ! PhilippineLocations::isValidProvince($region, trim((string) $value))) {
                        $fail('The selected province does not belong to the chosen region.');
                    }
                },
            ],
            'city' => [
                'required',
                'string',
                'max:120',
                function (string $attribute, mixed $value, Closure $fail) use ($region, $province): void {
                    if ($region !== '' && $province !== '' && ! PhilippineLocations::isValidCity($region, $province, trim((string) $value))) {
                        $fail('The selected city or municipality does not belong to the chosen province.');
                    }
                },
            ],
            'barangay' => ['nullable', 'string', 'max:120'],
            'activities' => ['nullable', 'array'],
            'activities.*' => [
                'integer',
                'distinct',
                Rule::exists('activities', 'id')->where('status', ActivityStatus::Active->value),
            ],
            'club' => [
                'required',
                'integer',
                Rule::exists('clubs', 'id')->where('status', ClubStatus::Active->value),
            ],
            'shirt_category' => ['required', 'string', Rule::enum(ShirtCategory::class)],
            'shirt_size' => [
                'required',
                'string',
                function (string $attribute, mixed $value, Closure $fail): void {
                    $allowed = ShirtCategory::sizesFor($this->input('shirt_category'));
                    if ($allowed === []) {
                        $allowed = ShirtCategory::allSizes();
                    }
                    if (! in_array(Str::upper(trim((string) $value)), $allowed, true)) {
                        $fail('Please select a valid shirt size for the chosen fit category.');
                    }
                },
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
            'mobile_number.required' => 'Please enter your mobile number.',
            'mobile_number.min' => 'Please enter a valid mobile number.',
            'mobile_number.regex' => 'Mobile number may only contain digits, spaces, +, -, and parentheses.',
            'email.required' => 'Please enter your email address.',
            'email.email' => 'Please enter a valid email address.',
            'region.required' => 'Please select your region.',
            'province.required' => 'Please select your province.',
            'city.required' => 'Please select your city or municipality.',
            'activities.array' => 'Invalid activities selection.',
            'activities.*.integer' => 'One or more selected activities are invalid.',
            'activities.*.exists' => 'One or more selected activities are unavailable or no longer active.',
            'club.required' => 'Please select your club.',
            'club.integer' => 'The selected club is invalid.',
            'club.exists' => 'The selected club is unavailable or no longer active.',
            'shirt_category.required' => 'Please select Male or Female shirt fit.',
            'shirt_category.enum' => 'Please select a valid shirt fit category (Male or Female).',
            'shirt_size.required' => 'Please select your shirt size.',
            'payment_proof.required' => 'Please upload your proof of payment (JPG, JPEG, PNG, or PDF).',
            'payment_proof.mimes' => 'Unsupported file format. Please upload a JPG, JPEG, PNG, or PDF file.',
            'payment_proof.max' => "File exceeds the {$maxUploadMb} MB maximum upload size.",
            'terms.accepted' => 'You must agree to the Registration Terms and Privacy Policy.',
        ];
    }
}
