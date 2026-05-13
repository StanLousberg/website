<?php

namespace Tests\Feature\Admin;

use App\Http\Middleware\EnsureUserIsNotSuspended;
use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class UsersTest extends TestCase
{
    use RefreshDatabase;

    private function makeAdmin(): User
    {
        Role::findOrCreate('admin');
        $user = User::factory()->create();
        $user->assignRole('admin');

        return $user;
    }

    // -------------------------------------------------------------------------
    // Index
    // -------------------------------------------------------------------------

    public function test_guests_are_redirected_from_admin_users_index(): void
    {
        $this->get(route('admin.users'))
            ->assertRedirect(route('login'));
    }

    public function test_non_admin_cannot_view_admin_users_index(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('admin.users'))
            ->assertForbidden();
    }

    public function test_admin_can_view_users_index(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin)
            ->get(route('admin.users'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/users/Index')
                ->has('users.data')
                ->has('roles')
                ->has('filters')
            );
    }

    public function test_users_index_can_be_searched_by_name(): void
    {
        $admin = $this->makeAdmin();
        User::factory()->create(['name' => 'Alice Smith']);
        User::factory()->create(['name' => 'Bob Jones']);

        $this->actingAs($admin)
            ->get(route('admin.users', ['search' => 'Alice']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('users.data', 1)
                ->where('users.data.0.displayName', 'Alice Smith')
                ->where('filters.search', 'Alice')
            );
    }

    public function test_users_index_can_be_searched_by_email(): void
    {
        $admin = $this->makeAdmin();
        User::factory()->create(['email' => 'alice@example.com']);
        User::factory()->create(['email' => 'bob@example.com']);

        $this->actingAs($admin)
            ->get(route('admin.users', ['search' => 'alice@example.com']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('users.data', 1)
                ->where('users.data.0.email', 'alice@example.com')
            );
    }

    public function test_users_index_can_be_filtered_by_admin_role(): void
    {
        $admin = $this->makeAdmin();
        User::factory()->create(['name' => 'Regular User']);

        $this->actingAs($admin)
            ->get(route('admin.users', ['role' => 'admin']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('users.data', 1)
                ->where('users.data.0.id', $admin->id)
            );
    }

    public function test_users_index_can_be_filtered_by_gebruiker_role(): void
    {
        $admin = $this->makeAdmin();
        $regular = User::factory()->create(['name' => 'Gewone Gebruiker']);

        $this->actingAs($admin)
            ->get(route('admin.users', ['role' => 'gebruiker']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('users.data', 1)
                ->where('users.data.0.id', $regular->id)
            );
    }

    public function test_users_index_can_be_filtered_by_two_factor_enabled(): void
    {
        $admin = $this->makeAdmin();
        $twoFactorUser = User::factory()->create();
        $twoFactorUser->forceFill(['two_factor_confirmed_at' => now()])->save();
        User::factory()->create();

        $this->actingAs($admin)
            ->get(route('admin.users', ['twoFactor' => 'enabled']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('users.data', 1)
                ->where('users.data.0.id', $twoFactorUser->id)
                ->where('users.data.0.twoFactorEnabled', true)
            );
    }

    public function test_users_index_can_be_filtered_by_two_factor_disabled(): void
    {
        $admin = $this->makeAdmin();
        $twoFactorUser = User::factory()->create();
        $twoFactorUser->forceFill(['two_factor_confirmed_at' => now()])->save();
        $normalUser = User::factory()->count(2)->create();

        $this->actingAs($admin)
            ->get(route('admin.users', ['twoFactor' => 'disabled']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('users.data', 3) // admin + 2 normal users
            );
    }

    public function test_users_index_can_be_filtered_by_active_status(): void
    {
        $admin = $this->makeAdmin();
        $activeUser = User::factory()->create(['name' => 'Active User']);
        User::factory()->create([
            'name' => 'Suspended User',
            'suspended_at' => now(),
        ]);

        $this->actingAs($admin)
            ->get(route('admin.users', ['status' => 'active']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('users.data', 2)
                ->where('filters.status', 'active')
                ->where('users.data.1.id', $activeUser->id)
                ->where('users.data.1.isSuspended', false)
            );
    }

    public function test_users_index_can_be_filtered_by_suspended_status(): void
    {
        $admin = $this->makeAdmin();
        User::factory()->create();
        $suspendedUser = User::factory()->create([
            'suspended_at' => now(),
        ]);

        $this->actingAs($admin)
            ->get(route('admin.users', ['status' => 'suspended']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('users.data', 1)
                ->where('filters.status', 'suspended')
                ->where('users.data.0.id', $suspendedUser->id)
                ->where('users.data.0.isSuspended', true)
            );
    }

    // -------------------------------------------------------------------------
    // Show
    // -------------------------------------------------------------------------

    public function test_guests_are_redirected_from_admin_user_show(): void
    {
        $user = User::factory()->create();

        $this->get(route('admin.users.show', $user))
            ->assertRedirect(route('login'));
    }

    public function test_non_admin_cannot_view_user_detail(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();

        $this->actingAs($other)
            ->get(route('admin.users.show', $user))
            ->assertForbidden();
    }

    public function test_admin_can_view_user_detail_page(): void
    {
        $admin = $this->makeAdmin();
        $user = User::factory()->create();

        $this->actingAs($admin)
            ->get(route('admin.users.show', $user))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/users/Show')
                ->where('user.id', $user->id)
                ->where('user.displayName', $user->display_name)
                ->where('user.email', $user->email)
                ->where('user.isSuspended', false)
                ->has('roles')
            );
    }

    public function test_user_detail_contains_suspension_status_props(): void
    {
        $admin = $this->makeAdmin();
        $user = User::factory()->create([
            'suspended_at' => now(),
            'suspended_until' => now()->addDay(),
            'suspended_reason' => 'Policy review',
            'suspended_by_id' => $admin->id,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.users.show', $user))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('user.isSuspended', true)
                ->where('user.suspendedReason', 'Policy review')
                ->where('user.suspendedByName', $admin->display_name)
                ->has('user.suspendedAt')
                ->has('user.suspendedUntil')
            );
    }

    public function test_user_detail_shows_can_delete_false_for_last_admin(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin)
            ->get(route('admin.users.show', $admin))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('user.canDelete', false)
                ->where('user.canManageRole', false)
            );
    }

    public function test_user_detail_shows_can_delete_true_when_multiple_admins(): void
    {
        $admin1 = $this->makeAdmin();
        $admin2 = $this->makeAdmin();

        $this->actingAs($admin1)
            ->get(route('admin.users.show', $admin2))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('user.canDelete', true)
                ->where('user.canManageRole', true)
            );
    }

    // -------------------------------------------------------------------------
    // Store
    // -------------------------------------------------------------------------

    public function test_guests_cannot_create_users(): void
    {
        $this->post(route('admin.users.store'), $this->newUserPayload())->assertRedirect(route('login'));
    }

    public function test_non_admin_cannot_create_users(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('admin.users.store'), $this->newUserPayload())->assertForbidden();
    }

    public function test_admin_can_create_a_new_user(): void
    {
        Notification::fake();
        $admin = $this->makeAdmin();

        $response = $this->actingAs($admin)
            ->post(route('admin.users.store'), $this->newUserPayload());

        $newUser = User::where('email', 'new@example.com')->firstOrFail();
        $response->assertRedirect(route('admin.users.show', $newUser));
        $this->assertSame('New User', $newUser->name);
        $this->assertSame('new-user', $newUser->username);
        $this->assertCount(0, $newUser->roles);
        Notification::assertSentTo($newUser, VerifyEmail::class);
    }

    public function test_admin_can_create_a_user_with_admin_role(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin)
            ->post(route('admin.users.store'), $this->newUserPayload([
                'first_name' => 'Second',
                'last_name' => 'Admin',
                'username' => 'second-admin',
                'email' => 'admin2@example.com',
                'role' => 'admin',
            ]))->assertRedirect();

        $newAdmin = User::where('email', 'admin2@example.com')->firstOrFail();
        $this->assertTrue($newAdmin->hasRole('admin'));
    }

    public function test_admin_can_create_admin_with_only_first_name(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin)
            ->post(route('admin.users.store'), $this->newUserPayload([
                'first_name' => 'Admin',
                'last_name' => '',
                'username' => 'admin-only',
                'email' => 'admin-only@example.com',
                'role' => 'admin',
            ]))
            ->assertRedirect();

        $newAdmin = User::where('email', 'admin-only@example.com')->firstOrFail();
        $this->assertSame('Admin', $newAdmin->name);
        $this->assertTrue($newAdmin->hasRole('admin'));
    }

    public function test_regular_user_still_requires_last_name(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin)
            ->post(route('admin.users.store'), $this->newUserPayload([
                'last_name' => '',
                'role' => 'gebruiker',
            ]))
            ->assertSessionHasErrors('last_name');
    }

    public function test_store_requires_first_name(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin)
            ->post(route('admin.users.store'), $this->newUserPayload([
                'first_name' => '',
            ]))->assertSessionHasErrors('first_name');
    }

    public function test_store_requires_unique_email(): void
    {
        $admin = $this->makeAdmin();
        User::factory()->create(['email' => 'existing@example.com']);

        $this->actingAs($admin)
            ->post(route('admin.users.store'), $this->newUserPayload([
                'email' => 'existing@example.com',
            ]))->assertSessionHasErrors('email');
    }

    public function test_store_requires_password_confirmation(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin)
            ->post(route('admin.users.store'), $this->newUserPayload([
                'password_confirmation' => 'different-password',
            ]))->assertSessionHasErrors('password');
    }

    // -------------------------------------------------------------------------
    // Update
    // -------------------------------------------------------------------------

    public function test_guests_cannot_update_users(): void
    {
        $user = User::factory()->create();

        $this->patch(route('admin.users.update', $user), $this->existingUserPayload($user, [
            'first_name' => 'Updated',
        ]))->assertRedirect(route('login'));
    }

    public function test_non_admin_cannot_update_users(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();

        $this->actingAs($other)
            ->patch(route('admin.users.update', $user), $this->existingUserPayload($user, [
                'first_name' => 'Updated',
            ]))->assertForbidden();
    }

    public function test_admin_can_update_user_name_and_email(): void
    {
        $admin = $this->makeAdmin();
        $user = User::factory()->create(['name' => 'Old Name', 'email' => 'old@example.com']);

        $this->actingAs($admin)
            ->patch(route('admin.users.update', $user), $this->existingUserPayload($user, [
                'first_name' => 'New',
                'last_name' => 'Name',
                'username' => 'new-name',
                'email' => 'new@example.com',
            ]))->assertRedirect(route('admin.users.show', $user));

        $user->refresh();
        $this->assertSame('New Name', $user->name);
        $this->assertSame('new@example.com', $user->email);
    }

    public function test_updating_email_clears_email_verified_at(): void
    {
        $admin = $this->makeAdmin();
        $user = User::factory()->create();
        $this->assertNotNull($user->email_verified_at);

        $this->actingAs($admin)
            ->patch(route('admin.users.update', $user), $this->existingUserPayload($user, [
                'email' => 'changed@example.com',
            ]));

        $this->assertNull($user->refresh()->email_verified_at);
    }

    public function test_admin_can_update_user_password(): void
    {
        $admin = $this->makeAdmin();
        $user = User::factory()->create();

        $this->actingAs($admin)
            ->patch(route('admin.users.update', $user), $this->existingUserPayload($user, [
                'password' => $this->updatedValidPassword(),
                'password_confirmation' => $this->updatedValidPassword(),
            ]))->assertRedirect(route('admin.users.show', $user));

        $this->assertTrue(Hash::check($this->updatedValidPassword(), $user->refresh()->password));
    }

    public function test_admin_cannot_create_a_user_with_a_weak_password(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin)
            ->post(route('admin.users.store'), $this->newUserPayload([
                'password' => 'password123',
                'password_confirmation' => 'password123',
            ]))->assertSessionHasErrors('password');
    }

    public function test_admin_can_promote_user_to_admin(): void
    {
        $admin = $this->makeAdmin();
        $user = User::factory()->create();
        $this->assertFalse($user->hasRole('admin'));

        $this->actingAs($admin)
            ->patch(route('admin.users.update', $user), $this->existingUserPayload($user, [
                'role' => 'admin',
            ]))->assertRedirect(route('admin.users.show', $user));

        $this->assertTrue($user->refresh()->hasRole('admin'));
    }

    public function test_admin_can_demote_admin_to_gebruiker(): void
    {
        $admin1 = $this->makeAdmin();
        $admin2 = $this->makeAdmin();

        $this->actingAs($admin1)
            ->patch(route('admin.users.update', $admin2), $this->existingUserPayload($admin2, [
                'role' => 'gebruiker',
            ]))->assertRedirect(route('admin.users.show', $admin2));

        $this->assertFalse($admin2->refresh()->hasRole('admin'));
    }

    public function test_last_admin_cannot_be_demoted_to_gebruiker(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin)
            ->patch(route('admin.users.update', $admin), $this->existingUserPayload($admin, [
                'role' => 'gebruiker',
            ]))
            ->assertForbidden();

        $this->assertTrue($admin->fresh()->hasRole('admin'));
    }

    public function test_last_admin_can_be_updated_without_posting_visible_role_select(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin)
            ->patch(route('admin.users.update', $admin), [
                'first_name' => 'Admin',
                'last_name' => '',
                'username' => $admin->username,
                'email' => $admin->email,
                'role' => 'admin',
            ])
            ->assertRedirect(route('admin.users.show', $admin));

        $this->assertSame('Admin', $admin->refresh()->name);
        $this->assertTrue($admin->hasRole('admin'));
    }

    public function test_update_requires_unique_email_ignoring_own(): void
    {
        $admin = $this->makeAdmin();
        $user = User::factory()->create(['email' => 'user@example.com']);
        User::factory()->create(['email' => 'taken@example.com']);

        // Keeping the same email should pass
        $this->actingAs($admin)
            ->patch(route('admin.users.update', $user), $this->existingUserPayload($user, [
                'email' => 'user@example.com',
            ]))->assertSessionHasNoErrors();

        // Using another user's email should fail
        $this->actingAs($admin)
            ->patch(route('admin.users.update', $user), $this->existingUserPayload($user, [
                'email' => 'taken@example.com',
            ]))->assertSessionHasErrors('email');
    }

    // -------------------------------------------------------------------------
    // Suspension
    // -------------------------------------------------------------------------

    public function test_guests_cannot_suspend_users(): void
    {
        $user = User::factory()->create();

        $this->patch(route('admin.users.suspend', $user))
            ->assertRedirect(route('login'));
    }

    public function test_non_admin_cannot_suspend_users(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();

        $this->actingAs($other)
            ->patch(route('admin.users.suspend', $user))
            ->assertForbidden();
    }

    public function test_admin_can_suspend_a_regular_user(): void
    {
        $admin = $this->makeAdmin();
        $user = User::factory()->create();

        $this->actingAs($admin)
            ->patch(route('admin.users.suspend', $user), [
                'reason' => 'Terms violation',
                'suspended_until' => now()->addDay()->format('Y-m-d H:i:s'),
            ])
            ->assertRedirect(route('admin.users.show', $user));

        $user->refresh();
        $this->assertTrue($user->isSuspended());
        $this->assertSame('Terms violation', $user->suspended_reason);
        $this->assertSame($admin->id, $user->suspended_by_id);
        $this->assertNotNull($user->suspended_until);
    }

    public function test_suspended_user_cannot_login(): void
    {
        $user = User::factory()->create([
            'suspended_at' => now(),
        ]);

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => $this->validPassword(),
        ])->assertSessionHasErrors([
            'email' => trans('auth.suspended'),
        ]);

        $this->assertGuest();
    }

    public function test_authenticated_suspended_user_is_logged_out_by_middleware(): void
    {
        $user = User::factory()->create([
            'suspended_at' => now(),
        ]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('status', trans('auth.suspended'));

        $this->assertGuest();
    }

    public function test_admin_can_unsuspend_user(): void
    {
        $admin = $this->makeAdmin();
        $user = User::factory()->create([
            'suspended_at' => now(),
            'suspended_until' => now()->addDay(),
            'suspended_reason' => 'Review',
            'suspended_by_id' => $admin->id,
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.users.unsuspend', $user))
            ->assertRedirect(route('admin.users.show', $user));

        $user->refresh();
        $this->assertFalse($user->isSuspended());
        $this->assertNull($user->suspended_at);
        $this->assertNull($user->suspended_until);
        $this->assertNull($user->suspended_reason);
        $this->assertNull($user->suspended_by_id);
    }

    public function test_admin_cannot_suspend_themselves(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin)
            ->patch(route('admin.users.suspend', $admin))
            ->assertForbidden();

        $this->assertFalse($admin->refresh()->isSuspended());
    }

    public function test_last_active_admin_cannot_be_suspended(): void
    {
        $targetAdmin = $this->makeAdmin();
        $suspendedAdmin = $this->makeAdmin();
        $suspendedAdmin->forceFill(['suspended_at' => now()])->save();

        $this->withoutMiddleware(EnsureUserIsNotSuspended::class);

        $this->actingAs($suspendedAdmin)
            ->patch(route('admin.users.suspend', $targetAdmin))
            ->assertForbidden();

        $this->assertFalse($targetAdmin->refresh()->isSuspended());
    }

    public function test_suspending_user_removes_existing_sessions(): void
    {
        $admin = $this->makeAdmin();
        $user = User::factory()->create();

        DB::table('sessions')->insert([
            'id' => 'managed-user-session',
            'user_id' => $user->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'PHPUnit',
            'payload' => 'payload',
            'last_activity' => now()->timestamp,
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.users.suspend', $user))
            ->assertRedirect(route('admin.users.show', $user));

        $this->assertDatabaseMissing('sessions', [
            'id' => 'managed-user-session',
        ]);
    }

    // -------------------------------------------------------------------------
    // Destroy
    // -------------------------------------------------------------------------

    public function test_guests_cannot_delete_users(): void
    {
        $user = User::factory()->create();

        $this->delete(route('admin.users.destroy', $user))
            ->assertRedirect(route('login'));
    }

    public function test_non_admin_cannot_delete_users(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();

        $this->actingAs($other)
            ->delete(route('admin.users.destroy', $user))
            ->assertForbidden();
    }

    public function test_admin_can_delete_a_regular_user(): void
    {
        $admin = $this->makeAdmin();
        $user = User::factory()->create();

        $this->actingAs($admin)
            ->delete(route('admin.users.destroy', $user))
            ->assertRedirect(route('admin.users'));

        $this->assertNull($user->fresh());
    }

    public function test_last_admin_cannot_be_deleted(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin)
            ->delete(route('admin.users.destroy', $admin))
            ->assertForbidden();

        $this->assertNotNull($admin->fresh());
    }

    public function test_admin_can_be_deleted_when_another_admin_exists(): void
    {
        $admin1 = $this->makeAdmin();
        $admin2 = $this->makeAdmin();

        $this->actingAs($admin1)
            ->delete(route('admin.users.destroy', $admin2))
            ->assertRedirect(route('admin.users'));

        $this->assertNull($admin2->fresh());
    }

    public function test_admin_deleting_their_own_account_is_logged_out_and_redirected_to_login(): void
    {
        $admin1 = $this->makeAdmin();
        $admin2 = $this->makeAdmin();

        $response = $this->actingAs($admin2)
            ->delete(route('admin.users.destroy', $admin2));

        $this->assertGuest();
        $response->assertRedirect(route('login'));
    }

    // -------------------------------------------------------------------------
    // Destroy Two Factor
    // -------------------------------------------------------------------------

    public function test_guests_cannot_disable_two_factor_for_a_user(): void
    {
        $user = User::factory()->create();
        $user->forceFill(['two_factor_confirmed_at' => now()])->save();

        $this->delete(route('admin.users.two-factor.destroy', $user))
            ->assertRedirect(route('login'));
    }

    public function test_non_admin_cannot_disable_two_factor_for_a_user(): void
    {
        $user = User::factory()->create();
        $user->forceFill(['two_factor_confirmed_at' => now()])->save();
        $other = User::factory()->create();

        $this->actingAs($other)
            ->delete(route('admin.users.two-factor.destroy', $user))
            ->assertForbidden();
    }

    public function test_admin_can_disable_two_factor_for_a_user(): void
    {
        $admin = $this->makeAdmin();
        $user = User::factory()->create();
        $user->forceFill([
            'two_factor_secret' => encrypt('secret'),
            'two_factor_recovery_codes' => encrypt(json_encode(['code1'])),
            'two_factor_confirmed_at' => now(),
        ])->save();

        $this->actingAs($admin)
            ->delete(route('admin.users.two-factor.destroy', $user))
            ->assertRedirect(route('admin.users.show', $user));

        $user->refresh();
        $this->assertNull($user->two_factor_secret);
        $this->assertNull($user->two_factor_recovery_codes);
        $this->assertNull($user->two_factor_confirmed_at);
    }

    /**
     * @return array<string, string>
     */
    private function newUserPayload(array $overrides = []): array
    {
        return array_merge([
            'first_name' => 'New',
            'last_name' => 'User',
            'username' => 'new-user',
            'email' => 'new@example.com',
            'password' => $this->validPassword(),
            'password_confirmation' => $this->validPassword(),
            'role' => 'gebruiker',
        ], $overrides);
    }

    /**
     * @return array<string, string>
     */
    private function existingUserPayload(User $user, array $overrides = []): array
    {
        return array_merge([
            'first_name' => $user->first_name,
            'last_name' => $user->last_name ?? '',
            'username' => $user->username,
            'email' => $user->email,
            'role' => 'gebruiker',
        ], $overrides);
    }
}
