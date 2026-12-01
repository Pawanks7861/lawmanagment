<?php

namespace App\Http\Controllers;

use App\Domain\Team\Enums\ChamberMemberStatus;
use App\Models\ChamberMember;
use App\Models\Task;
use App\Models\User;
use App\Policies\Concerns\ChamberFinanceAccess;
use App\Services\ChamberRoleService;
use App\Services\ReportService;
use App\Support\ChamberRoles;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class TeamController extends Controller
{
    use ChamberFinanceAccess;

    public function __construct(
        private readonly ChamberRoleService $roles,
        private readonly ReportService $reports,
    ) {}

    public function index(): Response
    {
        $this->authorizeTeamManage(viewOnly: true);
        $chamberId = (int) app('current_chamber_id');

        $members = ChamberMember::query()
            ->where('chamber_id', $chamberId)
            ->with(['user:id,name,email,designation,status'])
            ->orderByDesc('is_owner')
            ->orderBy('user_id')
            ->get()
            ->map(fn (ChamberMember $member) => [
                'id' => $member->id,
                'user_id' => $member->user_id,
                'name' => $member->user?->name,
                'email' => $member->user?->email,
                'designation' => $member->designation ?: $member->user?->designation,
                'is_owner' => (bool) $member->is_owner,
                'status' => $member->status instanceof \BackedEnum ? $member->status->value : $member->status,
                'joined_at' => $member->joined_at?->toDateString(),
                'roles' => $member->user?->getRoleNames()->values()->all() ?? [],
            ]);

        return Inertia::render('Team/Index', [
            'members' => $members,
            'canManage' => $this->canManageTeam(request()->user()),
        ]);
    }

    public function create(): Response
    {
        $this->authorizeTeamManage();

        return Inertia::render('Team/Create', [
            'assignableRoles' => $this->assignableRoles(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorizeTeamManage();
        $chamberId = (int) app('current_chamber_id');

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'designation' => ['nullable', 'string', 'max:255'],
            'roles' => ['required', 'array', 'min:1'],
            'roles.*' => ['string'],
            'password' => ['nullable', 'string', 'min:8'],
        ]);

        $tempPassword = $data['password'] ?: Str::password(12);

        $user = User::query()->where('email', $data['email'])->first();

        DB::transaction(function () use ($data, $chamberId, $tempPassword, &$user) {
            if (! $user) {
                $user = User::create([
                    'name' => $data['name'],
                    'email' => $data['email'],
                    'password' => Hash::make($tempPassword),
                    'must_change_password' => true,
                    'designation' => $data['designation'] ?? null,
                    'status' => 'active',
                    'current_chamber_id' => $chamberId,
                ]);
            } else {
                $user->update([
                    'name' => $data['name'],
                    'designation' => $data['designation'] ?? $user->designation,
                    'current_chamber_id' => $user->current_chamber_id ?: $chamberId,
                ]);
            }

            ChamberMember::query()->updateOrCreate(
                [
                    'chamber_id' => $chamberId,
                    'user_id' => $user->id,
                ],
                [
                    'designation' => $data['designation'] ?? null,
                    'is_owner' => false,
                    'status' => ChamberMemberStatus::Active,
                    'joined_at' => now(),
                ]
            );

            $this->roles->assignRolesToUser($user, $chamberId, $data['roles']);
        });

        $message = isset($data['password']) && $data['password']
            ? 'Team member added.'
            : "Team member added. Temporary password: {$tempPassword}";

        return redirect()->route('team.index')->with('success', $message);
    }

    public function edit(ChamberMember $member): Response
    {
        $this->authorizeTeamManage();
        $this->assertSameChamber($member);
        $member->load('user:id,name,email,designation');

        return Inertia::render('Team/Edit', [
            'member' => [
                'id' => $member->id,
                'user_id' => $member->user_id,
                'name' => $member->user?->name,
                'email' => $member->user?->email,
                'designation' => $member->designation,
                'is_owner' => (bool) $member->is_owner,
                'status' => $member->status instanceof \BackedEnum ? $member->status->value : $member->status,
                'roles' => $member->user?->getRoleNames()->values()->all() ?? [],
            ],
            'assignableRoles' => $this->assignableRoles(),
        ]);
    }

    public function update(Request $request, ChamberMember $member): RedirectResponse
    {
        $this->authorizeTeamManage();
        $this->assertSameChamber($member);
        $chamberId = (int) app('current_chamber_id');

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'designation' => ['nullable', 'string', 'max:255'],
            'status' => ['required', Rule::in(['active', 'inactive', 'pending'])],
            'roles' => ['required', 'array', 'min:1'],
            'roles.*' => ['string'],
        ]);

        if ($member->is_owner && $data['status'] !== 'active') {
            return back()->with('error', 'Chamber owner cannot be deactivated.');
        }

        DB::transaction(function () use ($member, $data, $chamberId) {
            $member->update([
                'designation' => $data['designation'],
                'status' => $data['status'],
            ]);

            $member->user?->update([
                'name' => $data['name'],
                'designation' => $data['designation'],
            ]);

            if ($member->user && ! $member->user->is_platform_admin) {
                $this->roles->assignRolesToUser($member->user, $chamberId, $data['roles']);
            }
        });

        return redirect()->route('team.index')->with('success', 'Team member updated.');
    }

    public function destroy(ChamberMember $member): RedirectResponse
    {
        $this->authorizeTeamManage();
        $this->assertSameChamber($member);

        if ($member->is_owner) {
            return back()->with('error', 'Cannot remove the chamber owner.');
        }

        $member->update(['status' => ChamberMemberStatus::Inactive]);

        return redirect()->route('team.index')->with('success', 'Team member deactivated.');
    }

    public function workload(Request $request): Response
    {
        $this->authorizeTeamManage(viewOnly: true);
        $chamberId = (int) app('current_chamber_id');
        $user = $request->user();
        $canViewAll = $this->canManageTeam($user) || $user->can('reports.view');

        $rows = $this->reports->teamProductivity($chamberId, $user->id, $canViewAll);

        $openTasks = Task::forChamber($chamberId)
            ->with(['assignee:id,name', 'matter:id,title,matter_number'])
            ->whereNotIn('status', ['completed', 'cancelled'])
            ->orderBy('due_date')
            ->limit(100)
            ->get(['id', 'title', 'status', 'priority', 'due_date', 'assigned_to', 'matter_id'])
            ->map(fn (Task $task) => [
                'id' => $task->id,
                'title' => $task->title,
                'status' => $task->status instanceof \BackedEnum ? $task->status->value : $task->status,
                'priority' => $task->priority,
                'due_date' => $task->due_date?->toDateString(),
                'assigned_to' => $task->assigned_to,
                'assignee' => $task->assignee?->name,
                'matter' => $task->matter?->title,
            ]);

        $assignees = ChamberMember::query()
            ->where('chamber_id', $chamberId)
            ->where('status', ChamberMemberStatus::Active)
            ->with('user:id,name')
            ->get()
            ->map(fn (ChamberMember $m) => [
                'id' => $m->user_id,
                'name' => $m->user?->name,
            ])
            ->filter(fn ($row) => $row['name'])
            ->values();

        return Inertia::render('Team/Workload', [
            'rows' => $rows,
            'openTasks' => $openTasks,
            'assignees' => $assignees,
            'canReassign' => $user->can('tasks.update') || $this->isChamberOwner($user),
        ]);
    }

    public function reassignTask(Request $request, Task $task): RedirectResponse
    {
        $this->authorize('update', $task);

        $data = $request->validate([
            'assigned_to' => ['required', 'exists:users,id'],
        ]);

        $task->update($data);

        return back()->with('success', 'Task reassigned.');
    }

    private function assignableRoles(): array
    {
        $chamberId = (int) app('current_chamber_id');

        return collect($this->roles->listRoles($chamberId))
            ->filter(fn (array $role) => in_array($role['name'], ChamberRoles::ASSIGNABLE_SYSTEM_ROLES, true)
                || ChamberRoles::isCustomRoleName($role['name'], $chamberId))
            ->map(fn (array $role) => [
                'name' => $role['name'],
                'label' => $role['label'],
            ])
            ->values()
            ->all();
    }

    private function authorizeTeamManage(bool $viewOnly = false): void
    {
        $user = request()->user();
        if ($viewOnly) {
            abort_unless(
                $this->canManageTeam($user) || $user->can('dashboard.view') || $user->belongsToChamber((int) app('current_chamber_id')),
                403
            );

            return;
        }

        abort_unless($this->canManageTeam($user), 403);
    }

    private function canManageTeam(?User $user): bool
    {
        if (! $user) {
            return false;
        }

        return $this->isChamberOwner($user) || $user->can('settings.manage');
    }

    private function assertSameChamber(ChamberMember $member): void
    {
        abort_unless((int) $member->chamber_id === (int) app('current_chamber_id'), 404);
    }
}
