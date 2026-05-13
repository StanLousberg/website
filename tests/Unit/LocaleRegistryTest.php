<?php

namespace Tests\Unit;

use App\Support\Locales\LocaleRegistry;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Tests\TestCase;

class LocaleRegistryTest extends TestCase
{
    private string $langPath;

    protected function setUp(): void
    {
        parent::setUp();

        $this->langPath = storage_path('framework/testing/locales-'.Str::uuid());
        File::ensureDirectoryExists($this->langPath);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->langPath);

        parent::tearDown();
    }

    public function test_codes_options_and_has_include_enabled_safe_locale_files(): void
    {
        $this->writeLocale('en', [
            '_locale' => [
                'name' => 'English',
                'native_name' => 'English',
                'flag' => 'gb',
                'enabled' => true,
            ],
            'hello' => 'Hello',
        ]);
        $this->writeLocale('nl', [
            '_locale' => [
                'name' => 'Dutch',
                'native_name' => 'Nederlands',
                'flag' => 'nl',
            ],
        ]);
        $this->writeLocale('pt-BR', [
            '_locale' => [
                'name' => 'Portuguese',
                'native_name' => 'Português',
            ],
        ]);
        $this->writeLocale('php_en', ['_locale' => ['name' => 'Ignored']]);

        $registry = new LocaleRegistry($this->langPath);

        $this->assertSame(['en', 'nl', 'pt-BR'], $registry->codes());
        $this->assertTrue($registry->has('nl'));
        $this->assertFalse($registry->has('php_en'));
        $this->assertSame([
            'value' => 'pt-BR',
            'label' => 'Portuguese',
            'nativeLabel' => 'Português',
            'flag' => 'br',
        ], $registry->option('pt-BR'));
        $this->assertSame([
            ['value' => 'en', 'label' => 'English', 'nativeLabel' => 'English', 'flag' => 'gb'],
            ['value' => 'nl', 'label' => 'Dutch', 'nativeLabel' => 'Nederlands', 'flag' => 'nl'],
            ['value' => 'pt-BR', 'label' => 'Portuguese', 'nativeLabel' => 'Português', 'flag' => 'br'],
        ], $registry->options());
    }

    public function test_disabled_locales_are_excluded(): void
    {
        $this->writeLocale('en', ['_locale' => ['enabled' => true]]);
        $this->writeLocale('de', ['_locale' => ['enabled' => false]]);

        $registry = new LocaleRegistry($this->langPath);

        $this->assertSame(['en'], $registry->codes());
        $this->assertFalse($registry->has('de'));
    }

    public function test_missing_metadata_uses_fallback_values(): void
    {
        $this->writeLocale('fr', ['hello' => 'Bonjour']);

        $registry = new LocaleRegistry($this->langPath);

        $this->assertSame([
            'value' => 'fr',
            'label' => 'FR',
            'nativeLabel' => 'FR',
            'flag' => 'fr',
        ], $registry->option('fr'));
    }

    public function test_invalid_json_is_skipped_and_logged(): void
    {
        Log::spy();

        $this->writeLocale('en', ['_locale' => ['name' => 'English']]);
        File::put($this->langPath.'/nl.json', '{"_locale":');

        $registry = new LocaleRegistry($this->langPath);

        $this->assertSame(['en'], $registry->codes());
        Log::shouldHaveReceived('warning')
            ->once()
            ->with('Skipping invalid locale JSON file.', \Mockery::on(fn (array $context): bool => $context['locale'] === 'nl'));
    }

    public function test_falls_back_to_app_locale_when_no_valid_locale_files_exist(): void
    {
        File::put($this->langPath.'/invalid.json', '{"_locale":');

        $registry = new LocaleRegistry($this->langPath);

        $this->assertSame([config('app.locale')], $registry->codes());
        $this->assertSame(config('app.locale'), $registry->options()[0]['value']);
    }

    public function test_locales_clear_command_clears_registry_cache_keys(): void
    {
        Cache::put('locales.codes', ['en']);
        Cache::put('locales.options', [['value' => 'en']]);

        $this->artisan('locales:clear')
            ->expectsOutput('Locale cache cleared.')
            ->assertExitCode(0);

        $this->assertFalse(Cache::has('locales.codes'));
        $this->assertFalse(Cache::has('locales.options'));
    }

    /**
     * @param  array<string, mixed>  $contents
     */
    private function writeLocale(string $locale, array $contents): void
    {
        File::put(
            $this->langPath.'/'.$locale.'.json',
            json_encode($contents, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT),
        );
    }
}
