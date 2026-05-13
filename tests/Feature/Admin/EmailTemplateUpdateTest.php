<?php

namespace Tests\Feature\Admin;

use App\Mail\EmailTemplateTestMail;
use App\Models\EmailTemplate;
use App\Models\EmailTemplateTranslation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class EmailTemplateUpdateTest extends TestCase
{
    use RefreshDatabase;

    private function makeAdmin(): User
    {
        Role::findOrCreate('admin');
        $user = User::factory()->create();
        $user->assignRole('admin');

        return $user;
    }

    private function makeTemplate(): EmailTemplate
    {
        EmailTemplate::ensureDefaults();

        return EmailTemplate::first();
    }

    public function test_guests_are_redirected_from_email_template_update(): void
    {
        $template = $this->makeTemplate();

        $this->patch(route('admin.emails.update', $template), [
            'locale' => 'nl',
            'subject' => 'Nieuw onderwerp',
            'html' => '<p>Test</p>',
        ])->assertRedirect(route('login'));
    }

    public function test_non_admin_cannot_update_email_template(): void
    {
        $user = User::factory()->create();
        $template = $this->makeTemplate();

        $this->actingAs($user)
            ->patch(route('admin.emails.update', $template), [
                'locale' => 'nl',
                'subject' => 'Nieuw onderwerp',
                'html' => '<p>Test</p>',
            ])->assertForbidden();
    }

    public function test_admin_can_update_email_template_subject_and_html(): void
    {
        $admin = $this->makeAdmin();
        $template = $this->makeTemplate();

        $this->actingAs($admin)
            ->patch(route('admin.emails.update', $template), [
                'locale' => 'nl',
                'subject' => 'Bijgewerkt onderwerp',
                'html' => '<table><tr><td>Hallo!</td></tr></table>',
            ])
            ->assertRedirect(route('admin.emails.show', $template));

        $this->assertDatabaseHas('email_template_translations', [
            'email_template_id' => $template->id,
            'locale' => 'nl',
            'subject' => 'Bijgewerkt onderwerp',
            'html' => '<table><tr><td>Hallo!</td></tr></table>',
        ]);
    }

    public function test_admin_can_update_multiple_locales_independently(): void
    {
        $admin = $this->makeAdmin();
        $template = $this->makeTemplate();

        $this->actingAs($admin)
            ->patch(route('admin.emails.update', $template), [
                'locale' => 'nl',
                'subject' => 'Nederlands onderwerp',
                'html' => '<p>NL</p>',
            ])
            ->assertRedirect(route('admin.emails.show', $template));

        $this->actingAs($admin)
            ->patch(route('admin.emails.update', $template), [
                'locale' => 'en',
                'subject' => 'English subject',
                'html' => '<p>EN</p>',
            ])
            ->assertRedirect(route('admin.emails.show', $template));

        $this->assertDatabaseHas('email_template_translations', [
            'email_template_id' => $template->id,
            'locale' => 'nl',
            'subject' => 'Nederlands onderwerp',
        ]);

        $this->assertDatabaseHas('email_template_translations', [
            'email_template_id' => $template->id,
            'locale' => 'en',
            'subject' => 'English subject',
        ]);

        $this->assertSame(2, EmailTemplateTranslation::where('email_template_id', $template->id)->count());
    }

    public function test_update_requires_subject(): void
    {
        $admin = $this->makeAdmin();
        $template = $this->makeTemplate();

        $this->actingAs($admin)
            ->patch(route('admin.emails.update', $template), [
                'locale' => 'nl',
                'subject' => '',
                'html' => '<p>Test</p>',
            ])
            ->assertSessionHasErrors('subject');
    }

    public function test_admin_can_view_email_template_show_page(): void
    {
        $admin = $this->makeAdmin();
        $template = $this->makeTemplate();

        $this->actingAs($admin)
            ->get(route('admin.emails.show', $template))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/emails/Show')
                ->has('template', fn (Assert $t) => $t
                    ->where('id', $template->id)
                    ->where('key', $template->key)
                    ->where('subject', $template->subject)
                    ->has('translations')
                    ->etc()
                )
            );
    }

    public function test_admin_can_send_test_email(): void
    {
        Mail::fake();

        $admin = $this->makeAdmin();
        $template = $this->makeTemplate();

        $this->actingAs($admin)
            ->postJson(route('admin.emails.send-test', $template), [
                'subject' => 'Test onderwerp',
                'html' => '<p>Hallo!</p>',
            ])
            ->assertOk()
            ->assertJson(['message' => 'ok']);

        Mail::assertSent(EmailTemplateTestMail::class, function (EmailTemplateTestMail $mail) use ($admin) {
            return $mail->hasTo($admin->email);
        });
    }

    public function test_template_test_email_replaces_dummy_variables(): void
    {
        Mail::fake();

        $admin = $this->makeAdmin();
        $template = $this->makeTemplate();

        $this->actingAs($admin)
            ->postJson(route('admin.emails.send-test', $template), [
                'subject' => 'Voor {user_name}',
                'html' => '<p>Neem contact op met {user_name} via {support_email}.</p>',
            ])
            ->assertOk();

        Mail::assertSent(EmailTemplateTestMail::class, function (EmailTemplateTestMail $mail): bool {
            return $mail->emailSubject === 'Voor Voorbeeld Gebruiker'
                && str_contains($mail->htmlContent, 'Neem contact op met Voorbeeld Gebruiker')
                && ! str_contains($mail->htmlContent, '{user_name}');
        });
    }

    public function test_non_admin_cannot_send_test_email(): void
    {
        $user = User::factory()->create();
        $template = $this->makeTemplate();

        $this->actingAs($user)
            ->postJson(route('admin.emails.send-test', $template), [
                'subject' => 'Test',
                'html' => '<p>Test</p>',
            ])
            ->assertForbidden();
    }

    public function test_send_test_rejects_invalid_locale(): void
    {
        $admin = $this->makeAdmin();
        $template = $this->makeTemplate();

        $this->actingAs($admin)
            ->postJson(route('admin.emails.send-test', $template), [
                'subject' => 'Test',
                'html' => '<p>Test</p>',
                'locale' => 'fr',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('locale');
    }

    public function test_updating_email_template_touches_updated_at(): void
    {
        $admin = $this->makeAdmin();
        $template = $this->makeTemplate();

        $originalUpdatedAt = $template->updated_at;

        $this->travel(1)->minutes();

        $this->actingAs($admin)
            ->patch(route('admin.emails.update', $template), [
                'locale' => 'nl',
                'subject' => 'Bijgewerkt onderwerp',
                'html' => '<p>Test</p>',
            ])
            ->assertRedirect(route('admin.emails.show', $template));

        $this->assertGreaterThan($originalUpdatedAt, $template->fresh()->updated_at);
    }

    public function test_ensure_defaults_does_not_overwrite_enabled(): void
    {
        EmailTemplate::ensureDefaults();

        $template = EmailTemplate::where('key', 'auth.password_reset')->firstOrFail();
        $template->update(['enabled' => false]);

        EmailTemplate::ensureDefaults();

        $this->assertFalse(EmailTemplate::where('key', 'auth.password_reset')->value('enabled'));
    }
}
