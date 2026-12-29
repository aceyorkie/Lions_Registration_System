<?php

namespace App\Http\Controllers\Portal;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Portal\StoreTicketAllocationRequest;
use App\Mail\TicketAllocationPaymentLink;
use App\Models\TicketAllocation;
use App\Models\TicketHistory;
use App\Models\User;
use App\Services\PortalNotificationService;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class TicketController extends Controller
{
    private const int TOTAL_POOL = 30000;

    private const int DEFAULT_PRICE = 100;

    public function __construct(
        private readonly PortalNotificationService $notifications,
    ) {}

    /**
     * Display the Ticket Management module backed by the database.
     */
    public function index(Request $request): View|JsonResponse
    {
        $payload = $this->buildTicketsPayload($request->user());

        if ($request->expectsJson()) {
            return response()->json([
                'tickets' => $payload,
            ]);
        }

        return view('portal.tickets', [
            'ticketsPayload' => $payload,
        ]);
    }

    /**
     * Allocate the next sequential ticket number range to a Council Member (Admin only).
     */
    public function storeAllocation(StoreTicketAllocationRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $councilMember = filled($validated['council_user_id'] ?? null)
            ? User::query()
                ->where('role', UserRole::Council->value)
                ->find((int) $validated['council_user_id'])
            : null;

        if (! $councilMember && filled($validated['council'] ?? null)) {
            $lookup = trim((string) $validated['council']);
            $councilMember = User::query()
                ->where('role', UserRole::Council->value)
                ->where(function ($query) use ($lookup): void {
                    $query->where('name', $lookup)->orWhere('council', $lookup);
                })
                ->first();
        }

        $council = filled($validated['council_user_id'] ?? null)
            ? ($councilMember?->name ?? '')
            : trim((string) ($validated['council'] ?? $councilMember?->name ?? ''));
        $maxPool = (int) config('event.tickets.max_number', self::TOTAL_POOL);
        $requestedQuantity = isset($validated['quantity']) ? (int) $validated['quantity'] : null;
        $requestedStart = isset($validated['start_number']) ? (int) $validated['start_number'] : null;
        $requestedEnd = isset($validated['end_number']) ? (int) $validated['end_number'] : null;
        $defaultPrice = (float) config('event.tickets.default_price', self::DEFAULT_PRICE);
        $price = isset($validated['price_per_ticket']) ? (float) $validated['price_per_ticket'] : $defaultPrice;
        $paymentDeadline = filled($validated['payment_deadline'] ?? null) ? trim((string) $validated['payment_deadline']) : null;
        $notes = filled($validated['notes'] ?? null) ? trim((string) $validated['notes']) : null;
        $user = $request->user();
        $actorLabel = $this->actorLabel($user);

        $councilEmail = $councilMember?->email
            ?? (filled($validated['council_email'] ?? null)
                ? Str::lower(trim((string) $validated['council_email']))
                : null);

        try {
            $allocation = Cache::lock('ticket_allocations:sequential', 10)->block(5, function () use (
                $councilMember,
                $council,
                $councilEmail,
                $maxPool,
                $requestedQuantity,
                $requestedStart,
                $requestedEnd,
                $price,
                $paymentDeadline,
                $notes,
                $user,
                $actorLabel,
            ): TicketAllocation {
                return DB::transaction(function () use (
                    $councilMember,
                    $council,
                    $councilEmail,
                    $maxPool,
                    $requestedQuantity,
                    $requestedStart,
                    $requestedEnd,
                    $price,
                    $paymentDeadline,
                    $notes,
                    $user,
                    $actorLabel,
                ): TicketAllocation {
                    $latestAllocation = TicketAllocation::query()
                        ->orderByDesc('end_number')
                        ->lockForUpdate()
                        ->first();

                    $start = ($latestAllocation?->end_number ?? 0) + 1;

                    if ($start > $maxPool) {
                        throw ValidationException::withMessages([
                            'quantity' => sprintf(
                                'All tickets in the %s pool have already been allocated.',
                                TicketAllocation::formatRange(1, $maxPool),
                            ),
                        ]);
                    }

                    if ($requestedStart !== null && $requestedStart !== $start) {
                        throw ValidationException::withMessages([
                            'start_number' => sprintf(
                                'Ticket numbers must be allocated sequentially. The next available starting ticket number is %s.',
                                TicketAllocation::formatNumber($start),
                            ),
                        ]);
                    }

                    if ($requestedQuantity !== null) {
                        $quantity = $requestedQuantity;
                        $end = $start + $quantity - 1;

                        if ($requestedEnd !== null && $requestedEnd !== $end) {
                            throw ValidationException::withMessages([
                                'end_number' => sprintf(
                                    'Ending ticket number must be %s for %s sequential tickets starting at %s.',
                                    TicketAllocation::formatNumber($end),
                                    number_format($quantity),
                                    TicketAllocation::formatNumber($start),
                                ),
                            ]);
                        }
                    } else {
                        $end = (int) $requestedEnd;

                        if ($end < $start) {
                            throw ValidationException::withMessages([
                                'end_number' => sprintf(
                                    'Ending ticket number must be at least %s.',
                                    TicketAllocation::formatNumber($start),
                                ),
                            ]);
                        }

                        $quantity = $end - $start + 1;
                    }

                    if ($end > $maxPool) {
                        $remaining = max(0, $maxPool - $start + 1);
                        throw ValidationException::withMessages([
                            'quantity' => sprintf(
                                'Only %s tickets remain available starting from %s (max %s).',
                                number_format($remaining),
                                TicketAllocation::formatNumber($start),
                                TicketAllocation::formatNumber($maxPool),
                            ),
                        ]);
                    }

                    $overlappingAllocation = TicketAllocation::query()
                        ->where('start_number', '<=', $end)
                        ->where('end_number', '>=', $start)
                        ->lockForUpdate()
                        ->first();

                    if ($overlappingAllocation) {
                        $range = TicketAllocation::formatRange($overlappingAllocation->start_number, $overlappingAllocation->end_number);
                        throw ValidationException::withMessages([
                            'start_number' => "Range overlaps with {$overlappingAllocation->council} ({$range}).",
                        ]);
                    }

                    $totalAmount = $quantity * $price;

                    $allocation = TicketAllocation::query()->create([
                        'allocation_code' => TicketAllocation::generateCode(),
                        'payment_token' => TicketAllocation::generatePaymentToken(),
                        'council_user_id' => $councilMember?->id,
                        'council' => $council,
                        'council_email' => $councilEmail,
                        'start_number' => $start,
                        'end_number' => $end,
                        'quantity' => $quantity,
                        'price_per_ticket' => $price,
                        'total_amount' => $totalAmount,
                        'payment_deadline' => $paymentDeadline,
                        'payment_status' => 'Unpaid',
                        'can_approve_payments' => false,
                        'allocated_by' => $user->id,
                        'allocated_by_name' => $actorLabel,
                        'notes' => $notes ?: "Allocated to {$council}",
                    ]);

                    TicketHistory::query()->create([
                        'ticket_allocation_id' => $allocation->id,
                        'action' => 'Council Member Range Allocated',
                        'target' => "{$council} (".TicketAllocation::formatRange($start, $end).')',
                        'quantity' => $quantity,
                        'performed_by' => $user->id,
                        'performed_by_name' => $actorLabel,
                        'scope' => 'admin',
                        'notes' => $allocation->notes.' · Amount due: ₱'.number_format($totalAmount, 0).($paymentDeadline ? " · Deadline: {$paymentDeadline}" : ''),
                    ]);

                    return $allocation;
                }, attempts: 3);
            });
        } catch (LockTimeoutException) {
            throw ValidationException::withMessages([
                'quantity' => 'Another ticket allocation is currently being processed. Please try again.',
            ]);
        }

        $allocation->load('councilMember');
        $rangeLabel = TicketAllocation::formatRange($allocation->start_number, $allocation->end_number);

        $emailSent = $this->sendAllocationPaymentEmail($allocation);

        $this->notifications->notifyAdminsAndUser(
            userId: $allocation->council_user_id,
            type: 'ticket_allocated',
            title: "{$allocation->council} allocated ".number_format($allocation->quantity).' tickets',
            meta: "Tickets · Range {$rangeLabel} · Payment required",
            url: route('portal.tickets'),
            fallbackCouncil: $allocation->council,
        );

        return response()->json([
            'message' => 'Allocated '.number_format($allocation->quantity)." tickets ({$rangeLabel}) to {$council}."
                .($emailSent ? " Payment notification sent to {$councilEmail}." : ''),
            'email_delivered' => $emailSent,
            'allocation' => $allocation->toPortalArray(),
            'tickets' => $this->buildTicketsPayload($user),
        ], Response::HTTP_CREATED);
    }

    /**
     * Approve a Council Member's submitted ticket allocation payment (Admin only).
     */
    public function approveAllocationPayment(Request $request, TicketAllocation $allocation): JsonResponse
    {
        $user = $request->user();
        if (! $user->isAdmin()) {
            abort(Response::HTTP_FORBIDDEN, 'Only Administrators can approve ticket allocation payments.');
        }

        if ($allocation->isPaid()) {
            return response()->json([
                'message' => 'This ticket allocation payment is already approved.',
                'allocation' => $allocation->toPortalArray(),
                'tickets' => $this->buildTicketsPayload($user),
            ]);
        }

        $actorLabel = $this->actorLabel($user);

        DB::transaction(function () use ($allocation, $user, $actorLabel): void {
            $allocation->update([
                'payment_status' => 'Paid',
                'payment_reviewed_by' => $user->id,
                'payment_reviewed_by_name' => $actorLabel,
                'payment_reviewed_at' => now(),
                'rejection_reason' => null,
            ]);

            TicketHistory::query()->create([
                'ticket_allocation_id' => $allocation->id,
                'action' => 'Council Payment Approved',
                'target' => "{$allocation->council} ({$allocation->formattedRange()})",
                'quantity' => $allocation->quantity,
                'performed_by' => $user->id,
                'performed_by_name' => $actorLabel,
                'scope' => $allocation->council,
                'notes' => 'Ticket allocation payment verified by Admin',
            ]);
        });

        $this->notifications->notifyAdminsAndUser(
            userId: $allocation->council_user_id,
            type: 'council_ticket_payment_approved',
            title: "Ticket payment approved for {$allocation->council}",
            meta: "Tickets · {$allocation->allocation_code} ({$allocation->formattedRange()}) · Paid",
            url: route('portal.tickets'),
            fallbackCouncil: $allocation->council,
        );

        return response()->json([
            'message' => "Approved payment for {$allocation->council} ({$allocation->formattedRange()}).",
            'allocation' => $allocation->refresh()->load('councilMember')->toPortalArray(),
            'tickets' => $this->buildTicketsPayload($user),
        ]);
    }

    /**
     * Reject a Council Member's submitted ticket allocation payment (Admin only).
     */
    public function rejectAllocationPayment(Request $request, TicketAllocation $allocation): JsonResponse
    {
        $user = $request->user();
        if (! $user->isAdmin()) {
            abort(Response::HTTP_FORBIDDEN, 'Only Administrators can reject ticket allocation payments.');
        }

        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:3', 'max:1000'],
        ]);

        if ($allocation->isPaid()) {
            return response()->json([
                'message' => 'Paid ticket allocations cannot be rejected.',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $actorLabel = $this->actorLabel($user);

        DB::transaction(function () use ($allocation, $validated, $user, $actorLabel): void {
            $allocation->update([
                'payment_status' => 'Rejected',
                'payment_reviewed_by' => $user->id,
                'payment_reviewed_by_name' => $actorLabel,
                'payment_reviewed_at' => now(),
                'rejection_reason' => trim($validated['reason']),
            ]);

            TicketHistory::query()->create([
                'ticket_allocation_id' => $allocation->id,
                'action' => 'Council Payment Rejected',
                'target' => "{$allocation->council} ({$allocation->formattedRange()})",
                'quantity' => $allocation->quantity,
                'performed_by' => $user->id,
                'performed_by_name' => $actorLabel,
                'scope' => $allocation->council,
                'notes' => 'Reason: '.trim($validated['reason']),
            ]);
        });

        $this->notifications->notifyAdminsAndUser(
            userId: $allocation->council_user_id,
            type: 'council_ticket_payment_rejected',
            title: "Ticket payment rejected for {$allocation->council}",
            meta: "Tickets · {$allocation->allocation_code} · Please re-upload proof",
            url: route('portal.tickets'),
            fallbackCouncil: $allocation->council,
        );

        return response()->json([
            'message' => "Payment rejected for {$allocation->council}. Council Member may re-upload proof of payment.",
            'allocation' => $allocation->refresh()->load('councilMember')->toPortalArray(),
            'tickets' => $this->buildTicketsPayload($user),
        ]);
    }

    /**
     * Stream a Council Member's uploaded allocation payment proof to Admin or the owning Council Member.
     */
    public function allocationProof(Request $request, TicketAllocation $allocation): StreamedResponse
    {
        $user = $request->user();
        if (! $user->isAdmin() && ! $this->userOwnsAllocation($user, $allocation)) {
            abort(Response::HTTP_FORBIDDEN, 'You do not have permission to view this payment proof.');
        }

        $disk = Storage::disk('local');
        if (blank($allocation->payment_proof_path) || ! $disk->exists($allocation->payment_proof_path)) {
            abort(Response::HTTP_NOT_FOUND, 'Payment proof file not found.');
        }

        return $disk->response(
            $allocation->payment_proof_path,
            $allocation->payment_proof_original_name ?: 'council-receipt',
            ['Content-Type' => $allocation->payment_proof_mime ?: 'application/octet-stream'],
        );
    }

    /**
     * Build the role-scoped ticket payload for the Admin and Council Member dashboards.
     *
     * @return array<string, mixed>
     */
    private function buildTicketsPayload(User $user): array
    {
        $isAdmin = $user->isAdmin();
        $councilName = $this->userCouncilName($user);

        $allocationModels = TicketAllocation::query()
            ->with('councilMember')
            ->when(! $isAdmin, function ($q) use ($user, $councilName): void {
                $q->where(function ($scope) use ($user, $councilName): void {
                    $scope->where('council_user_id', $user->id)
                        ->orWhere(function ($legacy) use ($user, $councilName): void {
                            $legacy->whereNull('council_user_id')
                                ->where(function ($match) use ($user, $councilName): void {
                                    $match->where('council_email', $user->email)
                                        ->orWhere('council', $user->name);
                                    if (filled($user->council)) {
                                        $match->orWhere('council', $councilName);
                                    }
                                });
                        });
                });
            })
            ->orderBy('start_number')
            ->get();

        $ownedAllocationIds = $allocationModels->pluck('id')->all();
        $allocations = $allocationModels
            ->map(fn (TicketAllocation $a): array => $a->toPortalArray())
            ->values()
            ->all();

        $history = TicketHistory::query()
            ->when(! $isAdmin, function ($q) use ($ownedAllocationIds, $councilName): void {
                $q->where(function ($scope) use ($ownedAllocationIds, $councilName): void {
                    if ($ownedAllocationIds !== []) {
                        $scope->whereIn('ticket_allocation_id', $ownedAllocationIds);
                    }
                    $scope->orWhere('scope', $councilName);
                });
            })
            ->latest('id')
            ->limit(200)
            ->get()
            ->map(fn (TicketHistory $h): array => $h->toPortalArray())
            ->values()
            ->all();

        $councilMembers = $isAdmin
            ? User::query()
                ->where('role', UserRole::Council->value)
                ->where('status', UserStatus::Active->value)
                ->orderBy('name')
                ->get(['id', 'name', 'email'])
                ->map(fn (User $member): array => [
                    'id' => $member->id,
                    'name' => $member->name,
                    'email' => $member->email,
                ])
                ->values()
                ->all()
            : [];

        $maxPool = (int) config('event.tickets.max_number', self::TOTAL_POOL);
        $nextAvailableNumber = TicketAllocation::nextAvailableNumber();
        $remainingTickets = max(0, $maxPool - $nextAvailableNumber + 1);

        return [
            'totalPool' => $maxPool,
            'minNumber' => 1,
            'maxNumber' => $maxPool,
            'nextAvailableNumber' => $nextAvailableNumber,
            'remainingTickets' => $remainingTickets,
            'defaultPricePerTicket' => (float) config('event.tickets.default_price', self::DEFAULT_PRICE),
            'councilMembers' => $councilMembers,
            'councilRanges' => $allocations,
            'history' => $history,
            'endpoints' => [
                'index' => route('portal.tickets'),
                'storeAllocation' => route('portal.tickets.allocations.store'),
            ],
        ];
    }

    private function userOwnsAllocation(User $user, TicketAllocation $allocation): bool
    {
        if ($allocation->council_user_id !== null) {
            return $allocation->council_user_id === $user->id;
        }

        return $allocation->council_email === $user->email
            || $allocation->council === $user->name
            || (filled($user->council) && $allocation->council === $user->council);
    }

    private function userCouncilName(User $user): string
    {
        return $user->council ?: $user->name;
    }

    private function actorLabel(User $user): string
    {
        return sprintf('%s (%s)', $user->name, $user->isAdmin() ? 'Admin' : 'Council');
    }

    private function sendAllocationPaymentEmail(TicketAllocation $allocation): bool
    {
        if (blank($allocation->council_email)) {
            return false;
        }

        try {
            Mail::to($allocation->council_email)->send(new TicketAllocationPaymentLink($allocation));

            return true;
        } catch (Throwable $exception) {
            Log::error('Failed to send council member ticket allocation payment email.', [
                'allocation_id' => $allocation->id,
                'council' => $allocation->council,
                'email' => $allocation->council_email,
                'error' => $exception->getMessage(),
            ]);

            return false;
        }
    }
}
