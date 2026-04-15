<?php

namespace Tests\Feature;

use App\Models\LegalContent;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminLegalTest extends TestCase
{
    use RefreshDatabase;

    private function makeAdmin(): User
    {
        Role::findOrCreate('admin');
        $user = User::factory()->create();
        $user->assignRole('admin');

        return $user;
    }

    public function test_guests_are_redirected_from_admin_legal(): void
    {
        $this->get(route('admin.legal'))
            ->assertRedirect(route('login'));
    }

    public function test_authenticated_non_admin_users_cannot_visit_admin_legal(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('admin.legal'))
            ->assertForbidden();
    }

    public function test_admin_can_view_legal_page(): void
    {
        Carbon::setTestNow('2026-04-15 10:30:00');
        LegalContent::setContent(LegalContent::TERMS, 'en', 'English terms');
        $terms = LegalContent::getEntry(LegalContent::TERMS, 'en');

        Carbon::setTestNow('2026-04-15 11:00:00');
        LegalContent::setContent(LegalContent::PRIVACY, 'en', 'English privacy');
        $privacy = LegalContent::getEntry(LegalContent::PRIVACY, 'en');
        Carbon::setTestNow();

        $this->actingAs($this->makeAdmin())
            ->get(route('admin.legal'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/Legal')
                ->has('availableLocales')
                ->has('contents')
                ->where('contents.en.terms_of_service.content', 'English terms')
                ->where('contents.en.terms_of_service.updatedAtIso', $terms?->updated_at?->toIso8601String())
                ->where('contents.en.privacy_policy.content', 'English privacy')
                ->where('contents.en.privacy_policy.updatedAtIso', $privacy?->updated_at?->toIso8601String())
            );
    }

    public function test_admin_can_update_terms_of_service(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin)
            ->patch(route('admin.legal.terms.update', 'en'), [
                'content' => 'These are the updated terms of service.',
            ])
            ->assertRedirect(route('admin.legal'));

        $this->assertDatabaseHas('legal_contents', [
            'type' => LegalContent::TERMS,
            'locale' => 'en',
            'content' => 'These are the updated terms of service.',
        ]);
    }

    public function test_admin_can_update_privacy_policy(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin)
            ->patch(route('admin.legal.privacy.update', 'en'), [
                'content' => 'This is the updated privacy policy.',
            ])
            ->assertRedirect(route('admin.legal'));

        $this->assertDatabaseHas('legal_contents', [
            'type' => LegalContent::PRIVACY,
            'locale' => 'en',
            'content' => 'This is the updated privacy policy.',
        ]);
    }

    public function test_updating_terms_requires_content(): void
    {
        $this->actingAs($this->makeAdmin())
            ->patch(route('admin.legal.terms.update', 'en'), [
                'content' => '',
            ])
            ->assertSessionHasErrors('content');
    }

    public function test_updating_privacy_requires_content(): void
    {
        $this->actingAs($this->makeAdmin())
            ->patch(route('admin.legal.privacy.update', 'en'), [
                'content' => '',
            ])
            ->assertSessionHasErrors('content');
    }

    public function test_updating_terms_requires_a_supported_locale(): void
    {
        $this->actingAs($this->makeAdmin())
            ->patch(route('admin.legal.terms.update', 'fr'), [
                'content' => 'Unsupported locale terms.',
            ])
            ->assertSessionHasErrors('locale');
    }

    public function test_updating_privacy_requires_a_supported_locale(): void
    {
        $this->actingAs($this->makeAdmin())
            ->patch(route('admin.legal.privacy.update', 'fr'), [
                'content' => 'Unsupported locale privacy.',
            ])
            ->assertSessionHasErrors('locale');
    }

    public function test_non_admin_cannot_update_terms(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->patch(route('admin.legal.terms.update', 'en'), [
                'content' => 'Hacked terms.',
            ])
            ->assertForbidden();
    }

    public function test_non_admin_cannot_update_privacy(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->patch(route('admin.legal.privacy.update', 'en'), [
                'content' => 'Hacked privacy.',
            ])
            ->assertForbidden();
    }

    public function test_legal_content_is_updated_on_second_save(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin)
            ->patch(route('admin.legal.terms.update', 'nl'), [
                'content' => 'Eerste versie.',
            ]);

        $this->actingAs($admin)
            ->patch(route('admin.legal.terms.update', 'nl'), [
                'content' => 'Tweede versie.',
            ]);

        $this->assertDatabaseHas('legal_contents', [
            'type' => LegalContent::TERMS,
            'locale' => 'nl',
            'content' => 'Tweede versie.',
        ]);

        $this->assertEquals(1, LegalContent::where('type', LegalContent::TERMS)->where('locale', 'nl')->count());
    }
}
