<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_from_the_admin_dashboard(): void
    {
        $this->get(route('admin.dashboard'))
            ->assertRedirect(route('login'));
    }

    public function test_authenticated_non_admin_users_cannot_visit_the_admin_dashboard(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('admin.dashboard'))
            ->assertForbidden()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Error')
                ->where('status', 403)
            );
    }

    public function test_admin_users_can_visit_the_admin_dashboard(): void
    {
        Role::findOrCreate('admin');

        $user = User::factory()->create();
        $user->assignRole('admin');

        $this->actingAs($user)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/Dashboard')
                ->where('auth.stage', 'admin')
                ->where('auth.can.accessAdmin', true)
            );
    }

    public function test_admin_users_can_visit_the_admin_users_page(): void
    {
        Role::findOrCreate('admin');

        $member = User::factory()->unverified()->create([
            'name' => 'Member User',
            'email' => 'member@example.com',
        ]);

        $admin = User::factory()->withTwoFactor()->create([
            'name' => 'Admin User',
            'email' => 'admin@example.com',
            'last_seen_at' => now(),
        ]);
        $admin->assignRole('admin');

        $this->actingAs($admin)
            ->get(route('admin.users'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/Users')
                ->where('auth.stage', 'admin')
                ->where('auth.can.accessAdmin', true)
                ->has('users', 2)
                ->where('users.0.id', $admin->id)
                ->where('users.0.name', 'Admin User')
                ->where('users.0.email', 'admin@example.com')
                ->where('users.0.role', 'admin')
                ->where('users.0.roleKey', 'admin')
                ->where('users.0.lastSeen', null)
                ->where('users.0.lastSeenState', 'recent')
                ->where('users.0.twoFactorEnabled', true)
                ->where('users.1.id', $member->id)
                ->where('users.1.name', 'Member User')
                ->where('users.1.email', 'member@example.com')
                ->where('users.1.role', 'gebruiker')
                ->where('users.1.roleKey', 'gebruiker')
                ->where('users.1.lastSeen', null)
                ->where('users.1.lastSeenState', 'never')
                ->where('users.1.twoFactorEnabled', false)
            );
    }

    public function test_authenticated_non_admin_users_cannot_visit_the_admin_users_page(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('admin.users'))
            ->assertForbidden()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Error')
                ->where('status', 403)
            );
    }

    public function test_admin_users_can_visit_an_admin_user_detail_page(): void
    {
        Role::findOrCreate('admin');

        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $member = User::factory()->create([
            'name' => 'Detail User',
            'email' => 'detail@example.com',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.users.show', $member))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/User')
                ->where('user.id', $member->id)
                ->where('user.name', 'Detail User')
                ->where('user.email', 'detail@example.com')
                ->where('user.role', 'gebruiker')
                ->where('user.roleKey', 'gebruiker')
            );
    }

    public function test_admin_users_receive_the_admin_navigation_flag(): void
    {
        Role::findOrCreate('admin');

        $user = User::factory()->create();
        $user->assignRole('admin');

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('auth.stage', 'admin')
                ->where('auth.can.accessAdmin', true)
            );
    }

    public function test_database_seeder_creates_an_admin_user(): void
    {
        $this->seed();

        $admin = User::query()->where('email', 'admin@example.com')->first();

        $this->assertNotNull($admin);
        $this->assertTrue($admin->hasRole('admin'));
    }
}
