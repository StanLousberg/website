<?php

namespace App\Support\Locales;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use JsonException;

class LocaleRegistry
{
    private const CODES_CACHE_KEY = 'locales.codes';

    private const OPTIONS_CACHE_KEY = 'locales.options';

    private const SAFE_LOCALE_PATTERN = '/^[a-z]{2,3}(-[A-Z]{2})?$/';

    public function __construct(private ?string $langPath = null) {}

    /**
     * @return array<int, string>
     */
    public function codes(): array
    {
        if (! $this->shouldCache()) {
            return array_keys($this->scan());
        }

        return Cache::rememberForever(self::CODES_CACHE_KEY, fn (): array => array_keys($this->scan()));
    }

    /**
     * @return array<int, array{value: string, label: string, nativeLabel: string, flag: string}>
     */
    public function options(): array
    {
        if (! $this->shouldCache()) {
            return array_values($this->scan());
        }

        return Cache::rememberForever(self::OPTIONS_CACHE_KEY, fn (): array => array_values($this->scan()));
    }

    public function has(string $locale): bool
    {
        return in_array($locale, $this->codes(), true);
    }

    /**
     * @return array{value: string, label: string, nativeLabel: string, flag: string}
     */
    public function option(string $locale): array
    {
        foreach ($this->options() as $option) {
            if ($option['value'] === $locale) {
                return $option;
            }
        }

        return $this->fallbackOption($locale);
    }

    public static function clearCache(): void
    {
        Cache::forget(self::CODES_CACHE_KEY);
        Cache::forget(self::OPTIONS_CACHE_KEY);
    }

    /**
     * @return array<string, array{value: string, label: string, nativeLabel: string, flag: string}>
     */
    private function scan(): array
    {
        $options = [];
        $files = File::glob($this->path().'/*.json') ?: [];

        sort($files, SORT_NATURAL);

        foreach ($files as $file) {
            $locale = pathinfo($file, PATHINFO_FILENAME);

            if (! is_string($locale) || ! preg_match(self::SAFE_LOCALE_PATTERN, $locale)) {
                continue;
            }

            $metadata = $this->metadata($file, $locale);

            if ($metadata === null || $metadata['enabled'] === false) {
                continue;
            }

            $options[$locale] = [
                'value' => $locale,
                'label' => $metadata['name'] ?: strtoupper($locale),
                'nativeLabel' => $metadata['nativeName'] ?: ($metadata['name'] ?: strtoupper($locale)),
                'flag' => $metadata['flag'] ?: $this->fallbackFlag($locale),
            ];
        }

        if ($options === []) {
            $fallbackLocale = (string) config('app.locale', 'en');
            $options[$fallbackLocale] = $this->fallbackOption($fallbackLocale);
        }

        return $options;
    }

    /**
     * @return array{name: string|null, nativeName: string|null, flag: string|null, enabled: bool}|null
     */
    private function metadata(string $file, string $locale): ?array
    {
        try {
            $contents = File::get($file);
            $translations = json_decode($contents, true, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            Log::warning('Skipping invalid locale JSON file.', [
                'locale' => $locale,
                'path' => $file,
                'error' => $exception->getMessage(),
            ]);

            return null;
        }

        if (! is_array($translations)) {
            return null;
        }

        $metadata = $translations['_locale'] ?? [];
        $metadata = is_array($metadata) ? $metadata : [];

        return [
            'name' => $this->stringValue($metadata['name'] ?? null),
            'nativeName' => $this->stringValue($metadata['native_name'] ?? null),
            'flag' => $this->stringValue($metadata['flag'] ?? null),
            'enabled' => ($metadata['enabled'] ?? true) !== false,
        ];
    }

    private function stringValue(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $value = trim($value);

        return $value === '' ? null : $value;
    }

    /**
     * @return array{value: string, label: string, nativeLabel: string, flag: string}
     */
    private function fallbackOption(string $locale): array
    {
        $label = strtoupper($locale);

        return [
            'value' => $locale,
            'label' => $label,
            'nativeLabel' => $label,
            'flag' => $this->fallbackFlag($locale),
        ];
    }

    private function fallbackFlag(string $locale): string
    {
        if (str_contains($locale, '-')) {
            return strtolower((string) str($locale)->after('-'));
        }

        return $locale === 'en' ? 'gb' : strtolower($locale);
    }

    private function path(): string
    {
        return $this->langPath ?? lang_path();
    }

    private function shouldCache(): bool
    {
        return app()->environment(['production', 'staging']);
    }
}
