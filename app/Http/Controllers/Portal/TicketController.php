<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Http\Requests\Portal\StoreTicketAllocationRequest;
use App\Http\Requests\Portal\StoreTicketAssignmentRequest;
use App\Http\Requests\Portal\StoreTicketPhysicalDistributionRequest;
use App\Mail\TicketAssignmentPaymentLink;
use App\Mail\TicketPaymentConfirmed;
use App\Models\TicketAllocation;
use App\Models\TicketAssignment;
use App\Models\TicketHistory;
use App\Models\TicketPhysicalDistribution;
use App\Models\User;
use App\Services\PortalNotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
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
    public function index(Request $request): View
    {
        return view('portal.tickets', [
            'ticketsPayload' => $this->buildTicketsPayload($request->user()),
        ]);
    }

    /**
     * Allocate a non-overlapping ticket number range to a Council (Admin only).
     */
    public function storeAllocation(StoreTicketAllocationRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $council = trim($validated['council']);
        $start = (int) $validated['start_number'];
        $end = (int) $validated['end_number'];
        $canApprove = $request->boolean('can_approve_payments', true);
        $notes = filled($validated['notes'] ?? null) ? trim((string) $validated['notes']) : null;
        $user = $request->user();
        $actorLabel = $this->actorLabel($user);

        $allocation = DB::transaction(function () use ($council, $start, $end, $canApprove, $notes, $user, $actorLabel): TicketAllocation {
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

            $overlappingAssignment = TicketAssignment::query()
                ->active()
                ->where('start_number', '<=', $end)
                ->where('end_number', '>=', $start)
                ->lockForUpdate()
                ->first();

            if ($overlappingAssignment) {
                throw ValidationException::withMessages([
                    'start_number' => "Range overlaps with existing assignment {$overlappingAssignment->reference} ({$overlappingAssignment->formattedRange()}).",
                ]);
            }

            $allocation = TicketAllocation::query()->create([
                'allocation_code' => TicketAllocation::generateCode(),
                'council' => $council,
                'start_number' => $start,
                'end_number' => $end,
                'can_approve_payments' => $canApprove,
                'allocated_by' => $user->id,
                'allocated_by_name' => $actorLabel,
                'notes' => $notes ?: "Allocated to {$council}",
            ]);

            TicketHistory::query()->create([
                'ticket_allocation_id' => $allocation->id,
                'action' => 'Council Range Allocated',
                'target' => "{$council} (".TicketAllocation::formatRange($start, $end).')',
                'quantity' => $end - $start + 1,
                'performed_by' => $user->id,
                'performed_by_name' => $actorLabel,
                'scope' => 'admin',
                'notes' => $allocation->notes,
            ]);

            return $allocation;
        });

        $this->notifications->notifyAdminsAndCouncil(
            council: $allocation->council,
            type: 'ticket_allocated',
            title: "{$allocation->council} allocated ".number_format($end - $start + 1).' tickets',
            meta: 'Tickets · Range '.TicketAllocation::formatRange($start, $end),
            url: route('portal.tickets'),
        );

        return response()->json([
            'message' => 'Allocated '.number_format($end - $start + 1)." tickets to {$council}.",
            'allocation' => $allocation->toPortalArray(),
            'tickets' => $this->buildTicketsPayload($user),
        ], Response::HTTP_CREATED);
    }

    /**
     * Toggle whether a Council allocation permits payment approval (Admin only).
     */
    public function toggleAllocationApproval(Request $request, TicketAllocation $allocation): JsonResponse
    {
        $user = $request->user();
        $actorLabel = $this->actorLabel($user);

        DB::transaction(function () use ($allocation, $user, $actorLabel): void {
            $allocation->can_approve_payments = ! $allocation->can_approve_payments;
            $allocation->save();

            TicketHistory::query()->create([
                'ticket_allocation_id' => $allocation->id,
                'action' => 'Council Permission Updated',
                'target' => "{$allocation->council} (".TicketAllocation::formatRange($allocation->start_number, $allocation->end_number).')',
                'quantity' => $allocation->end_number - $allocation->start_number + 1,
                'performed_by' => $user->id,
                'performed_by_name' => $actorLabel,
                'scope' => 'admin',
                'notes' => 'Payment approval permission '.($allocation->can_approve_payments ? 'enabled' : 'disabled'),
            ]);
        });

        return response()->json([
            'message' => "{$allocation->council} payment approval ".($allocation->can_approve_payments ? 'enabled' : 'disabled').'.',
            'allocation' => $allocation->refresh()->toPortalArray(),
            'tickets' => $this->buildTicketsPayload($user),
        ]);
    }

    /**
     * Assign a non-overlapping ticket range to an individual participant (Admin or authorized Council).
     */
    public function storeAssignment(StoreTicketAssignmentRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $user = $request->user();
        $isAdmin = $user->isAdmin();
        $userCouncil = $this->userCouncilName($user);
        $actorLabel = $this->actorLabel($user);

        $start = (int) $validated['start_number'];
        $end = (int) $validated['end_number'];
        $quantity = $end - $start + 1;
        $price = (float) $validated['price_per_ticket'];
        $totalAmount = $quantity * $price;

        $assignment = DB::transaction(function () use ($validated, $user, $isAdmin, $userCouncil, $actorLabel, $start, $end, $quantity, $price, $totalAmount): TicketAssignment {
            $allocation = null;
            $council = null;

            if ($isAdmin) {
                $overlappingAllocations = TicketAllocation::query()
                    ->where('start_number', '<=', $end)
                    ->where('end_number', '>=', $start)
                    ->lockForUpdate()
                    ->get();

                if ($overlappingAllocations->count() > 1) {
                    throw ValidationException::withMessages([
                        'start_number' => 'Ticket range spans multiple council allocations. Assign within a single range.',
                    ]);
                }

                if ($overlappingAllocations->count() === 1) {
                    $matched = $overlappingAllocations->first();
                    if ($start < $matched->start_number || $end > $matched->end_number) {
                        $range = TicketAllocation::formatRange($matched->start_number, $matched->end_number);
                        throw ValidationException::withMessages([
                            'start_number' => "Range partially overlaps {$matched->council} allocation ({$range}).",
                        ]);
                    }
                    $allocation = $matched;
                    $council = $matched->council;
                }
            } else {
                $allocation = TicketAllocation::query()
                    ->where('council', $userCouncil)
                    ->where('start_number', '<=', $start)
                    ->where('end_number', '>=', $end)
                    ->lockForUpdate()
                    ->first();

                if (! $allocation) {
                    throw ValidationException::withMessages([
                        'start_number' => "Ticket range must stay completely within {$userCouncil}'s allocated range.",
                    ]);
                }

                $council = $userCouncil;
            }

            $overlappingAssignment = TicketAssignment::query()
                ->active()
                ->where('start_number', '<=', $end)
                ->where('end_number', '>=', $start)
                ->lockForUpdate()
                ->first();

            if ($overlappingAssignment) {
                throw ValidationException::withMessages([
                    'start_number' => "Range overlaps with {$overlappingAssignment->participant_name} ({$overlappingAssignment->formattedRange()}).",
                ]);
            }

            $assignment = TicketAssignment::query()->create([
                'reference' => TicketAssignment::generateReference(),
                'payment_token' => TicketAssignment::generatePaymentToken(),
                'ticket_allocation_id' => $allocation?->id,
                'council' => $council,
                'participant_name' => trim($validated['participant_name']),
                'email' => Str::lower(trim($validated['email'])),
                'contact_number' => filled($validated['contact_number'] ?? null) ? trim((string) $validated['contact_number']) : null,
                'start_number' => $start,
                'end_number' => $end,
                'quantity' => $quantity,
                'price_per_ticket' => $price,
                'total_amount' => $totalAmount,
                'assigned_by' => $user->id,
                'assigned_by_name' => $actorLabel,
                'assigned_by_role' => $user->role->value,
                'assignment_status' => 'Assigned',
                'payment_status' => 'Unpaid',
                'digital_ticket_status' => 'Not Generated',
                'physical_status' => 'Not Yet Released',
                'physical_released_qty' => 0,
            ]);

            TicketHistory::query()->create([
                'ticket_allocation_id' => $allocation?->id,
                'ticket_assignment_id' => $assignment->id,
                'action' => 'Assigned to Individual',
                'target' => "{$assignment->participant_name} ({$assignment->formattedRange()})",
                'quantity' => $quantity,
                'performed_by' => $user->id,
                'performed_by_name' => $actorLabel,
                'scope' => $council ?: 'admin',
                'notes' => "Ref {$assignment->reference} · Payment link generated",
            ]);

            return $assignment;
        });

        // Send payment link email after transaction commits
        $this->sendPaymentLinkEmail($assignment);

        $this->notifications->notifyAdminsAndCouncil(
            council: $assignment->council,
            type: 'ticket_assigned',
            title: 'Assigned '.number_format($assignment->quantity)." tickets to {$assignment->participant_name}",
            meta: "Tickets · {$assignment->reference} · {$assignment->formattedRange()}",
            url: route('portal.tickets'),
        );

        $assignment->load('physicalDistributions');

        return response()->json([
            'message' => "Assigned {$assignment->formattedRange()} to {$assignment->participant_name}. Payment link ready.",
            'assignment' => $assignment->toPortalArray(),
            'tickets' => $this->buildTicketsPayload($user),
        ], Response::HTTP_CREATED);
    }

    /**
     * Approve a submitted ticket payment and generate digital tickets.
     */
    public function approvePayment(Request $request, TicketAssignment $assignment): JsonResponse
    {
        $user = $request->user();
        $this->authorizePaymentReview($user, $assignment);

        if ($assignment->assignment_status === 'Cancelled') {
            return response()->json(['message' => 'Cancelled assignments cannot be approved.'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        if ($assignment->payment_status === 'Paid') {
            return response()->json([
                'message' => 'Payment is already approved.',
                'assignment' => $assignment->load('physicalDistributions')->toPortalArray(),
                'tickets' => $this->buildTicketsPayload($user),
            ]);
        }

        if ($assignment->payment_status !== 'Payment Submitted') {
            return response()->json(['message' => 'Payment proof must be submitted before approval.'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $actorLabel = $this->actorLabel($user);

        DB::transaction(function () use ($assignment, $user, $actorLabel): void {
            $assignment->update([
                'payment_status' => 'Paid',
                'payment_reviewed_by' => $user->id,
                'payment_reviewed_by_name' => $actorLabel,
                'payment_reviewed_at' => now(),
                'rejection_reason' => null,
                'digital_ticket_status' => 'Generated',
                'digital_generated_at' => now(),
            ]);

            TicketHistory::query()->create([
                'ticket_allocation_id' => $assignment->ticket_allocation_id,
                'ticket_assignment_id' => $assignment->id,
                'action' => 'Payment Approved & Digital Tickets Generated',
                'target' => "{$assignment->participant_name} ({$assignment->formattedRange()})",
                'quantity' => $assignment->quantity,
                'performed_by' => $user->id,
                'performed_by_name' => $actorLabel,
                'scope' => $assignment->council ?: 'admin',
                'notes' => number_format($assignment->quantity).' digital tickets generated',
            ]);
        });

        // Send confirmation email only after payment approval commits
        $delivered = $this->sendConfirmationEmail($assignment->refresh());
        if ($delivered) {
            $assignment->update(['digital_ticket_status' => 'Delivered']);
        }

        $this->notifications->notifyAdminsAndCouncil(
            council: $assignment->council,
            type: 'ticket_payment_approved',
            title: "Ticket payment approved for {$assignment->participant_name}",
            meta: "Tickets · {$assignment->reference} · Digital tickets ready",
            url: route('portal.tickets'),
        );

        return response()->json([
            'message' => "Payment approved! {$assignment->quantity} digital tickets generated for {$assignment->participant_name}.",
            'email_delivered' => $delivered,
            'assignment' => $assignment->refresh()->load('physicalDistributions')->toPortalArray(),
            'tickets' => $this->buildTicketsPayload($user),
        ]);
    }

    /**
     * Reject a submitted ticket payment proof with a required reason (tickets stay reserved).
     */
    public function rejectPayment(Request $request, TicketAssignment $assignment): JsonResponse
    {
        $user = $request->user();
        $this->authorizePaymentReview($user, $assignment);

        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:3', 'max:1000'],
        ]);

        if ($assignment->assignment_status === 'Cancelled' || $assignment->payment_status === 'Paid') {
            return response()->json(['message' => 'This assignment payment cannot be rejected.'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $actorLabel = $this->actorLabel($user);

        DB::transaction(function () use ($assignment, $validated, $user, $actorLabel): void {
            $assignment->update([
                'payment_status' => 'Rejected',
                'payment_reviewed_by' => $user->id,
                'payment_reviewed_by_name' => $actorLabel,
                'payment_reviewed_at' => now(),
                'rejection_reason' => trim($validated['reason']),
            ]);

            TicketHistory::query()->create([
                'ticket_allocation_id' => $assignment->ticket_allocation_id,
                'ticket_assignment_id' => $assignment->id,
                'action' => 'Payment Rejected',
                'target' => "{$assignment->participant_name} ({$assignment->formattedRange()})",
                'quantity' => $assignment->quantity,
                'performed_by' => $user->id,
                'performed_by_name' => $actorLabel,
                'scope' => $assignment->council ?: 'admin',
                'notes' => 'Reason: '.trim($validated['reason']).' (tickets remain reserved for re-upload)',
            ]);
        });

        $this->notifications->notifyAdminsAndCouncil(
            council: $assignment->council,
            type: 'ticket_payment_rejected',
            title: "Ticket payment rejected for {$assignment->participant_name}",
            meta: "Tickets · {$assignment->reference}",
            url: route('portal.tickets'),
        );

        return response()->json([
            'message' => 'Payment rejected. Tickets remain reserved for participant re-upload.',
            'assignment' => $assignment->refresh()->load('physicalDistributions')->toPortalArray(),
            'tickets' => $this->buildTicketsPayload($user),
        ]);
    }

    /**
     * Record a partial or complete physical ticket distribution for a Paid assignment.
     */
    public function storePhysicalDistribution(
        StoreTicketPhysicalDistributionRequest $request,
        TicketAssignment $assignment,
    ): JsonResponse {
        $user = $request->user();
        $this->authorizeAssignmentScope($user, $assignment);

        if ($assignment->assignment_status !== 'Assigned' || $assignment->payment_status !== 'Paid') {
            return response()->json([
                'message' => 'Physical distribution is only allowed for approved and paid ticket assignments.',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $validated = $request->validated();
        $start = (int) $validated['start_number'];
        $end = (int) $validated['end_number'];
        $quantity = $end - $start + 1;
        $actorLabel = $this->actorLabel($user);

        DB::transaction(function () use ($assignment, $validated, $start, $end, $quantity, $user, $actorLabel): void {
            $locked = TicketAssignment::query()->whereKey($assignment->id)->lockForUpdate()->firstOrFail();

            if ($start < $locked->start_number || $end > $locked->end_number) {
                throw ValidationException::withMessages([
                    'start_number' => "Release range must be within the participant's paid range ({$locked->formattedRange()}).",
                ]);
            }

            $overlapping = TicketPhysicalDistribution::query()
                ->where('ticket_assignment_id', $locked->id)
                ->where('start_number', '<=', $end)
                ->where('end_number', '>=', $start)
                ->lockForUpdate()
                ->first();

            if ($overlapping) {
                $range = TicketAllocation::formatRange($overlapping->start_number, $overlapping->end_number);
                throw ValidationException::withMessages([
                    'start_number' => "Ticket range overlaps with previously released physical tickets ({$range}).",
                ]);
            }

            $newReleasedQty = $locked->physical_released_qty + $quantity;
            if ($newReleasedQty > $locked->quantity) {
                throw ValidationException::withMessages([
                    'end_number' => 'Quantity exceeds remaining unreleased tickets ('.($locked->quantity - $locked->physical_released_qty).' remaining).',
                ]);
            }

            TicketPhysicalDistribution::query()->create([
                'ticket_assignment_id' => $locked->id,
                'start_number' => $start,
                'end_number' => $end,
                'quantity' => $quantity,
                'release_date' => $validated['release_date'],
                'released_by' => $user->id,
                'released_by_name' => $actorLabel,
                'notes' => filled($validated['notes'] ?? null) ? trim((string) $validated['notes']) : null,
            ]);

            $isFull = $newReleasedQty === $locked->quantity;
            $locked->update([
                'physical_released_qty' => $newReleasedQty,
                'physical_status' => $isFull ? 'Released' : 'Partially Released',
            ]);

            TicketHistory::query()->create([
                'ticket_allocation_id' => $locked->ticket_allocation_id,
                'ticket_assignment_id' => $locked->id,
                'action' => $isFull ? 'Physical Release (Full)' : 'Physical Release (Partial)',
                'target' => "{$locked->participant_name} (".TicketAllocation::formatRange($start, $end).')',
                'quantity' => $quantity,
                'performed_by' => $user->id,
                'performed_by_name' => $actorLabel,
                'scope' => $locked->council ?: 'admin',
                'notes' => filled($validated['notes'] ?? null) ? trim((string) $validated['notes']) : 'Physical tickets handed over',
            ]);
        });

        $assignment->refresh()->load('physicalDistributions');

        $this->notifications->notifyAdminsAndCouncil(
            council: $assignment->council,
            type: 'ticket_physical_released',
            title: 'Released '.number_format($quantity)." physical tickets to {$assignment->participant_name}",
            meta: "Tickets · {$assignment->reference} · {$assignment->physical_status}",
            url: route('portal.tickets'),
        );

        return response()->json([
            'message' => 'Recorded physical release of '.number_format($quantity)." tickets for {$assignment->participant_name}.",
            'assignment' => $assignment->toPortalArray(),
            'tickets' => $this->buildTicketsPayload($user),
        ], Response::HTTP_CREATED);
    }

    /**
     * Resend the payment link or confirmation email without duplicating tickets.
     */
    public function resendEmail(Request $request, TicketAssignment $assignment): JsonResponse
    {
        $user = $request->user();
        $this->authorizeAssignmentScope($user, $assignment);

        $isPaid = $assignment->payment_status === 'Paid';
        $delivered = $isPaid
            ? $this->sendConfirmationEmail($assignment)
            : $this->sendPaymentLinkEmail($assignment);

        TicketHistory::query()->create([
            'ticket_allocation_id' => $assignment->ticket_allocation_id,
            'ticket_assignment_id' => $assignment->id,
            'action' => $isPaid ? 'Ticket Confirmation Email Resent' : 'Payment Link Email Resent',
            'target' => "{$assignment->participant_name} ({$assignment->formattedRange()})",
            'quantity' => $assignment->quantity,
            'performed_by' => $user->id,
            'performed_by_name' => $this->actorLabel($user),
            'scope' => $assignment->council ?: 'admin',
            'notes' => $delivered ? 'Email resent using existing ticket assignment' : 'Email resend failed',
        ]);

        return response()->json([
            'message' => $delivered
                ? 'Email resent without creating duplicate tickets.'
                : 'Failed to resend email. Please check mail configuration.',
            'email_delivered' => $delivered,
            'tickets' => $this->buildTicketsPayload($user),
        ], $delivered ? Response::HTTP_OK : Response::HTTP_INTERNAL_SERVER_ERROR);
    }

    /**
     * Cancel an unpaid assignment and release its ticket range back to inventory.
     */
    public function cancelAssignment(Request $request, TicketAssignment $assignment): JsonResponse
    {
        $user = $request->user();
        $this->authorizeAssignmentScope($user, $assignment);

        if ($assignment->payment_status === 'Paid') {
            return response()->json(['message' => 'Paid assignments cannot be cancelled.'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        if ($assignment->assignment_status === 'Cancelled') {
            return response()->json(['message' => 'Assignment is already cancelled.'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $actorLabel = $this->actorLabel($user);

        DB::transaction(function () use ($assignment, $user, $actorLabel): void {
            $assignment->update(['assignment_status' => 'Cancelled']);

            TicketHistory::query()->create([
                'ticket_allocation_id' => $assignment->ticket_allocation_id,
                'ticket_assignment_id' => $assignment->id,
                'action' => 'Assignment Cancelled',
                'target' => "{$assignment->participant_name} ({$assignment->formattedRange()})",
                'quantity' => $assignment->quantity,
                'performed_by' => $user->id,
                'performed_by_name' => $actorLabel,
                'scope' => $assignment->council ?: 'admin',
                'notes' => "Ref {$assignment->reference} cancelled; ticket numbers returned to available inventory",
            ]);
        });

        return response()->json([
            'message' => "Assignment {$assignment->reference} cancelled and tickets released back to inventory.",
            'tickets' => $this->buildTicketsPayload($user),
        ]);
    }

    /**
     * Stream the privately stored ticket payment proof for authorized reviewers.
     */
    public function paymentProof(Request $request, TicketAssignment $assignment): StreamedResponse
    {
        $this->authorizeAssignmentScope($request->user(), $assignment);

        $disk = Storage::disk('local');
        if (blank($assignment->payment_proof_path) || ! $disk->exists($assignment->payment_proof_path)) {
            abort(Response::HTTP_NOT_FOUND, 'Payment proof file not found.');
        }

        return $disk->response(
            $assignment->payment_proof_path,
            $assignment->payment_proof_original_name ?: 'payment-proof',
            array_filter([
                'Content-Type' => $assignment->payment_proof_mime,
                'Cache-Control' => 'private, max-age=300',
            ]),
        );
    }

    /**
     * Build the role-scoped ticket payload matching the portal UI structure.
     *
     * @return array<string, mixed>
     */
    private function buildTicketsPayload(User $user): array
    {
        $isAdmin = $user->isAdmin();
        $councilName = $this->userCouncilName($user);

        $allocations = TicketAllocation::query()
            ->when(! $isAdmin, fn ($q) => $q->where('council', $councilName))
            ->orderBy('start_number')
            ->get()
            ->map(fn (TicketAllocation $a): array => $a->toPortalArray())
            ->values()
            ->all();

        $assignments = TicketAssignment::query()
            ->with(['physicalDistributions' => fn ($q) => $q->orderBy('start_number')])
            ->when(! $isAdmin, fn ($q) => $q->where('council', $councilName))
            ->latest('id')
            ->get()
            ->map(fn (TicketAssignment $a): array => $a->toPortalArray())
            ->values()
            ->all();

        $history = TicketHistory::query()
            ->when(! $isAdmin, fn ($q) => $q->where('scope', $councilName))
            ->latest('id')
            ->limit(200)
            ->get()
            ->map(fn (TicketHistory $h): array => $h->toPortalArray())
            ->values()
            ->all();

        return [
            'totalPool' => self::TOTAL_POOL,
            'minNumber' => 1,
            'maxNumber' => self::TOTAL_POOL,
            'defaultPricePerTicket' => self::DEFAULT_PRICE,
            'councilRanges' => $allocations,
            'individualAssignments' => $assignments,
            'history' => $history,
            'endpoints' => [
                'storeAllocation' => route('portal.tickets.allocations.store'),
                'storeAssignment' => route('portal.tickets.assignments.store'),
            ],
        ];
    }

    private function authorizeAssignmentScope(User $user, TicketAssignment $assignment): void
    {
        if ($user->isAdmin()) {
            return;
        }

        if ($assignment->council !== $this->userCouncilName($user)) {
            abort(Response::HTTP_FORBIDDEN, 'You are not authorized to access this ticket assignment.');
        }
    }

    private function authorizePaymentReview(User $user, TicketAssignment $assignment): void
    {
        $this->authorizeAssignmentScope($user, $assignment);

        if ($user->isAdmin()) {
            return;
        }

        $canApprove = $assignment->allocation?->can_approve_payments
            ?? TicketAllocation::query()
                ->where('council', $this->userCouncilName($user))
                ->where('can_approve_payments', true)
                ->exists();

        if (! $canApprove) {
            abort(Response::HTTP_FORBIDDEN, 'Your council does not have permission to approve or reject ticket payments.');
        }
    }

    private function userCouncilName(User $user): string
    {
        return $user->council ?: 'District Council A';
    }

    private function actorLabel(User $user): string
    {
        return sprintf('%s (%s)', $user->name, $user->isAdmin() ? 'Admin' : 'Council');
    }

    private function sendPaymentLinkEmail(TicketAssignment $assignment): bool
    {
        try {
            Mail::to($assignment->email)->send(new TicketAssignmentPaymentLink($assignment));

            return true;
        } catch (Throwable $exception) {
            Log::error('Failed to send ticket payment link email.', [
                'assignment_id' => $assignment->id,
                'email' => $assignment->email,
                'error' => $exception->getMessage(),
            ]);

            return false;
        }
    }

    private function sendConfirmationEmail(TicketAssignment $assignment): bool
    {
        try {
            Mail::to($assignment->email)->send(new TicketPaymentConfirmed($assignment));

            return true;
        } catch (Throwable $exception) {
            Log::error('Failed to send ticket payment confirmation email.', [
                'assignment_id' => $assignment->id,
                'email' => $assignment->email,
                'error' => $exception->getMessage(),
            ]);

            return false;
        }
    }
}
