<?php

namespace Tests\Feature;

use App\Models\EmailTemplate;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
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
                ->has('userStats.totalUsers')
                ->has('userStats.activeUsers')
                ->has('userStats.twoFactorPercentage')
                ->has('userStats.newUsersLastWeek')
                ->has('userStats.usersByLocale')
                ->has('userStats.userGrowthChart.labels')
                ->has('userStats.userGrowthChart.totalUsers')
                ->has('userStats.userGrowthChart.activeUsers')
                ->has('userStats.userGrowthChart.newUsers')
            );
    }

    public function test_guests_are_redirected_from_the_admin_emails_page(): void
    {
        $this->get(route('admin.emails'))
            ->assertRedirect(route('login'));
    }

    public function test_authenticated_non_admin_users_cannot_visit_the_admin_emails_page(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('admin.emails'))
            ->assertForbidden()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Error')
                ->where('status', 403)
            );
    }

    public function test_admin_users_can_visit_the_admin_emails_page(): void
    {
        Role::findOrCreate('admin');

        $user = User::factory()->create();
        $user->assignRole('admin');

        $this->actingAs($user)
            ->get(route('admin.emails'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/emails/Index')
                ->where('auth.stage', 'admin')
                ->where('auth.can.accessAdmin', true)
                ->has('templates.data', 2)
                ->where('availableCategories', ['account'])
                ->where('templates.data.0.key', 'auth.email_verification')
                ->where('templates.data.1.key', 'auth.password_reset')
                ->where('filters.search', '')
                ->where('filters.category', '')
            );

        $this->assertDatabaseHas('email_templates', [
            'key' => 'auth.password_reset',
            'notification_class' => 'Illuminate\\Auth\\Notifications\\ResetPassword',
            'trigger_route' => 'password.email',
        ]);

        $this->assertDatabaseHas('email_templates', [
            'key' => 'auth.email_verification',
            'notification_class' => 'Illuminate\\Auth\\Notifications\\VerifyEmail',
            'trigger_route' => 'verification.send',
        ]);
    }

    public function test_admin_email_filters_only_include_available_categories_for_the_current_search(): void
    {
        Role::findOrCreate('admin');

        EmailTemplate::query()->create([
            'key' => 'system.weekly_report',
            'name' => 'Weekly report',
            'subject' => 'Weekly report ready',
            'category' => 'system',
            'notification_class' => 'App\\Notifications\\WeeklyReportNotification',
            'trigger_route' => 'reports.weekly',
            'enabled' => true,
        ]);

        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $this->actingAs($admin)
            ->get(route('admin.emails', ['search' => 'weekly']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/emails/Index')
                ->where('availableCategories', ['system'])
                ->where('filters.search', 'weekly')
                ->where('filters.category', '')
                ->has('templates.data', 1)
                ->where('templates.data.0.key', 'system.weekly_report')
            );
    }

    public function test_guests_are_redirected_from_the_admin_email_template_detail_page(): void
    {
        $template = EmailTemplate::query()->create([
            'key' => 'system.test_email',
            'name' => 'Test e-mail',
            'subject' => 'Test onderwerp',
            'category' => 'system',
            'notification_class' => 'App\\Notifications\\TestNotification',
            'trigger_route' => 'test.route',
            'enabled' => true,
        ]);

        $this->get(route('admin.emails.show', $template))
            ->assertRedirect(route('login'));
    }

    public function test_authenticated_non_admin_users_cannot_visit_the_admin_email_template_detail_page(): void
    {
        $template = EmailTemplate::query()->create([
            'key' => 'system.test_email',
            'name' => 'Test e-mail',
            'subject' => 'Test onderwerp',
            'category' => 'system',
            'notification_class' => 'App\\Notifications\\TestNotification',
            'trigger_route' => 'test.route',
            'enabled' => true,
        ]);

        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('admin.emails.show', $template))
            ->assertForbidden()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Error')
                ->where('status', 403)
            );
    }

    public function test_admin_users_can_visit_the_admin_email_template_detail_page(): void
    {
        Role::findOrCreate('admin');

        $template = EmailTemplate::query()->create([
            'key' => 'system.test_email',
            'name' => 'Test e-mail',
            'subject' => 'Test onderwerp',
            'category' => 'system',
            'notification_class' => 'App\\Notifications\\TestNotification',
            'trigger_route' => 'test.route',
            'enabled' => true,
        ]);

        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $this->actingAs($admin)
            ->get(route('admin.emails.show', $template))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/emails/Show')
                ->where('template.id', $template->id)
                ->where('template.key', 'system.test_email')
                ->where('template.name', 'Test e-mail')
                ->where('template.subject', 'Test onderwerp')
                ->where('template.category', 'system')
                ->where('template.notificationClass', 'App\\Notifications\\TestNotification')
                ->where('template.enabled', true)
                ->where('template.createdAtIso', $template->created_at?->toIso8601String())
                ->where('template.updatedAtIso', $template->updated_at?->toIso8601String())
            );
    }

    public function test_admin_dashboard_returns_correct_user_stats(): void
    {
        Role::findOrCreate('admin');

        $admin = User::factory()->create(['last_seen_at' => now(), 'locale' => 'en', 'created_at' => now()->subDays(30)]);
        $admin->assignRole('admin');

        User::factory()->withTwoFactor()->create(['last_seen_at' => now()->subDays(10), 'locale' => 'nl', 'created_at' => now()->subDays(20)]);
        User::factory()->create(['last_seen_at' => now()->subDays(60), 'locale' => 'en', 'created_at' => now()->subDays(60)]);
        User::factory()->create(['created_at' => now()->subDays(3), 'locale' => null]);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/Dashboard')
                ->where('userStats.totalUsers', 4)
                ->where('userStats.activeUsers', 2)
                ->where('userStats.twoFactorPercentage', 25)
                ->where('userStats.newUsersLastWeek', 1)
                ->where('userStats.usersByLocale.en', 2)
                ->where('userStats.usersByLocale.nl', 1)
                ->where('userStats.usersByLocale.unknown', 1)
                ->has('userStats.userGrowthChart.labels', 8)
                ->has('userStats.userGrowthChart.totalUsers', 8)
                ->has('userStats.userGrowthChart.activeUsers', 8)
                ->has('userStats.userGrowthChart.newUsers', 8)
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
                ->component('admin/users/Index')
                ->where('auth.stage', 'admin')
                ->where('auth.can.accessAdmin', true)
                ->has('users.data', 2)
                ->where('users.data.0.id', $admin->id)
                ->where('users.data.0.displayName', 'Admin User')
                ->where('users.data.0.email', 'admin@example.com')
                ->where('users.data.0.role', 'admin')
                ->where('users.data.0.roleKey', 'admin')
                ->where('users.data.0.lastSeen', null)
                ->where('users.data.0.lastSeenState', 'recent')
                ->where('users.data.0.twoFactorEnabled', true)
                ->where('users.data.1.id', $member->id)
                ->where('users.data.1.displayName', 'Member User')
                ->where('users.data.1.email', 'member@example.com')
                ->where('users.data.1.role', 'gebruiker')
                ->where('users.data.1.roleKey', 'gebruiker')
                ->where('users.data.1.lastSeen', null)
                ->where('users.data.1.lastSeenState', 'never')
                ->where('users.data.1.twoFactorEnabled', false)
                ->has('roles')
                ->has('filters')
            );
    }

    public function test_admin_can_search_users_by_name(): void
    {
        Role::findOrCreate('admin');

        $admin = User::factory()->create(['name' => 'Admin User']);
        $admin->assignRole('admin');

        User::factory()->create(['name' => 'John Doe', 'email' => 'john@example.com']);
        User::factory()->create(['name' => 'Jane Smith', 'email' => 'jane@example.com']);

        $this->actingAs($admin)
            ->get(route('admin.users', ['search' => 'John']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('users.data', 1)
                ->where('users.data.0.displayName', 'John Doe')
                ->where('filters.search', 'John')
            );
    }

    public function test_admin_can_search_users_by_email(): void
    {
        Role::findOrCreate('admin');

        $admin = User::factory()->create();
        $admin->assignRole('admin');

        User::factory()->create(['name' => 'John Doe', 'email' => 'john@example.com']);
        User::factory()->create(['name' => 'Jane Smith', 'email' => 'jane@example.com']);

        $this->actingAs($admin)
            ->get(route('admin.users', ['search' => 'jane@']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('users.data', 1)
                ->where('users.data.0.email', 'jane@example.com')
            );
    }

    public function test_admin_can_filter_users_by_role(): void
    {
        Role::findOrCreate('admin');

        $admin = User::factory()->create();
        $admin->assignRole('admin');

        User::factory()->create(['email' => 'member@example.com']);

        $this->actingAs($admin)
            ->get(route('admin.users', ['role' => 'admin']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('users.data', 1)
                ->where('users.data.0.roleKey', 'admin')
                ->where('filters.role', 'admin')
            );
    }

    public function test_admin_can_filter_users_with_no_role(): void
    {
        Role::findOrCreate('admin');

        $admin = User::factory()->create();
        $admin->assignRole('admin');

        User::factory()->create(['email' => 'member@example.com']);

        $this->actingAs($admin)
            ->get(route('admin.users', ['role' => 'gebruiker']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('users.data', 1)
                ->where('users.data.0.roleKey', 'gebruiker')
            );
    }

    public function test_admin_can_filter_users_by_two_factor_status(): void
    {
        Role::findOrCreate('admin');

        $admin = User::factory()->create();
        $admin->assignRole('admin');

        User::factory()->withTwoFactor()->create(['email' => 'secure@example.com']);
        User::factory()->create(['email' => 'plain@example.com']);

        $this->actingAs($admin)
            ->get(route('admin.users', ['twoFactor' => 'enabled']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('users.data', 1)
                ->where('users.data.0.twoFactorEnabled', true)
                ->where('filters.twoFactor', 'enabled')
            );
    }

    public function test_admin_users_page_returns_empty_list_when_no_matches(): void
    {
        Role::findOrCreate('admin');

        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $this->actingAs($admin)
            ->get(route('admin.users', ['search' => 'nonexistent-xyz-user']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('users.data', 0)
            );
    }

    public function test_admin_can_store_a_new_user(): void
    {
        Role::findOrCreate('admin');

        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $this->actingAs($admin)
            ->post(route('admin.users.store'), [
                'first_name' => 'New',
                'last_name' => 'User',
                'username' => 'new-user',
                'email' => 'newuser@example.com',
                'role' => 'gebruiker',
                'password' => $this->validPassword(),
                'password_confirmation' => $this->validPassword(),
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('users', [
            'name' => 'New User',
            'first_name' => 'New',
            'last_name' => 'User',
            'username' => 'new-user',
            'email' => 'newuser@example.com',
        ]);
    }

    public function test_admin_can_store_a_new_user_with_a_role(): void
    {
        Role::findOrCreate('admin');

        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $this->actingAs($admin)
            ->post(route('admin.users.store'), [
                'first_name' => 'New',
                'last_name' => 'Admin',
                'username' => 'new-admin',
                'email' => 'newadmin@example.com',
                'role' => 'admin',
                'password' => $this->validPassword(),
                'password_confirmation' => $this->validPassword(),
            ])
            ->assertRedirect();

        $newUser = User::query()->where('email', 'newadmin@example.com')->firstOrFail();
        $this->assertTrue($newUser->hasRole('admin'));
    }

    public function test_admin_cannot_store_user_with_duplicate_email(): void
    {
        Role::findOrCreate('admin');

        $admin = User::factory()->create();
        $admin->assignRole('admin');

        User::factory()->create(['email' => 'taken@example.com']);

        $this->actingAs($admin)
            ->post(route('admin.users.store'), [
                'first_name' => 'Duplicate',
                'last_name' => 'User',
                'username' => 'duplicate-user',
                'email' => 'taken@example.com',
                'role' => 'gebruiker',
                'password' => $this->validPassword(),
                'password_confirmation' => $this->validPassword(),
            ])
            ->assertSessionHasErrors('email');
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
        Role::findOrCreate('editor');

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
                ->component('admin/users/Show')
                ->where('user.id', $member->id)
                ->where('user.displayName', 'Detail User')
                ->where('user.email', 'detail@example.com')
                ->where('user.role', 'gebruiker')
                ->where('user.roleKey', 'gebruiker')
                ->has('roles', 3)
                ->where('roles.0.key', 'gebruiker')
                ->where('roles.1.key', 'admin')
                ->where('roles.2.key', 'editor')
            );
    }

    public function test_admin_users_can_update_a_managed_user(): void
    {
        Role::findOrCreate('admin');
        Role::findOrCreate('editor');

        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $member = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.users.update', $member), [
                'first_name' => 'Updated',
                'last_name' => 'User',
                'username' => 'updated-user',
                'email' => 'updated@example.com',
                'role' => 'editor',
                'password' => $this->updatedValidPassword(),
                'password_confirmation' => $this->updatedValidPassword(),
            ])
            ->assertRedirect(route('admin.users.show', $member));

        $member->refresh();

        $this->assertSame('Updated User', $member->name);
        $this->assertSame('updated@example.com', $member->email);
        $this->assertNull($member->email_verified_at);
        $this->assertTrue($member->hasRole('editor'));
        $this->assertTrue(password_verify($this->updatedValidPassword(), $member->password));
    }

    public function test_changing_a_managed_users_password_invalidates_their_sessions(): void
    {
        Role::findOrCreate('admin');

        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $member = User::factory()->create();

        DB::table('sessions')->insert([
            'id' => 'test-session-id',
            'user_id' => $member->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'test',
            'payload' => '',
            'last_activity' => now()->timestamp,
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.users.update', $member), [
                'first_name' => $member->first_name,
                'last_name' => $member->last_name,
                'username' => $member->username,
                'email' => $member->email,
                'role' => 'gebruiker',
                'password' => $this->updatedValidPassword(),
                'password_confirmation' => $this->updatedValidPassword(),
            ])
            ->assertRedirect(route('admin.users.show', $member));

        $this->assertDatabaseMissing('sessions', [
            'user_id' => $member->id,
        ]);
    }

    public function test_updating_a_managed_user_without_password_preserves_their_sessions(): void
    {
        Role::findOrCreate('admin');

        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $member = User::factory()->create();

        DB::table('sessions')->insert([
            'id' => 'test-session-id',
            'user_id' => $member->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'test',
            'payload' => '',
            'last_activity' => now()->timestamp,
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.users.update', $member), [
                'first_name' => $member->first_name,
                'last_name' => $member->last_name,
                'username' => $member->username,
                'email' => $member->email,
                'role' => 'gebruiker',
            ])
            ->assertRedirect(route('admin.users.show', $member));

        $this->assertDatabaseHas('sessions', [
            'user_id' => $member->id,
        ]);
    }

    public function test_admin_users_can_disable_two_factor_for_a_managed_user(): void
    {
        Role::findOrCreate('admin');

        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $member = User::factory()->withTwoFactor()->create();

        $this->actingAs($admin)
            ->delete(route('admin.users.two-factor.destroy', $member))
            ->assertRedirect(route('admin.users.show', $member));

        $member->refresh();

        $this->assertNull($member->two_factor_secret);
        $this->assertNull($member->two_factor_recovery_codes);
        $this->assertNull($member->two_factor_confirmed_at);
    }

    public function test_admin_users_can_delete_a_managed_user(): void
    {
        Role::findOrCreate('admin');

        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $member = User::factory()->create();

        $this->actingAs($admin)
            ->delete(route('admin.users.destroy', $member))
            ->assertRedirect(route('admin.users'));

        $this->assertDatabaseMissing('users', [
            'id' => $member->id,
        ]);
    }

    public function test_last_admin_cannot_be_deleted(): void
    {
        Role::findOrCreate('admin');

        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $this->actingAs($admin)
            ->delete(route('admin.users.destroy', $admin))
            ->assertForbidden();

        $this->assertDatabaseHas('users', [
            'id' => $admin->id,
        ]);
    }

    public function test_admin_can_be_deleted_when_another_admin_exists(): void
    {
        Role::findOrCreate('admin');

        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $secondAdmin = User::factory()->create();
        $secondAdmin->assignRole('admin');

        $this->actingAs($admin)
            ->delete(route('admin.users.destroy', $secondAdmin))
            ->assertRedirect(route('admin.users'));

        $this->assertDatabaseMissing('users', [
            'id' => $secondAdmin->id,
        ]);
    }

    public function test_last_admin_detail_page_shows_can_delete_as_false(): void
    {
        Role::findOrCreate('admin');

        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $this->actingAs($admin)
            ->get(route('admin.users.show', $admin))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('user.canDelete', false)
            );
    }

    public function test_user_detail_page_shows_can_delete_as_true_when_not_last_admin(): void
    {
        Role::findOrCreate('admin');

        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $secondAdmin = User::factory()->create();
        $secondAdmin->assignRole('admin');

        $this->actingAs($admin)
            ->get(route('admin.users.show', $secondAdmin))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('user.canDelete', true)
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
