<?php

namespace Tests\Feature\Settings;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
}
