<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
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
                ->where('users.data.0.name', 'Alice Smith')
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
                ->where('user.name', $user->name)
                ->where('user.email', $user->email)
                ->has('roles')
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
        $this->post(route('admin.users.store'), [
            'name' => 'New User',
            'email' => 'new@example.com',
            'password' => $this->validPassword(),
            'password_confirmation' => $this->validPassword(),
            'role' => 'gebruiker',
        ])->assertRedirect(route('login'));
    }

    public function test_non_admin_cannot_create_users(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('admin.users.store'), [
                'name' => 'New User',
                'email' => 'new@example.com',
                'password' => $this->validPassword(),
                'password_confirmation' => $this->validPassword(),
                'role' => 'gebruiker',
            ])->assertForbidden();
    }

    public function test_admin_can_create_a_new_user(): void
    {
        $admin = $this->makeAdmin();

        $response = $this->actingAs($admin)
            ->post(route('admin.users.store'), [
                'name' => 'New User',
                'email' => 'new@example.com',
                'password' => $this->validPassword(),
                'password_confirmation' => $this->validPassword(),
                'role' => 'gebruiker',
            ]);

        $newUser = User::where('email', 'new@example.com')->firstOrFail();
        $response->assertRedirect(route('admin.users.show', $newUser));
        $this->assertSame('New User', $newUser->name);
        $this->assertCount(0, $newUser->roles);
    }

    public function test_admin_can_create_a_user_with_admin_role(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin)
            ->post(route('admin.users.store'), [
                'name' => 'Second Admin',
                'email' => 'admin2@example.com',
                'password' => $this->validPassword(),
                'password_confirmation' => $this->validPassword(),
                'role' => 'admin',
            ])->assertRedirect();

        $newAdmin = User::where('email', 'admin2@example.com')->firstOrFail();
        $this->assertTrue($newAdmin->hasRole('admin'));
    }

    public function test_store_requires_name(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin)
            ->post(route('admin.users.store'), [
                'name' => '',
                'email' => 'new@example.com',
                'password' => $this->validPassword(),
                'password_confirmation' => $this->validPassword(),
                'role' => 'gebruiker',
            ])->assertSessionHasErrors('name');
    }

    public function test_store_requires_unique_email(): void
    {
        $admin = $this->makeAdmin();
        User::factory()->create(['email' => 'existing@example.com']);

        $this->actingAs($admin)
            ->post(route('admin.users.store'), [
                'name' => 'New User',
                'email' => 'existing@example.com',
                'password' => $this->validPassword(),
                'password_confirmation' => $this->validPassword(),
                'role' => 'gebruiker',
            ])->assertSessionHasErrors('email');
    }

    public function test_store_requires_password_confirmation(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin)
            ->post(route('admin.users.store'), [
                'name' => 'New User',
                'email' => 'new@example.com',
                'password' => $this->validPassword(),
                'password_confirmation' => 'different-password',
                'role' => 'gebruiker',
            ])->assertSessionHasErrors('password');
    }

    // -------------------------------------------------------------------------
    // Update
    // -------------------------------------------------------------------------

    public function test_guests_cannot_update_users(): void
    {
        $user = User::factory()->create();

        $this->patch(route('admin.users.update', $user), [
            'name' => 'Updated',
            'email' => $user->email,
            'role' => 'gebruiker',
        ])->assertRedirect(route('login'));
    }

    public function test_non_admin_cannot_update_users(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();

        $this->actingAs($other)
            ->patch(route('admin.users.update', $user), [
                'name' => 'Updated',
                'email' => $user->email,
                'role' => 'gebruiker',
            ])->assertForbidden();
    }

    public function test_admin_can_update_user_name_and_email(): void
    {
        $admin = $this->makeAdmin();
        $user = User::factory()->create(['name' => 'Old Name', 'email' => 'old@example.com']);

        $this->actingAs($admin)
            ->patch(route('admin.users.update', $user), [
                'name' => 'New Name',
                'email' => 'new@example.com',
                'role' => 'gebruiker',
            ])->assertRedirect(route('admin.users.show', $user));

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
            ->patch(route('admin.users.update', $user), [
                'name' => $user->name,
                'email' => 'changed@example.com',
                'role' => 'gebruiker',
            ]);

        $this->assertNull($user->refresh()->email_verified_at);
    }

    public function test_admin_can_update_user_password(): void
    {
        $admin = $this->makeAdmin();
        $user = User::factory()->create();

        $this->actingAs($admin)
            ->patch(route('admin.users.update', $user), [
                'name' => $user->name,
                'email' => $user->email,
                'password' => $this->updatedValidPassword(),
                'password_confirmation' => $this->updatedValidPassword(),
                'role' => 'gebruiker',
            ])->assertRedirect(route('admin.users.show', $user));

        $this->assertTrue(Hash::check($this->updatedValidPassword(), $user->refresh()->password));
    }

    public function test_admin_cannot_create_a_user_with_a_weak_password(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin)
            ->post(route('admin.users.store'), [
                'name' => 'New User',
                'email' => 'new@example.com',
                'password' => 'password123',
                'password_confirmation' => 'password123',
                'role' => 'gebruiker',
            ])->assertSessionHasErrors('password');
    }

    public function test_admin_can_promote_user_to_admin(): void
    {
        $admin = $this->makeAdmin();
        $user = User::factory()->create();
        $this->assertFalse($user->hasRole('admin'));

        $this->actingAs($admin)
            ->patch(route('admin.users.update', $user), [
                'name' => $user->name,
                'email' => $user->email,
                'role' => 'admin',
            ])->assertRedirect(route('admin.users.show', $user));

        $this->assertTrue($user->refresh()->hasRole('admin'));
    }

    public function test_admin_can_demote_admin_to_gebruiker(): void
    {
        $admin1 = $this->makeAdmin();
        $admin2 = $this->makeAdmin();

        $this->actingAs($admin1)
            ->patch(route('admin.users.update', $admin2), [
                'name' => $admin2->name,
                'email' => $admin2->email,
                'role' => 'gebruiker',
            ])->assertRedirect(route('admin.users.show', $admin2));

        $this->assertFalse($admin2->refresh()->hasRole('admin'));
    }

    public function test_last_admin_cannot_be_demoted_to_gebruiker(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin)
            ->patch(route('admin.users.update', $admin), [
                'name' => $admin->name,
                'email' => $admin->email,
                'role' => 'gebruiker',
            ])
            ->assertForbidden();

        $this->assertTrue($admin->fresh()->hasRole('admin'));
    }

    public function test_update_requires_unique_email_ignoring_own(): void
    {
        $admin = $this->makeAdmin();
        $user = User::factory()->create(['email' => 'user@example.com']);
        User::factory()->create(['email' => 'taken@example.com']);

        // Keeping the same email should pass
        $this->actingAs($admin)
            ->patch(route('admin.users.update', $user), [
                'name' => $user->name,
                'email' => 'user@example.com',
                'role' => 'gebruiker',
            ])->assertSessionHasNoErrors();

        // Using another user's email should fail
        $this->actingAs($admin)
            ->patch(route('admin.users.update', $user), [
                'name' => $user->name,
                'email' => 'taken@example.com',
                'role' => 'gebruiker',
            ])->assertSessionHasErrors('email');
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
}
