<?php

namespace Tests\Feature;

use App\Models\AppSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminSettingsTest extends TestCase
{
    use RefreshDatabase;

    private function makeAdmin(): User
    {
        Role::findOrCreate('admin');
        $user = User::factory()->create();
        $user->assignRole('admin');

        return $user;
    }

    public function test_guests_are_redirected_from_admin_settings(): void
    {
        $this->get(route('admin.settings'))
            ->assertRedirect(route('login'));
    }

    public function test_authenticated_non_admin_users_cannot_visit_admin_settings(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('admin.settings'))
            ->assertForbidden();
    }

    public function test_admin_can_view_admin_settings(): void
    {
        AppSetting::set('default_locale', 'nl');
        AppSetting::set('registration_enabled', '1');

        $this->actingAs($this->makeAdmin())
            ->get(route('admin.settings'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/Settings')
                ->where('currentDefaultLocale', 'nl')
                ->where('registrationEnabled', true)
                ->has('availableLocales')
            );
    }

    public function test_admin_can_update_default_locale(): void
    {
        AppSetting::set('default_locale', 'nl');
        AppSetting::set('registration_enabled', '1');

        $this->actingAs($this->makeAdmin())
            ->patch(route('admin.settings.update'), [
                'default_locale' => 'en',
                'registration_enabled' => true,
            ])
            ->assertRedirect(route('admin.settings'));

        $this->assertSame('en', AppSetting::get('default_locale'));
    }

    public function test_admin_can_set_no_default_locale(): void
    {
        AppSetting::set('default_locale', 'nl');
        AppSetting::set('registration_enabled', '1');

        $this->actingAs($this->makeAdmin())
            ->patch(route('admin.settings.update'), [
                'default_locale' => null,
                'registration_enabled' => true,
            ])
            ->assertRedirect(route('admin.settings'));

        $this->assertNull(AppSetting::get('default_locale'));
    }

    public function test_admin_can_disable_registration(): void
    {
        AppSetting::set('registration_enabled', '1');
        AppSetting::set('default_locale', 'nl');

        $this->actingAs($this->makeAdmin())
            ->patch(route('admin.settings.update'), [
                'default_locale' => 'nl',
                'registration_enabled' => false,
            ])
            ->assertRedirect(route('admin.settings'));

        $this->assertSame('0', AppSetting::get('registration_enabled'));
    }

    public function test_invalid_locale_is_rejected(): void
    {
        AppSetting::set('default_locale', 'nl');
        AppSetting::set('registration_enabled', '1');

        $this->actingAs($this->makeAdmin())
            ->patch(route('admin.settings.update'), [
                'default_locale' => 'xx',
                'registration_enabled' => true,
            ])
            ->assertSessionHasErrors('default_locale');
    }

    public function test_locale_showpicker_is_true_when_no_default_and_no_cookie(): void
    {
        AppSetting::set('default_locale', null);

        $this->get(route('home'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('locale.showPicker', true)
            );
    }

    public function test_locale_showpicker_is_false_when_default_locale_set(): void
    {
        AppSetting::set('default_locale', 'nl');

        $this->get(route('home'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('locale.showPicker', false)
            );
    }
}
