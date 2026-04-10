<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    /**
     * Display the specified resource.
     */
    public function show(User $user): Response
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

        return Inertia::render('admin/User', [
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $role,
                'roleKey' => Str::lower($role),
                'lastSeen' => $lastSeen,
                'lastSeenState' => $lastSeenState,
                'twoFactorEnabled' => $user->two_factor_confirmed_at !== null,
            ],
        ]);
    }
}
