<?php

namespace App\Http\Controllers\Portal;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Portal\SaveBankAccountRequest;
use App\Http\Requests\Portal\StorePortalUserRequest;
use App\Http\Requests\Portal\UpdateEventDetailsSettingsRequest;
use App\Http\Requests\Portal\UpdateLegalSettingsRequest;
use App\Http\Requests\Portal\UpdatePortalUserRequest;
use App\Http\Requests\Portal\UpdatePricingSettingsRequest;
use App\Http\Requests\Portal\UploadPaymentQrRequest;
use App\Models\Activity;
use App\Models\Attendance;
use App\Models\PaymentBankAccount;
use App\Models\User;
use App\Services\EmailReminderService;
use App\Services\SiteSettingsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SettingsController extends Controller
{
    public function __construct(
        private readonly SiteSettingsService $settings,
        private readonly EmailReminderService $reminderService,
    ) {}

    /**
     * Display the CMS-style Admin Settings page backed by the database.
     */
    public function index(Request $request): View
    {
        $currentUserId = $request->user()?->id;

        $users = User::query()
            ->with('assignedActivity')
            ->orderBy('id')
            ->get()
            ->map(fn (User $user): array => $this->formatUser($user, $currentUserId))
            ->values()
            ->all();

        $activities = Activity::query()
            ->orderBy('id')
            ->get(['id', 'code', 'name', 'venue', 'status'])
            ->map(fn (Activity $activity): array => [
                'id' => $activity->id,
                'code' => $activity->code,
                'name' => $activity->name,
                'venue' => $activity->venue,
                'status' => $activity->status->value,
            ])
            ->values()
            ->all();

        $bankAccounts = PaymentBankAccount::query()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(fn (PaymentBankAccount $account): array => $account->toPortalArray())
            ->values()
            ->all();

        return view('portal.settings', [
            'settingsPayload' => [
                'currentUserId' => $currentUserId,
                'users' => $users,
                'activities' => $activities,
                'pricing' => $this->settings->pricing(),
                'legal' => $this->settings->legal(),
                'eventDetails' => $this->settings->eventDetails(),
                'bankAccounts' => $bankAccounts,
                'paymentQr' => [
                    'url' => $this->settings->paymentQrUrl(),
                    'hasCustom' => $this->settings->paymentQrPath() !== null,
                ],
                'endpoints' => [
                    'storeUser' => route('portal.settings.users.store'),
                    'updatePricing' => route('portal.settings.pricing.update'),
                    'updateLegal' => route('portal.settings.legal.update'),
                    'updateEventDetails' => route('portal.settings.event.update'),
                    'storeBankAccount' => route('portal.settings.bank-accounts.store'),
                    'uploadPaymentQr' => route('portal.settings.payment-qr.upload'),
                ],
            ],
        ]);
    }

    /**
     * Create a new Admin, Council, or Scanner portal user.
     */
    public function storeUser(StorePortalUserRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $role = UserRole::from($validated['role']);

        $scannerScope = $role === UserRole::Scanner
            ? ($validated['scanner_scope'] ?? Attendance::TYPE_ACTIVITY)
            : null;
        $assignedActivityId = $role === UserRole::Scanner && $scannerScope === Attendance::TYPE_ACTIVITY
            ? (int) $validated['assigned_activity_id']
            : null;

        $user = User::query()->create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => $validated['password'],
            'role' => $role,
            'status' => UserStatus::from($validated['status']),
            'council' => $role === UserRole::Council ? $validated['council'] : null,
            'scanner_scope' => $scannerScope,
            'assigned_activity_id' => $assignedActivityId,
        ]);

        $user->load('assignedActivity');

        return response()->json([
            'message' => "User {$user->name} created.",
            'user' => $this->formatUser($user, $request->user()?->id),
        ], Response::HTTP_CREATED);
    }

    /**
     * Update an existing portal user's details, role, status, or password.
     */
    public function updateUser(UpdatePortalUserRequest $request, User $user): JsonResponse
    {
        $validated = $request->validated();
        $role = UserRole::from($validated['role']);
        $status = UserStatus::from($validated['status']);

        if ($request->user()?->id === $user->id) {
            if ($role !== UserRole::Admin) {
                throw ValidationException::withMessages([
                    'role' => 'You cannot change your own Admin role.',
                ]);
            }

            if ($status !== UserStatus::Active) {
                throw ValidationException::withMessages([
                    'status' => 'You cannot deactivate your own active account.',
                ]);
            }
        }

        $scannerScope = $role === UserRole::Scanner
            ? ($validated['scanner_scope'] ?? Attendance::TYPE_ACTIVITY)
            : null;
        $assignedActivityId = $role === UserRole::Scanner && $scannerScope === Attendance::TYPE_ACTIVITY
            ? (int) $validated['assigned_activity_id']
            : null;

        $attributes = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => $role,
            'status' => $status,
            'council' => $role === UserRole::Council ? $validated['council'] : null,
            'scanner_scope' => $scannerScope,
            'assigned_activity_id' => $assignedActivityId,
        ];

        if (filled($validated['password'] ?? null)) {
            $attributes['password'] = $validated['password'];
        }

        $user->update($attributes);

        return response()->json([
            'message' => "User {$user->name} updated.",
            'user' => $this->formatUser($user->refresh()->load('assignedActivity'), $request->user()?->id),
        ]);
    }

    /**
     * Toggle a portal user's Active / Inactive status.
     */
    public function toggleUserStatus(Request $request, User $user): JsonResponse
    {
        if ($request->user()?->id === $user->id) {
            return response()->json([
                'message' => 'You cannot deactivate your own active account.',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $nextStatus = $user->isActive() ? UserStatus::Inactive : UserStatus::Active;
        $user->update(['status' => $nextStatus]);

        return response()->json([
            'message' => "{$user->name} is now ".ucfirst($nextStatus->value).'.',
            'user' => $this->formatUser($user->refresh()->load('assignedActivity'), $request->user()?->id),
        ]);
    }

    /**
     * Update registration fee and raffle ticket pricing.
     */
    public function updatePricing(UpdatePricingSettingsRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $this->settings->setMany([
            'registration_fee' => number_format((float) $validated['registration_fee'], 2, '.', ''),
            'registration_fee_note' => filled($validated['registration_fee_note'] ?? null)
                ? trim((string) $validated['registration_fee_note'])
                : 'Per participant',
            'raffle_ticket_price' => number_format((float) $validated['raffle_ticket_price'], 2, '.', ''),
        ]);

        return response()->json([
            'message' => 'Pricing settings updated and synced across the system.',
            'pricing' => $this->settings->pricing(),
        ]);
    }

    /**
     * Update Privacy Policy and Registration Terms & Conditions.
     */
    public function updateLegal(UpdateLegalSettingsRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $this->settings->setMany([
            'registration_terms' => trim((string) $validated['registration_terms']),
            'privacy_policy' => trim((string) $validated['privacy_policy']),
        ]);

        return response()->json([
            'message' => 'Registration Terms and Privacy Policy published.',
            'legal' => $this->settings->legal(),
        ]);
    }

    /**
     * Update Event Details reflected on the landing page and emails.
     */
    public function updateEventDetails(UpdateEventDetailsSettingsRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $previous = $this->settings->eventDetails();

        $this->settings->setMany([
            'event_name' => trim((string) $validated['event_name']),
            'event_tagline' => trim((string) ($validated['event_tagline'] ?? '')),
            'event_headline_before' => trim((string) $validated['event_headline_before']),
            'event_headline_highlight' => trim((string) $validated['event_headline_highlight']),
            'event_headline_after' => trim((string) ($validated['event_headline_after'] ?? '')),
            'event_intro' => trim((string) $validated['event_intro']),
            'event_date' => trim((string) $validated['event_date']),
            'event_time' => trim((string) $validated['event_time']),
            'event_venue' => trim((string) $validated['event_venue']),
            'event_starts_at' => filled($validated['event_starts_at'] ?? null) ? trim((string) $validated['event_starts_at']) : null,
            'contact_email' => trim((string) ($validated['contact_email'] ?? '')),
            'contact_phone' => trim((string) ($validated['contact_phone'] ?? '')),
            'contact_address' => trim((string) ($validated['contact_address'] ?? '')),
        ]);

        $updated = $this->settings->eventDetails();
        $reminderSummary = $this->reminderService->dispatchMainEventScheduleChange($previous, $updated);

        $message = 'Event details updated and synced to the landing page.';
        if ($reminderSummary['queued'] > 0) {
            $message .= " Automated event update queued for {$reminderSummary['queued']} participant(s).";
        }

        return response()->json([
            'message' => $message,
            'eventDetails' => $updated,
            'reminderSummary' => $reminderSummary,
        ]);
    }

    /**
     * Add a new bank account for payment instructions.
     */
    public function storeBankAccount(SaveBankAccountRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $nextOrder = ((int) PaymentBankAccount::query()->max('sort_order')) + 1;

        $account = PaymentBankAccount::query()->create([
            'bank_name' => $validated['bank_name'],
            'account_name' => $validated['account_name'],
            'account_number' => $validated['account_number'],
            'is_active' => array_key_exists('is_active', $validated) ? (bool) $validated['is_active'] : true,
            'sort_order' => $nextOrder,
        ]);

        $this->settings->clearCache();
        $this->settings->applyToConfig();

        return response()->json([
            'message' => "Bank account {$account->bank_name} added.",
            'bankAccount' => $account->toPortalArray(),
        ], Response::HTTP_CREATED);
    }

    /**
     * Update an existing bank account.
     */
    public function updateBankAccount(SaveBankAccountRequest $request, PaymentBankAccount $bankAccount): JsonResponse
    {
        $validated = $request->validated();

        $bankAccount->update([
            'bank_name' => $validated['bank_name'],
            'account_name' => $validated['account_name'],
            'account_number' => $validated['account_number'],
            'is_active' => array_key_exists('is_active', $validated) ? (bool) $validated['is_active'] : $bankAccount->is_active,
        ]);

        $this->settings->clearCache();
        $this->settings->applyToConfig();

        return response()->json([
            'message' => "Bank account {$bankAccount->bank_name} updated.",
            'bankAccount' => $bankAccount->refresh()->toPortalArray(),
        ]);
    }

    /**
     * Delete a bank account.
     */
    public function destroyBankAccount(PaymentBankAccount $bankAccount): JsonResponse
    {
        $label = $bankAccount->bank_name;
        $bankAccount->delete();

        $this->settings->clearCache();
        $this->settings->applyToConfig();

        return response()->json([
            'message' => "Bank account {$label} removed.",
        ]);
    }

    /**
     * Upload or replace the payment QR code image.
     */
    public function uploadPaymentQr(UploadPaymentQrRequest $request): JsonResponse
    {
        $file = $request->file('qr_image');
        $extension = strtolower($file->getClientOriginalExtension() ?: $file->extension() ?: 'png');
        $filename = 'payment-qr-'.now()->format('YmdHis').'-'.Str::lower(Str::random(6)).'.'.$extension;
        $storedPath = $file->storeAs('settings/payment-qr', $filename, 'local');

        $previousPath = $this->settings->paymentQrPath();
        if ($previousPath !== null && $previousPath !== $storedPath && Storage::disk('local')->exists($previousPath)) {
            Storage::disk('local')->delete($previousPath);
        }

        $this->settings->setMany([
            'payment_qr_path' => $storedPath,
            'payment_qr_updated_at' => (string) now()->timestamp,
        ]);

        return response()->json([
            'message' => 'Payment QR code image updated.',
            'paymentQr' => [
                'url' => $this->settings->paymentQrUrl(),
                'hasCustom' => true,
            ],
        ]);
    }

    /**
     * Serve the active payment QR code image publicly for registration and payment instructions.
     */
    public function paymentQrImage(): StreamedResponse|BinaryFileResponse
    {
        $path = $this->settings->paymentQrPath();

        if ($path !== null && Storage::disk('local')->exists($path)) {
            $mime = Storage::disk('local')->mimeType($path) ?: 'image/png';

            return Storage::disk('local')->response($path, basename($path), [
                'Content-Type' => $mime,
                'Cache-Control' => 'public, max-age=3600',
            ]);
        }

        return response()->file(public_path('images/payment-qr-placeholder.svg'), [
            'Content-Type' => 'image/svg+xml',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function formatUser(User $user, ?int $currentUserId): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role->value,
            'roleLabel' => $user->role->label(),
            'council' => $user->council ?? '',
            'scannerScope' => $user->isScanner()
                ? ($user->isMainVenueScanner() ? Attendance::TYPE_MAIN_VENUE : ($user->assigned_activity_id !== null ? Attendance::TYPE_ACTIVITY : ''))
                : '',
            'scannerAssignmentValue' => $user->isScanner()
                ? ($user->isMainVenueScanner() ? Attendance::TYPE_MAIN_VENUE : ($user->assigned_activity_id !== null ? (string) $user->assigned_activity_id : ''))
                : '',
            'assignedActivityId' => $user->assigned_activity_id,
            'assignedActivityName' => $user->scannerAssignmentLabel(),
            'status' => $user->status->value,
            'statusLabel' => ucfirst($user->status->value),
            'isSelf' => $currentUserId !== null && $user->id === $currentUserId,
            'createdAt' => $user->created_at?->format('Y-m-d') ?? '',
            'endpoints' => [
                'update' => route('portal.settings.users.update', $user),
                'status' => route('portal.settings.users.status', $user),
            ],
        ];
    }
}
