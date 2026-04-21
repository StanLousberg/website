<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UserStoreRequest;
use App\Http\Requests\Admin\UserUpdateRequest;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    /**
     * Store a newly created resource.
     */
    public function store(UserStoreRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $user = User::create([
            'first_name' => $validated['first_name'],
            'last_name' => $validated['last_name'],
            'username' => Str::lower($validated['username']),
            'email' => $validated['email'],
            'password' => $validated['password'],
        ]);

        $role = Str::lower($validated['role']);

        if ($role !== 'gebruiker') {
            $roleName = Role::query()
                ->pluck('name')
                ->first(static fn (string $name): bool => mb_strtolower($name) === $role);

            if ($roleName !== null) {
                $user->syncRoles([$roleName]);
            }
        }

        return to_route('admin.users.show', $user);
    }

    /**
     * Display the specified resource.
     */
    public function show(User $user): Response
    {
        return Inertia::render('admin/users/Show', [
            'user' => $this->userPayload($user),
            'roles' => $this->roleOptions(),
        ]);
    }

    /**
     * Update the specified resource.
     */
    public function update(UserUpdateRequest $request, User $user): RedirectResponse
    {
        $validated = $request->validated();
        $role = Str::lower($validated['role']);

        $this->ensureAdminRoleCanBeRemoved($user, $role);

        $user->fill([
            'first_name' => $validated['first_name'],
            'last_name' => $validated['last_name'],
            'username' => Str::lower($validated['username']),
            'email' => $validated['email'],
        ]);

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $passwordChanged = filled($validated['password'] ?? null);

        if ($passwordChanged) {
            $user->password = $validated['password'];
        }

        $user->save();

        if ($passwordChanged) {
            DB::table('sessions')->where('user_id', $user->id)->delete();
        }

        if ($role === 'gebruiker') {
            $user->syncRoles([]);
        } else {
            $roleName = Role::query()
                ->pluck('name')
                ->first(static fn (string $name): bool => mb_strtolower($name) === $role);

            if ($roleName !== null) {
                $user->syncRoles([$roleName]);
            }
        }

        return to_route('admin.users.show', $user);
    }

    /**
     * Disable two-factor authentication for the specified user.
     */
    public function destroyTwoFactor(User $user): RedirectResponse
    {
        $user->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ])->save();

        return to_route('admin.users.show', $user);
    }

    /**
     * Remove the specified resource.
     */
    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->hasRole('admin') && User::role('admin')->count() <= 1) {
            abort(403);
        }

        $isCurrentUser = $request->user()?->is($user) ?? false;

        $user->delete();

        if ($isCurrentUser) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login');
        }

        return to_route('admin.users');
    }

    private function ensureAdminRoleCanBeRemoved(User $user, string $role): void
    {
        if (! $user->hasRole('admin') || $role === 'admin') {
            return;
        }

        $otherAdminExists = User::role('admin')
            ->where('users.id', '!=', $user->id)
            ->exists();

        abort_unless($otherAdminExists, 403);
    }

    /**
     * Build the detail payload for a user.
     *
     * @return array<string, bool|int|string|null>
     */
    private function userPayload(User $user): array
    {
        $hasLastSeenColumn = Schema::hasColumn('users', 'last_seen_at');

        $user->loadMissing('roles:name');

        $lastSeen = null;
        $lastSeenState = 'never';

        if ($hasLastSeenColumn && $user->last_seen_at !== null) {
            $lastSeenAt = Carbon::parse($user->last_seen_at);

            if ($lastSeenAt->diffInSeconds() < 60) {
                $lastSeenState = 'recent';
            } else {
                $lastSeen = $lastSeenAt->diffForHumans();
                $lastSeenState = null;
            }
        }

        $role = $user->roles->first()?->name ?? 'gebruiker';

        $isLastAdmin = $user->hasRole('admin') && User::role('admin')->count() <= 1;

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
            'twoFactorEnabled' => $user->two_factor_confirmed_at !== null,
            'canDelete' => ! $isLastAdmin,
            'canManageRole' => ! $isLastAdmin || ! $user->hasRole('admin'),
        ];
    }

    /**
     * Build the role options for the admin selector.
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
