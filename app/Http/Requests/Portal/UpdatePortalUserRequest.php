<?php

namespace App\Http\Requests\Portal;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\Attendance;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UpdatePortalUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    protected function prepareForValidation(): void
    {
        $role = trim((string) $this->input('role', ''));
        $rawAssignment = $this->input('assigned_activity_id');
        $rawScope = trim((string) $this->input('scanner_scope', ''));

        $scannerScope = null;
        $assignedActivityId = null;

        if ($role === UserRole::Scanner->value) {
            if ($rawAssignment === Attendance::TYPE_MAIN_VENUE || $rawScope === Attendance::TYPE_MAIN_VENUE) {
                $scannerScope = Attendance::TYPE_MAIN_VENUE;
                $assignedActivityId = null;
            } elseif (filled($rawAssignment)) {
                $scannerScope = Attendance::TYPE_ACTIVITY;
                $assignedActivityId = $rawAssignment;
            }
        }

        $this->merge([
            'name' => trim((string) $this->input('name', '')),
            'email' => Str::lower(trim((string) $this->input('email', ''))),
            'council' => filled($this->input('council')) ? trim((string) $this->input('council')) : null,
            'scanner_scope' => $scannerScope,
            'assigned_activity_id' => $assignedActivityId,
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var User|null $targetUser */
        $targetUser = $this->route('user');

        return [
            'name' => ['required', 'string', 'min:2', 'max:255'],
            'email' => [
                'required',
                'string',
                'email:rfc',
                'max:255',
                Rule::unique('users', 'email')->ignore($targetUser?->id),
            ],
            'password' => ['nullable', 'string', 'min:8', 'max:255'],
            'role' => ['required', 'string', Rule::enum(UserRole::class)],
            'status' => ['required', 'string', Rule::enum(UserStatus::class)],
            'council' => ['nullable', 'string', 'max:120'],
            'scanner_scope' => [
                'nullable',
                'string',
                Rule::in([Attendance::TYPE_MAIN_VENUE, Attendance::TYPE_ACTIVITY]),
            ],
            'assigned_activity_id' => [
                Rule::requiredIf(
                    fn (): bool => $this->input('role') === UserRole::Scanner->value
                        && $this->input('scanner_scope') !== Attendance::TYPE_MAIN_VENUE
                ),
                'nullable',
                'integer',
                Rule::exists('activities', 'id'),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'email.unique' => 'Another user is already using this email address.',
            'council.required' => 'Please specify the assigned council for Council accounts.',
            'assigned_activity_id.required' => 'Please assign Main Venue General Check-in or an activity for Scanner accounts.',
            'assigned_activity_id.exists' => 'The selected activity does not exist.',
        ];
    }
}
