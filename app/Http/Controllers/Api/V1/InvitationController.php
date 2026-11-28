<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Shared\DTO\TransitionContext;
use App\Domain\Team\Enums\InvitationStatus;
use App\Domain\Team\Services\InvitationTransitionService;
use App\Http\Controllers\Controller;
use App\Models\ChamberMember;
use App\Models\Client;
use App\Models\User;
use App\Models\UserInvitation;
use App\Rules\SafeEmail;
use App\Services\ClientPortalService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class InvitationController extends Controller
{
    public function __construct(
        private readonly ClientPortalService $portal,
        private readonly InvitationTransitionService $invitationTransitions,
    ) {}

    public function index(): JsonResponse
    {
        $this->authorize('viewAny', UserInvitation::class);

        $invitations = UserInvitation::query()
            ->with(['client:id,name', 'inviter:id,name'])
            ->orderByDesc('created_at')
            ->paginate(30);

        return response()->json(['data' => $invitations]);
    }

    public function store(Request $request): JsonResponse
    {
        $this->authorize('create', UserInvitation::class);

        $validated = $request->validate([
            'email' => ['required', 'string', 'max:255', new SafeEmail],
            'client_id' => ['required', 'integer', 'exists:clients,id'],
            'matter_ids' => ['required', 'array', 'min:1'],
            'matter_ids.*' => ['integer', 'exists:matters,id'],
        ]);

        $chamberId = (int) app('current_chamber_id');
        $client = Client::query()->findOrFail($validated['client_id']);

        $invitation = UserInvitation::create([
            'chamber_id' => $chamberId,
            'client_id' => $client->id,
            'matter_ids' => $validated['matter_ids'],
            'email' => $validated['email'],
            'role' => 'client',
            'token' => Str::random(48),
            'invited_by' => $request->user()->id,
            'expires_at' => now()->addDays(14),
            'status' => InvitationStatus::Pending->value,
        ]);

        $user = User::query()->where('email', $validated['email'])->first();
        if (! $user) {
            $user = User::create([
                'name' => $client->name,
                'email' => $validated['email'],
                'password' => 'Password@123',
                'current_chamber_id' => $chamberId,
                'status' => 'active',
            ]);
            $user->assignRole('client');
        }

        ChamberMember::firstOrCreate(
            ['chamber_id' => $chamberId, 'user_id' => $user->id],
            ['status' => 'active', 'joined_at' => now()]
        );

        foreach ($validated['matter_ids'] as $matterId) {
            $this->portal->grantMatterAccess($chamberId, $user, (int) $matterId, $request->user()->id);
        }

        $client->update(['portal_user_id' => $user->id]);

        $invitation = $this->invitationTransitions->transition(
            $invitation,
            InvitationStatus::Accepted,
            new TransitionContext(
                userId: $request->user()->id,
                source: 'invitation.auto_accept',
                metadata: ['auto_provisioned' => true],
            )
        );

        return response()->json([
            'data' => $invitation->load('client:id,name'),
            'portal_user_id' => $user->id,
            'meta' => [
                'auto_accepted' => true,
                'note' => 'Invitations are auto-accepted after provisioning; token acceptance flow not yet implemented.',
            ],
        ], 201);
    }

    public function revoke(Request $request, UserInvitation $invitation): JsonResponse
    {
        $this->authorize('create', UserInvitation::class);

        $invitation = $this->invitationTransitions->transition(
            $invitation,
            InvitationStatus::Revoked,
            TransitionContext::fromRequest($request->user()->id, 'invitation.revoke')
        );

        return response()->json(['data' => $invitation]);
    }
}