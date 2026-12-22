<?php

namespace App\Http\Controllers\Portal;

use App\Enums\ClubStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Portal\StoreClubRequest;
use App\Http\Requests\Portal\UpdateClubRequest;
use App\Models\Club;
use App\Models\Participant;
use App\Models\User;
use App\Services\PortalNotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class ClubController extends Controller
{
    /**
     * Display the Club Management page backed by the database (Admin & Council).
     */
    public function index(Request $request): View
    {
        $isAdmin = $request->user()?->isAdmin() ?? false;
        $canCreateClub = $request->user()?->isCouncil() ?? false;
        $clubs = Club::query()
            ->with(['participants' => fn ($query) => $query->with('activity')->latest('id')])
            ->orderBy('id')
            ->get();

        $formatted = $clubs->map(function (Club $club) use ($isAdmin): array {
            $matched = $club->participants
                ->map(fn (Participant $p): array => $this->formatParticipant($p, $isAdmin))
                ->values()
                ->all();

            return $club->toPortalArray($matched);
        })->values()->all();

        $councilMembers = User::query()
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
            ->all();

        return view('portal.clubs', [
            'canCreateClub' => $canCreateClub,
            'councilMembers' => $councilMembers,
            'clubsPayload' => [
                'clubs' => $formatted,
                'councilMembers' => $councilMembers,
                'canCreate' => $canCreateClub,
                'storeUrl' => $canCreateClub ? route('portal.clubs.store') : null,
            ],
        ]);
    }

    /**
     * Store a newly created club in the database.
     */
    public function store(StoreClubRequest $request, PortalNotificationService $notifications): JsonResponse
    {
        $validated = $request->validated();

        $club = Club::query()->create([
            'code' => Club::generateCode(),
            'slug' => Club::generateUniqueSlug($validated['name']),
            'name' => $validated['name'],
            'description' => filled($validated['description'] ?? null) ? trim((string) $validated['description']) : null,
            'council' => filled($validated['council'] ?? null) ? trim((string) $validated['council']) : null,
            'status' => ClubStatus::from($validated['status']),
        ]);

        $matchedMemberId = filled($club->council)
            ? User::query()
                ->where('role', UserRole::Council->value)
                ->where('name', $club->council)
                ->value('id')
            : null;

        if ($matchedMemberId !== null) {
            $notifications->notifyAdminsAndUser(
                userId: (int) $matchedMemberId,
                type: 'club_created',
                title: "New club added: {$club->name}",
                meta: 'Clubs · '.$club->council,
                url: route('portal.clubs'),
            );
        } else {
            $notifications->notifyAdminsAndCouncil(
                council: $club->council,
                type: 'club_created',
                title: "New club added: {$club->name}",
                meta: 'Clubs · '.($club->council ?: 'District Directory'),
                url: route('portal.clubs'),
                includeAllCouncilsWhenNull: true,
            );
        }

        return response()->json([
            'message' => "{$club->name} created and synced to public club options.",
            'club' => $club->toPortalArray([]),
        ], Response::HTTP_CREATED);
    }

    /**
     * Update an existing club in the database.
     */
    public function update(UpdateClubRequest $request, Club $club): JsonResponse
    {
        $validated = $request->validated();

        $club->update([
            'name' => $validated['name'],
            'description' => filled($validated['description'] ?? null) ? trim((string) $validated['description']) : null,
            'council' => filled($validated['council'] ?? null) ? trim((string) $validated['council']) : null,
            'status' => ClubStatus::from($validated['status']),
        ]);

        $isAdmin = $request->user()?->isAdmin() ?? false;

        return response()->json([
            'message' => "{$club->name} updated.",
            'club' => $club->refresh()->toPortalArray($this->participantsFor($club, $isAdmin)),
        ]);
    }

    /**
     * Toggle or update a club's Active/Inactive status.
     */
    public function toggleStatus(Request $request, Club $club): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['nullable', 'string', Rule::enum(ClubStatus::class)],
        ]);

        $nextStatus = isset($validated['status'])
            ? ClubStatus::from($validated['status'])
            : ($club->isActive() ? ClubStatus::Inactive : ClubStatus::Active);

        $club->update(['status' => $nextStatus]);

        $isAdmin = $request->user()?->isAdmin() ?? false;

        return response()->json([
            'message' => "{$club->name} is now {$nextStatus->value}.",
            'club' => $club->refresh()->toPortalArray($this->participantsFor($club, $isAdmin)),
        ]);
    }

    /**
     * Delete a club from the database.
     */
    public function destroy(Club $club): JsonResponse
    {
        $name = $club->name;
        $club->delete();

        return response()->json([
            'message' => "{$name} deleted.",
        ]);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function participantsFor(Club $club, bool $isAdmin): array
    {
        return $club->participants()
            ->with('activity')
            ->latest('id')
            ->get()
            ->map(fn (Participant $p): array => $this->formatParticipant($p, $isAdmin))
            ->values()
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function formatParticipant(Participant $participant, bool $isAdmin): array
    {
        $row = [
            'id' => $participant->reference,
            'fullName' => $participant->full_name,
            'activityName' => $participant->activity?->name ?? 'Unavailable Activity',
            'registeredAt' => $participant->created_at?->format('Y-m-d') ?? '',
        ];

        if ($isAdmin) {
            $row['paymentStatus'] = $participant->payment_status->value;
        }

        return $row;
    }
}
