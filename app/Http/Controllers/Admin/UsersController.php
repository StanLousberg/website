<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Permission\Models\Role;

class UsersController extends Controller
{
    /**
     * Handle the incoming request.
     */
    public function __invoke(Request $request): Response
    {
        $search = $request->string('search')->trim()->value();
        $role = $request->string('role')->trim()->lower()->value();
        $status = $request->string('status')->trim()->lower()->value();
        $twoFactor = $request->string('twoFactor')->trim()->lower()->value();

        $users = User::query()
            ->with(['roles:name', 'suspendedBy:id,first_name,last_name,username,email'])
            ->select(['id', 'first_name', 'last_name', 'username', 'email', 'last_seen_at', 'suspended_at', 'suspended_until', 'suspended_reason', 'suspended_by_id', 'two_factor_confirmed_at'])
            ->when($search, fn ($q) => $q->where(fn ($q) => $q
                ->whereLike('first_name', "%{$search}%")
                ->orWhereLike('last_name', "%{$search}%")
                ->orWhereLike('username', "%{$search}%")
                ->orWhereLike('email', "%{$search}%")
            ))
            ->when($role === 'gebruiker', fn ($q) => $q->whereDoesntHave('roles'))
            ->when($role && $role !== 'gebruiker', fn ($q) => $q->whereHas('roles', fn ($q) => $q->whereRaw('LOWER(name) = ?', [$role])))
            ->when($status === 'active', fn ($q) => $q->where(fn ($q) => $q
                ->whereNull('suspended_at')
                ->orWhere(fn ($q) => $q->whereNotNull('suspended_until')->where('suspended_until', '<=', now()))
            ))
            ->when($status === 'suspended', fn ($q) => $q
                ->whereNotNull('suspended_at')
                ->where(fn ($q) => $q->whereNull('suspended_until')->orWhere('suspended_until', '>', now()))
            )
            ->when($twoFactor === 'enabled', fn ($q) => $q->whereNotNull('two_factor_confirmed_at'))
            ->when($twoFactor === 'disabled', fn ($q) => $q->whereNull('two_factor_confirmed_at'))
            ->orderByRaw(
                'EXISTS(SELECT 1 FROM model_has_roles INNER JOIN roles ON roles.id = model_has_roles.role_id WHERE model_has_roles.model_id = users.id AND model_has_roles.model_type = ? AND LOWER(roles.name) = ?) DESC',
                [User::class, 'admin'],
            )
            ->orderBy('id')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (User $user): array => $this->userRow($user));

        return Inertia::render('admin/users/Index', [
            'users' => $users,
            'roles' => $this->roleOptions(),
            'filters' => [
                'search' => $search,
                'role' => $role,
                'status' => $status,
                'twoFactor' => $twoFactor,
            ],
        ]);
    }

    /**
     * Build the row payload for a user.
     *
     * @return array<string, bool|int|string|null>
     */
    private function userRow(User $user): array
    {
        $lastSeen = null;
        $lastSeenState = 'never';

        if ($user->last_seen_at !== null) {
            $lastSeenAt = Carbon::parse($user->last_seen_at);

            if ($lastSeenAt->diffInSeconds() < 60) {
                $lastSeenState = 'recent';
            } else {
                $lastSeen = $lastSeenAt->diffForHumans();
                $lastSeenState = null;
            }
        }

        $role = $user->roles->first()?->name ?? 'gebruiker';

        return [
            'id' => $user->id,
            'firstName' => $user->first_name,
            'lastName' => $user->last_name,
            'username' => $user->username,
            'displayName' => $user->display_name,
            'email' => $user->email,
            'role' => $role,
            'roleKey' => Str::lower($role),
            'lastSeen' => $lastSeen,
            'lastSeenState' => $lastSeenState,
            'isSuspended' => $user->isSuspended(),
            'suspendedAt' => $user->suspended_at?->toDateTimeString(),
            'suspendedUntil' => $user->suspended_until?->toDateTimeString(),
            'suspendedReason' => $user->suspended_reason,
            'suspendedByName' => $user->suspendedBy?->display_name,
            'twoFactorEnabled' => $user->two_factor_confirmed_at !== null,
        ];
    }

    /**
     * Build the role options for the filter selector.
     *
     * @return array<int, array{key: string, label: string}>
     */
    private function roleOptions(): array
    {
        $roles = Role::query()
            ->orderByRaw("CASE WHEN LOWER(name) = 'admin' THEN 0 ELSE 1 END")
            ->orderBy('name')
            ->get('name')
            ->map(static fn (Role $role): array => [
                'key' => Str::lower($role->name),
                'label' => $role->name,
            ])
            ->filter(static fn (array $role): bool => $role['key'] !== 'gebruiker')
            ->values()
            ->all();

        return [
            [
                'key' => 'gebruiker',
                'label' => 'gebruiker',
            ],
            ...$roles,
        ];
    }
}
