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

    /**
     * @return array<int, array{key: string, enabled: bool, url: string}>
     */
    private function socialLinksPayload(): array
    {
        return collect(AppSetting::footerSocialLinks())
            ->map(fn (array $link): array => [
                'key' => $link['key'],
                'enabled' => $link['enabled'],
                'url' => $link['url'],
            ])
            ->values()
            ->all();
    }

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
        AppSetting::set('footer_social_github_enabled', '1');
        AppSetting::set('footer_social_github_url', 'https://github.com/example');
        AppSetting::set('contact_email', 'support@example.com');

        $this->actingAs($this->makeAdmin())
            ->get(route('admin.settings'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/Settings')
                ->where('currentDefaultLocale', 'nl')
                ->where('registrationEnabled', true)
                ->where('contactEmail', 'support@example.com')
                ->has('availableLocales')
                ->has('footerSocialLinks', 5)
                ->where('footerSocialLinks.0.key', 'github')
                ->where('footerSocialLinks.0.url', 'https://github.com/example')
            );
    }

    public function test_admin_can_update_default_locale(): void
    {
        AppSetting::set('default_locale', 'nl');
        AppSetting::set('registration_enabled', '1');

        $this->actingAs($this->makeAdmin())
            ->patch(route('admin.settings.update'), [
                'default_locale' => 'en',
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
                'registration_enabled' => false,
            ])
            ->assertRedirect(route('admin.settings'));

        $this->assertSame('0', AppSetting::get('registration_enabled'));
    }

    public function test_admin_can_update_contact_email(): void
    {
        $this->actingAs($this->makeAdmin())
            ->patch(route('admin.settings.update'), [
                'contact_email' => 'help@example.com',
            ])
            ->assertRedirect(route('admin.settings'));

        $this->assertSame('help@example.com', AppSetting::contactEmail());
    }

    public function test_admin_can_update_footer_social_links(): void
    {
        AppSetting::set('registration_enabled', '1');
        AppSetting::set('default_locale', 'nl');

        $socialLinks = collect($this->socialLinksPayload())
            ->map(function (array $link): array {
                if ($link['key'] === 'linkedin') {
                    return [
                        'key' => $link['key'],
                        'enabled' => true,
                        'url' => 'https://linkedin.com/company/example',
                    ];
                }

                if ($link['key'] === 'facebook') {
                    return [
                        'key' => $link['key'],
                        'enabled' => false,
                        'url' => 'https://facebook.com/example',
                    ];
                }

                return [
                    'key' => $link['key'],
                    'enabled' => $link['enabled'],
                    'url' => $link['url'],
                ];
            })
            ->values()
            ->all();

        $this->actingAs($this->makeAdmin())
            ->patch(route('admin.settings.update'), [
                'social_links' => $socialLinks,
            ])
            ->assertRedirect(route('admin.settings'));

        $this->assertSame('1', AppSetting::get('footer_social_linkedin_enabled'));
        $this->assertSame('https://linkedin.com/company/example', AppSetting::get('footer_social_linkedin_url'));
        $this->assertSame('0', AppSetting::get('footer_social_facebook_enabled'));
        $this->assertSame('https://facebook.com/example', AppSetting::get('footer_social_facebook_url'));
    }

    public function test_invalid_locale_is_rejected(): void
    {
        AppSetting::set('default_locale', 'nl');
        AppSetting::set('registration_enabled', '1');

        $this->actingAs($this->makeAdmin())
            ->patch(route('admin.settings.update'), [
                'default_locale' => 'xx',
                'registration_enabled' => true,
                'social_links' => $this->socialLinksPayload(),
            ])
            ->assertSessionHasErrors('default_locale');
    }

    public function test_invalid_social_link_url_is_rejected(): void
    {
        AppSetting::set('default_locale', 'nl');
        AppSetting::set('registration_enabled', '1');

        $socialLinks = collect($this->socialLinksPayload())
            ->map(function (array $link): array {
                if ($link['key'] === 'facebook') {
                    return [
                        'key' => $link['key'],
                        'enabled' => true,
                        'url' => 'not-a-valid-url',
                    ];
                }

                return [
                    'key' => $link['key'],
                    'enabled' => $link['enabled'],
                    'url' => $link['url'],
                ];
            })
            ->values()
            ->all();

        $this->actingAs($this->makeAdmin())
            ->patch(route('admin.settings.update'), [
                'default_locale' => 'nl',
                'registration_enabled' => true,
                'social_links' => $socialLinks,
            ])
            ->assertSessionHasErrors('social_links.1.url');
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

    public function test_footer_social_links_are_shared_with_public_pages(): void
    {
        AppSetting::set('footer_social_linkedin_enabled', '1');
        AppSetting::set('footer_social_linkedin_url', 'https://linkedin.com/company/example');
        AppSetting::set('footer_social_github_enabled', '0');

        $this->get(route('home'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('footer.socialLinks', 5)
                ->where('footer.socialLinks.0.key', 'github')
                ->where('footer.socialLinks.0.enabled', false)
                ->where('footer.socialLinks.3.key', 'linkedin')
                ->where('footer.socialLinks.3.enabled', true)
                ->where('footer.socialLinks.3.url', 'https://linkedin.com/company/example')
            );
    }
}
