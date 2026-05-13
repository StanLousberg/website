<?php

namespace Tests\Feature\Admin;

use App\Mail\EmailTemplateTestMail;
use App\Models\EmailLayout;
use App\Models\EmailTemplate;
use App\Models\User;
use Database\Seeders\EmailLayoutSeeder;
use Database\Seeders\EmailTemplateSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class EmailLayoutTest extends TestCase
{
    use RefreshDatabase;

    private function makeAdmin(): User
    {
        Role::findOrCreate('admin');
        $user = User::factory()->create();
        $user->assignRole('admin');

        return $user;
    }

    public function test_guests_are_redirected_from_email_layout_edit(): void
    {
        $this->get(route('admin.emails.layout'))->assertRedirect(route('login'));
    }

    public function test_non_admin_cannot_view_email_layout(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('admin.emails.layout'))
            ->assertForbidden();
    }

    public function test_admin_can_view_email_layout_page(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin)
            ->get(route('admin.emails.layout'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/emails/Layout')
                ->has('layouts')
            );
    }

    public function test_admin_can_save_email_layout(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin)
            ->patch(route('admin.emails.layout.update'), [
                'locale' => 'nl',
                'header_html' => '<div>Logo</div><p>Beste klant,</p>',
                'footer_html' => '<p>Met vriendelijke groet</p>',
            ])
            ->assertRedirect(route('admin.emails.layout'));

        $this->assertDatabaseHas('email_layouts', [
            'locale' => 'nl',
            'header_html' => '<div>Logo</div><p>Beste klant,</p>',
            'footer_html' => '<p>Met vriendelijke groet</p>',
        ]);
    }

    public function test_admin_can_update_existing_email_layout(): void
    {
        $admin = $this->makeAdmin();
        EmailLayout::create(['locale' => 'nl', 'header_html' => '<p>Oud header</p>', 'footer_html' => null]);

        $this->actingAs($admin)
            ->patch(route('admin.emails.layout.update'), [
                'locale' => 'nl',
                'header_html' => '<p>Nieuw header</p>',
                'footer_html' => '<p>Voettekst</p>',
            ])
            ->assertRedirect(route('admin.emails.layout'));

        $this->assertDatabaseHas('email_layouts', [
            'locale' => 'nl',
            'header_html' => '<p>Nieuw header</p>',
        ]);
        $this->assertSame(1, EmailLayout::where('locale', 'nl')->count());
    }

    public function test_layout_requires_valid_locale(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin)
            ->patch(route('admin.emails.layout.update'), [
                'locale' => 'fr',
                'header_html' => '<p>Header</p>',
                'footer_html' => null,
            ])
            ->assertSessionHasErrors('locale');
    }

    public function test_send_test_wraps_content_in_layout(): void
    {
        Mail::fake();

        $admin = $this->makeAdmin();
        EmailTemplate::ensureDefaults();
        $template = EmailTemplate::first();

        EmailLayout::create([
            'locale' => 'nl',
            'header_html' => '<div class="header">Logo</div>',
            'footer_html' => '<div class="footer">Groet</div>',
        ]);

        $this->actingAs($admin)
            ->postJson(route('admin.emails.send-test', $template), [
                'subject' => 'Test',
                'html' => '<p>Body</p>',
                'locale' => 'nl',
            ])
            ->assertOk();

        Mail::assertSent(EmailTemplateTestMail::class, function (EmailTemplateTestMail $mail) use ($admin) {
            return $mail->hasTo($admin->email)
                && str_contains($mail->htmlContent, '<div class="header">Logo</div>')
                && str_contains($mail->htmlContent, '<p>Body</p>')
                && str_contains($mail->htmlContent, '<div class="footer">Groet</div>');
        });
    }

    public function test_send_test_without_layout_sends_content_as_is(): void
    {
        Mail::fake();

        $admin = $this->makeAdmin();
        EmailTemplate::ensureDefaults();
        $template = EmailTemplate::first();

        $this->actingAs($admin)
            ->postJson(route('admin.emails.send-test', $template), [
                'subject' => 'Test',
                'html' => '<p>Body</p>',
                'locale' => 'nl',
            ])
            ->assertOk();

        Mail::assertSent(EmailTemplateTestMail::class, function (EmailTemplateTestMail $mail) use ($admin) {
            return $mail->hasTo($admin->email)
                && $mail->htmlContent === '<p>Body</p>';
        });
    }

    public function test_default_email_layout_adds_the_shared_greeting(): void
    {
        $this->seed(EmailLayoutSeeder::class);

        $this->assertStringContainsString('Hallo {first_name}', (string) EmailLayout::where('locale', 'nl')->value('header_html'));
        $this->assertStringContainsString('Hello {first_name}', (string) EmailLayout::where('locale', 'en')->value('header_html'));
    }

    public function test_seeded_email_templates_do_not_include_their_own_greeting(): void
    {
        $this->seed(EmailTemplateSeeder::class);

        $this->assertFalse(EmailTemplate::query()
            ->whereHas('translations', fn ($query) => $query
                ->whereLike('html', '%Hallo {user_name}%')
                ->orWhereLike('html', '%Hi {user_name}%')
                ->orWhereLike('html', '%Hallo {recipient_name}%')
                ->orWhereLike('html', '%Hi {recipient_name}%'))
            ->exists());
    }

    public function test_non_admin_cannot_save_email_layout(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->patch(route('admin.emails.layout.update'), [
                'locale' => 'nl',
                'header_html' => '<p>Header</p>',
                'footer_html' => null,
            ])
            ->assertForbidden();
    }

    public function test_admin_can_send_test_email_for_layout(): void
    {
        Mail::fake();

        $admin = $this->makeAdmin();
        EmailLayout::create([
            'locale' => 'nl',
            'header_html' => '<p>Header</p><p>Hallo {first_name},</p>',
            'footer_html' => '<p>Footer</p>',
        ]);

        $this->actingAs($admin)
            ->postJson(route('admin.emails.layout.send-test'), ['locale' => 'nl'])
            ->assertOk()
            ->assertJson(['message' => 'ok']);

        Mail::assertSent(EmailTemplateTestMail::class, function (EmailTemplateTestMail $mail) use ($admin) {
            return $mail->hasTo($admin->email)
                && str_contains($mail->htmlContent, '<p>Header</p>')
                && str_contains($mail->htmlContent, '<p>Hallo '.$admin->first_name.',</p>')
                && str_contains($mail->htmlContent, '<p>Footer</p>');
        });
    }

    public function test_non_admin_cannot_send_layout_test_email(): void
    {
        Mail::fake();

        $user = User::factory()->create();

        $this->actingAs($user)
            ->postJson(route('admin.emails.layout.send-test'), ['locale' => 'nl'])
            ->assertForbidden();

        Mail::assertNothingSent();
    }

    public function test_layout_send_test_rejects_invalid_locale(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin)
            ->postJson(route('admin.emails.layout.send-test'), ['locale' => 'fr'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('locale');
    }

    public function test_layout_send_test_subject_does_not_contain_duplicate_test_prefix(): void
    {
        Mail::fake();

        $admin = $this->makeAdmin();

        $this->actingAs($admin)
            ->postJson(route('admin.emails.layout.send-test'), ['locale' => 'nl'])
            ->assertOk();

        Mail::assertSent(EmailTemplateTestMail::class, function (EmailTemplateTestMail $mail) {
            $envelope = $mail->envelope();

            return ! str_contains($envelope->subject, '[Test] [Test]');
        });
    }
}
