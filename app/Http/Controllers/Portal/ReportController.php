<?php

namespace App\Http\Controllers\Portal;

use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\Attendance;
use App\Models\Club;
use App\Models\Participant;
use App\Models\TicketAllocation;
use App\Models\TicketAssignment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReportController extends Controller
{
    private const int TOTAL_TICKET_POOL = 30000;

    private const int DEFAULT_TICKET_PRICE = 100;

    /**
     * Display or return JSON for the database-backed Reports & Analytics dashboard.
     */
    public function index(Request $request): View|JsonResponse
    {
        $dateFrom = $request->filled('date_from') ? $request->string('date_from')->trim()->toString() : null;
        $dateTo = $request->filled('date_to') ? $request->string('date_to')->trim()->toString() : null;
        $activityFilter = $request->filled('activity_id') ? $request->string('activity_id')->trim()->toString() : null;
        $clubFilter = $request->filled('club_id') ? $request->string('club_id')->trim()->toString() : null;

        $activities = Activity::query()
            ->withCount('attendances')
            ->orderBy('id')
            ->get();

        $clubs = Club::query()
            ->orderBy('id')
            ->get();

        $participantsQuery = Participant::query()
            ->with(['activity', 'club', 'attendances'])
            ->latest('id');

        if ($dateFrom !== null) {
            $participantsQuery->whereDate('created_at', '>=', $dateFrom);
        }
        if ($dateTo !== null) {
            $participantsQuery->whereDate('created_at', '<=', $dateTo);
        }
        if ($activityFilter !== null && ctype_digit($activityFilter)) {
            $participantsQuery->where('activity_id', (int) $activityFilter);
        }
        if ($clubFilter !== null && ctype_digit($clubFilter)) {
            $participantsQuery->where('club_id', (int) $clubFilter);
        }

        $participants = $participantsQuery->get();

        $allocations = TicketAllocation::query()
            ->orderBy('start_number')
            ->get();

        $assignmentsQuery = TicketAssignment::query()
            ->with('physicalDistributions')
            ->latest('id');

        if ($dateFrom !== null) {
            $assignmentsQuery->whereDate('created_at', '>=', $dateFrom);
        }
        if ($dateTo !== null) {
            $assignmentsQuery->whereDate('created_at', '<=', $dateTo);
        }

        $assignments = $assignmentsQuery->get();
        $activeAssignments = $assignments->filter(
            fn (TicketAssignment $assignment): bool => $assignment->assignment_status !== 'Cancelled'
        );

        $approvedParticipants = $participants->filter(
            fn (Participant $participant): bool => $participant->payment_status === PaymentStatus::Approved
        );
        $pendingParticipants = $participants->filter(
            fn (Participant $participant): bool => $participant->payment_status === PaymentStatus::Pending
        );
        $rejectedParticipants = $participants->filter(
            fn (Participant $participant): bool => $participant->payment_status === PaymentStatus::Rejected
        );

        $collectedAmount = (float) $approvedParticipants->sum(
            fn (Participant $participant): float => (float) $participant->payment_amount
        );

        $paidTicketsQty = (int) $activeAssignments
            ->filter(fn (TicketAssignment $assignment): bool => $assignment->payment_status === 'Paid')
            ->sum('quantity');

        $attendanceCount = $participants->filter(
            fn (Participant $participant): bool => $participant->attendances->isNotEmpty()
        )->count();

        $payload = [
            'activities' => $activities->map(fn (Activity $activity): array => [
                'id' => (string) $activity->id,
                'code' => $activity->code,
                'name' => $activity->name,
                'venue' => $activity->venue,
                'status' => $activity->status->value,
                'checkedInCount' => (int) $activity->attendances_count,
            ])->values()->all(),
            'clubs' => $clubs->map(fn (Club $club): array => [
                'id' => (string) $club->id,
                'code' => $club->code,
                'name' => $club->name,
                'council' => $club->council ?? '',
                'status' => $club->status->value,
            ])->values()->all(),
            'participants' => $participants->map(function (Participant $participant): array {
                /** @var Attendance|null $latestAttendance */
                $latestAttendance = $participant->attendances->sortByDesc('scanned_at')->first();
                $isPresent = $latestAttendance !== null;

                return [
                    'recordId' => $participant->id,
                    'id' => $participant->reference,
                    'fullName' => $participant->full_name,
                    'email' => $participant->email,
                    'activityId' => $participant->activity_id !== null ? (string) $participant->activity_id : '',
                    'activityName' => $participant->activity?->name ?? 'Unavailable Activity',
                    'clubId' => $participant->club_id !== null ? (string) $participant->club_id : '',
                    'clubName' => $participant->club?->name ?? 'Unavailable Club',
                    'paymentStatus' => $participant->payment_status->value,
                    'attendanceStatus' => $isPresent ? 'Present' : 'Not Yet Attended',
                    'checkedInAt' => $latestAttendance?->scanned_at?->format('Y-m-d H:i') ?? '',
                    'registeredAt' => $participant->created_at?->format('Y-m-d') ?? now()->format('Y-m-d'),
                    'payment' => [
                        'amount' => (float) $participant->payment_amount,
                        'method' => $participant->payment_method,
                    ],
                ];
            })->values()->all(),
            'tickets' => [
                'totalPool' => self::TOTAL_TICKET_POOL,
                'pricePerTicket' => self::DEFAULT_TICKET_PRICE,
                'councilRanges' => $allocations->map(fn (TicketAllocation $allocation): array => $allocation->toPortalArray())->values()->all(),
                'individualAssignments' => $assignments->map(fn (TicketAssignment $assignment): array => $assignment->toPortalArray(includeAdminEndpoints: false))->values()->all(),
            ],
            'summary' => [
                'totalParticipants' => $participants->count(),
                'approvedPayments' => $approvedParticipants->count(),
                'pendingPayments' => $pendingParticipants->count(),
                'rejectedPayments' => $rejectedParticipants->count(),
                'collectedAmount' => $collectedAmount,
                'ticketsDistributed' => $paidTicketsQty,
                'totalTicketPool' => self::TOTAL_TICKET_POOL,
                'checkedInCount' => $attendanceCount,
            ],
            'refreshUrl' => route('portal.reports'),
        ];

        if ($request->wantsJson()) {
            return response()->json($payload);
        }

        return view('portal.reports', [
            'reportsPayload' => $payload,
        ]);
    }
}
