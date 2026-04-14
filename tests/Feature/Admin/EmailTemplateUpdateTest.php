<?php

namespace Tests\Feature\Admin;

use App\Mail\EmailTemplateTestMail;
use App\Models\EmailTemplate;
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
                'subject' => 'Bijgewerkt onderwerp',
                'html' => '<table><tr><td>Hallo!</td></tr></table>',
            ])
            ->assertRedirect(route('admin.emails.show', $template));

        $this->assertDatabaseHas('email_templates', [
            'id' => $template->id,
            'subject' => 'Bijgewerkt onderwerp',
            'html' => '<table><tr><td>Hallo!</td></tr></table>',
        ]);
    }

    public function test_update_requires_subject(): void
    {
        $admin = $this->makeAdmin();
        $template = $this->makeTemplate();

        $this->actingAs($admin)
            ->patch(route('admin.emails.update', $template), [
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
                ->component('admin/EmailTemplate')
                ->has('template', fn (Assert $t) => $t
                    ->where('id', $template->id)
                    ->where('key', $template->key)
                    ->where('subject', $template->subject)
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
}
