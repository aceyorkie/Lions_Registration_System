<?php

namespace App\Http\Requests\Portal;

use App\Models\Attendance;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ScanAttendanceRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    /**
     * Default attendance_type to activity for backward compatibility.
     */
    protected function prepareForValidation(): void
    {
        if (! $this->filled('attendance_type')) {
            $this->merge(['attendance_type' => Attendance::TYPE_ACTIVITY]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $isActivity = $this->input('attendance_type', Attendance::TYPE_ACTIVITY) === Attendance::TYPE_ACTIVITY;

        return [
            'attendance_type' => [
                'required',
                'string',
                Rule::in([Attendance::TYPE_MAIN_VENUE, Attendance::TYPE_ACTIVITY]),
            ],
            'activity_id' => $isActivity
                ? ['required', 'integer', 'exists:activities,id']
                : ['nullable', 'integer', 'exists:activities,id'],
            'qr_token' => ['required', 'string', 'max:64'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'attendance_type.in' => 'Invalid attendance mode selected.',
            'activity_id.required' => 'Please select an activity and venue before scanning.',
            'activity_id.exists' => 'The selected activity does not exist.',
            'qr_token.required' => 'A valid participant QR code is required.',
        ];
    }
}
