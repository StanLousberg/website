<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class UsersController extends Controller
{
    /**
     * Handle the incoming request.
     */
    public function __invoke(): Response
    {
        $hasLastSeenColumn = Schema::hasColumn('users', 'last_seen_at');

        $query = User::query()
            ->with('roles:name')
            ->select(['id', 'name', 'email', 'two_factor_confirmed_at']);

        if ($hasLastSeenColumn) {
            $query->addSelect('last_seen_at');
        }

        $users = $query
            ->get()
            ->sortBy(fn (User $user): string => sprintf(
                '%d-%010d',
                $user->hasRole('admin') ? 0 : 1,
                $user->id,
            ))
            ->values()
            ->map(function (User $user) use ($hasLastSeenColumn): array {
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

                return [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $role,
                    'roleKey' => Str::lower($role),
                    'lastSeen' => $lastSeen,
                    'lastSeenState' => $lastSeenState,
                    'twoFactorEnabled' => $user->two_factor_confirmed_at !== null,
                ];
            });

        return Inertia::render('admin/Users', [
            'users' => $users,
        ]);
    }
}
