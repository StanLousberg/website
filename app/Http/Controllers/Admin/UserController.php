<?php

namespace App\Http\Controllers\Admin;

use App\AdminNotificationEvent;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UserStoreRequest;
use App\Http\Requests\Admin\UserUpdateRequest;
use App\Models\AppSetting;
use App\Models\User;
use App\Services\EmailNotificationEventService;
use App\Services\TemplatedEmailService;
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
    public function __construct(
        private readonly EmailNotificationEventService $events,
        private readonly TemplatedEmailService $mail,
    ) {}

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

        $user->sendEmailVerificationNotification();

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

        $emailChanged = $user->wasChanged('email');
        $oldAdmin = $user->hasRole('admin');
        $oldRole = Str::lower($user->roles()->first()?->name ?? 'gebruiker');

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

        $user->refresh();
        $newAdmin = $user->hasRole('admin');

        if ($passwordChanged) {
            $this->mail->send($user, 'auth.password_changed_by_admin', $this->userVariables($user, $request->user()));
            $this->events->logAdminEvent(AdminNotificationEvent::UserPasswordChanged, $user, $request->user());
        }

        if ($emailChanged) {
            $this->mail->send($user, 'auth.email_changed_by_admin', $this->userVariables($user, $request->user()));
            $this->events->logAdminEvent(AdminNotificationEvent::UserEmailChanged, $user, $request->user());
        }

        if ($oldRole !== $role) {
            $this->mail->send($user, 'auth.role_changed', $this->userVariables($user, $request->user()));
        }

        if (! $oldAdmin && $newAdmin) {
            $this->events->logAdminEvent(AdminNotificationEvent::AdminRoleAssigned, $user, $request->user());
        }

        if ($oldAdmin && ! $newAdmin) {
            $this->events->logAdminEvent(AdminNotificationEvent::AdminRoleRemoved, $user, $request->user());
        }

        return to_route('admin.users.show', $user);
    }

    /**
     * Disable two-factor authentication for the specified user.
     */
    public function destroyTwoFactor(Request $request, User $user): RedirectResponse
    {
        $user->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ])->save();

        $this->mail->send($user, 'auth.two_factor_reset', $this->userVariables($user, $request->user()));
        $this->events->logAdminEvent(AdminNotificationEvent::UserTwoFactorReset, $user, $request->user());

        return to_route('admin.users.show', $user);
    }

    /**
     * Suspend the specified user.
     */
    public function suspend(Request $request, User $user): RedirectResponse
    {
        $this->ensureUserCanBeSuspended($request, $user);

        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:2000'],
            'suspended_until' => ['nullable', 'date', 'after:now'],
        ]);

        $user->forceFill([
            'suspended_at' => now(),
            'suspended_until' => $validated['suspended_until'] ?? null,
            'suspended_reason' => $validated['reason'] ?? null,
            'suspended_by_id' => $request->user()?->id,
        ])->save();

        DB::table('sessions')->where('user_id', $user->id)->delete();

        $this->mail->send($user, 'auth.account_suspended', [
            ...$this->userVariables($user, $request->user()),
            'reason' => $user->suspended_reason,
            'suspended_until' => $user->suspended_until?->toDateTimeString(),
        ]);
        $this->events->logAdminEvent(AdminNotificationEvent::UserSuspended, $user, $request->user(), [
            'reason' => $user->suspended_reason,
            'suspended_until' => $user->suspended_until?->toDateTimeString(),
        ]);

        return to_route('admin.users.show', $user)->with('success', trans('pages.admin_user.status.suspended'));
    }

    /**
     * Unsuspend the specified user.
     */
    public function unsuspend(Request $request, User $user): RedirectResponse
    {
        $user->forceFill([
            'suspended_at' => null,
            'suspended_until' => null,
            'suspended_reason' => null,
            'suspended_by_id' => null,
        ])->save();

        $this->mail->send($user, 'auth.account_unsuspended', $this->userVariables($user, $request->user()));
        $this->events->logAdminEvent(AdminNotificationEvent::UserUnsuspended, $user, $request->user());

        return to_route('admin.users.show', $user)->with('success', trans('pages.admin_user.status.unsuspended'));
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

        $variables = $this->userVariables($user, $request->user());
        $this->mail->send($user, 'auth.account_deleted', $variables);
        $this->events->logAdminEvent(AdminNotificationEvent::UserDeleted, $user, $request->user(), $variables);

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
     * @return array<string, string|null>
     */
    private function userVariables(User $user, ?User $actor = null): array
    {
        return [
            'app_name' => config('app.name'),
            'user_name' => $user->display_name,
            'user_email' => $user->email,
            'login_url' => route('login'),
            'support_email' => AppSetting::contactEmail(),
            'actor_name' => $actor?->display_name ?? 'Systeem',
            'reason' => $user->suspended_reason,
            'suspended_until' => $user->suspended_until?->toDateTimeString(),
        ];
    }

    private function ensureUserCanBeSuspended(Request $request, User $user): void
    {
        abort_if($request->user()?->is($user), 403);

        if (! $user->hasRole('admin') || $user->isSuspended()) {
            return;
        }

        $otherActiveAdminExists = User::role('admin')
            ->where('users.id', '!=', $user->id)
            ->where(fn ($query) => $query
                ->whereNull('suspended_at')
                ->orWhere(fn ($query) => $query->whereNotNull('suspended_until')->where('suspended_until', '<=', now()))
            )
            ->exists();

        abort_unless($otherActiveAdminExists, 403);
    }

    /**
     * Build the detail payload for a user.
     *
     * @return array<string, bool|int|string|null>
     */
    private function userPayload(User $user): array
    {
        $hasLastSeenColumn = Schema::hasColumn('users', 'last_seen_at');

        $user->loadMissing(['roles:name', 'suspendedBy:id,first_name,last_name,username,email']);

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
        $canSuspend = ! $user->isSuspended()
            && ! (request()->user()?->is($user) ?? false)
            && (! $user->hasRole('admin') || User::role('admin')
                ->where('users.id', '!=', $user->id)
                ->where(fn ($query) => $query
                    ->whereNull('suspended_at')
                    ->orWhere(fn ($query) => $query->whereNotNull('suspended_until')->where('suspended_until', '<=', now()))
                )
                ->exists());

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
            'canDelete' => ! $isLastAdmin,
            'canManageRole' => ! $isLastAdmin || ! $user->hasRole('admin'),
            'canSuspend' => $canSuspend,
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
