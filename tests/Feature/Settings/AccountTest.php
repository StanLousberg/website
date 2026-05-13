<?php

namespace Tests\Feature\Settings;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AccountTest extends TestCase
{
    use RefreshDatabase;

    public function test_account_page_is_displayed(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('account.edit'))
            ->assertOk();
    }

    public function test_account_page_requires_authentication(): void
    {
        $this->get(route('account.edit'))
            ->assertRedirect(route('login'));
    }

    public function test_pending_email_change_is_shared_with_account_page(): void
    {
        $user = User::factory()->create([
            'pending_email' => 'new@example.com',
            'pending_email_token' => Hash::make('pending-token'),
            'pending_email_requested_at' => now(),
            'pending_email_expires_at' => now()->addHour(),
        ]);

        $this->actingAs($user)
            ->get(route('account.edit'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('settings/Account')
                ->where('pendingEmailChange.email', 'new@example.com')
                ->missing('pendingEmailChange.token')
                ->missing('auth.user.pending_email_token'));
    }
}
