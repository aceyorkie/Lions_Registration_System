<?php

namespace App\Http\Requests\Portal;

use App\Models\Attendance;
use Illuminate\Auth\Access\Response;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ScanAttendanceRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): Response
    {
        $user = $this->user();

        if (! $user || ! $user->canScanAttendance()) {
            return Response::deny('You are not authorized to scan participant attendance.');
        }

        if ($user->isScanner()) {
            if (! $user->hasScannerAssignment()) {
                return Response::deny('Your Scanner account does not have an assigned check-in or activity. Please contact an administrator.');
            }

            if ($user->isMainVenueScanner()) {
                if ($this->filled('attendance_type') && $this->input('attendance_type') !== Attendance::TYPE_MAIN_VENUE) {
                    return Response::deny('You are only authorized to scan attendance for Main Venue General Check-in.');
                }

                if ($this->filled('activity_id')) {
                    return Response::deny('You are only authorized to scan attendance for Main Venue General Check-in.');
                }

                return Response::allow();
            }

            if ($this->filled('attendance_type') && $this->input('attendance_type') !== Attendance::TYPE_ACTIVITY) {
                return Response::deny('Scanner accounts are restricted to scanning their assigned activity only.');
            }

            if ($this->filled('activity_id') && (int) $this->input('activity_id') !== (int) $user->assigned_activity_id) {
                return Response::deny('You are only authorized to scan attendance for your assigned activity.');
            }
        }

        return Response::allow();
    }

    /**
     * Default missing attendance_type / activity_id for Scanner accounts without overwriting tampered values.
     */
    protected function prepareForValidation(): void
    {
        $user = $this->user();

        if ($user?->isMainVenueScanner()) {
            if (! $this->filled('attendance_type')) {
                $this->merge(['attendance_type' => Attendance::TYPE_MAIN_VENUE]);
            }

            return;
        }

        if (! $this->filled('attendance_type')) {
            $this->merge(['attendance_type' => Attendance::TYPE_ACTIVITY]);
        }

        if ($user?->isActivityScanner() && ! $this->filled('activity_id')) {
            $this->merge(['activity_id' => $user->assigned_activity_id]);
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
