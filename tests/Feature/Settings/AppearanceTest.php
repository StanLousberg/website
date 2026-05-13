<?php

namespace Tests\Feature\Settings;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AppearanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_appearance_page_is_displayed(): void
    {
        $user = User::factory()->create(['locale' => 'en']);

        $this->actingAs($user)
            ->get(route('appearance.edit'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('settings/Appearance')
                ->where('currentLocale', 'en')
                ->has('availableLocales', 2)
                ->where('availableLocales.0.value', 'en')
                ->where('availableLocales.0.label', 'English')
                ->where('availableLocales.0.nativeLabel', 'English')
                ->where('availableLocales.0.flag', 'gb')
                ->where('availableLocales.1.value', 'nl')
                ->where('availableLocales.1.label', 'Dutch')
                ->where('availableLocales.1.nativeLabel', 'Nederlands')
                ->where('availableLocales.1.flag', 'nl')
            );
    }

    public function test_user_can_update_their_locale_from_appearance_settings(): void
    {
        $user = User::factory()->create(['locale' => 'en']);

        $this->actingAs($user)
            ->patch(route('appearance.update'), [
                'locale' => 'nl',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('appearance.edit'));

        $this->assertSame('nl', $user->refresh()->locale);
    }

    public function test_updated_locale_is_used_on_the_next_appearance_page_render(): void
    {
        $user = User::factory()->create(['locale' => 'en']);

        $this->actingAs($user)
            ->patch(route('appearance.update'), [
                'locale' => 'nl',
            ]);

        $this->actingAs($user->refresh())
            ->get(route('appearance.edit'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('currentLocale', 'nl')
                ->where('locale.current', 'nl')
            );
    }

    public function test_locale_must_be_supported(): void
    {
        $user = User::factory()->create(['locale' => 'en']);

        $this->actingAs($user)
            ->from(route('appearance.edit'))
            ->patch(route('appearance.update'), [
                'locale' => 'de',
            ])
            ->assertSessionHasErrors('locale')
            ->assertRedirect(route('appearance.edit'));
    }

    public function test_authenticated_user_locale_is_shared_with_inertia(): void
    {
        $user = User::factory()->create(['locale' => 'nl']);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('locale.current', 'nl')
            );
    }

    public function test_initial_html_lang_uses_the_authenticated_user_locale(): void
    {
        $user = User::factory()->create(['locale' => 'nl']);

        $this->actingAs($user)
            ->get(route('appearance.edit'))
            ->assertOk()
            ->assertSee('lang="nl"', escape: false)
            ->assertSee('"locale":{"current":"nl"', escape: false);
    }
}
