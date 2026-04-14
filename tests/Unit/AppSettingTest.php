<?php

namespace Tests\Unit;

use App\Models\AppSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AppSettingTest extends TestCase
{
    use RefreshDatabase;

    public function test_get_returns_value_for_existing_key(): void
    {
        AppSetting::set('my_key', 'my_value');

        $this->assertSame('my_value', AppSetting::get('my_key'));
    }

    public function test_get_returns_null_for_missing_key_by_default(): void
    {
        $this->assertNull(AppSetting::get('nonexistent'));
    }

    public function test_get_returns_default_for_missing_key(): void
    {
        $this->assertSame('fallback', AppSetting::get('nonexistent', 'fallback'));
    }

    public function test_set_creates_new_setting(): void
    {
        AppSetting::set('new_key', 'new_value');

        $this->assertDatabaseHas('app_settings', [
            'key' => 'new_key',
            'value' => 'new_value',
        ]);
    }

    public function test_set_updates_existing_setting(): void
    {
        AppSetting::set('my_key', 'initial_value');
        AppSetting::set('my_key', 'updated_value');

        $this->assertSame('updated_value', AppSetting::get('my_key'));
        $this->assertSame(1, AppSetting::where('key', 'my_key')->count());
    }

    public function test_set_stores_null_value(): void
    {
        AppSetting::set('my_key', 'initial_value');
        AppSetting::set('my_key', null);

        $this->assertNull(AppSetting::get('my_key'));
    }

    public function test_get_returns_default_when_value_is_null(): void
    {
        AppSetting::set('my_key', null);

        $this->assertSame('default', AppSetting::get('my_key', 'default'));
    }
}
