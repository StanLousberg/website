<?php

namespace Tests\Feature;

use Tests\TestCase;

class TranslationConsistencyTest extends TestCase
{
    public function test_json_locale_files_are_valid_and_key_compatible(): void
    {
        $english = $this->decodeLocaleFile('en');
        $dutch = $this->decodeLocaleFile('nl');

        $englishKeys = array_keys($english);
        $dutchKeys = array_keys($dutch);

        sort($englishKeys);
        sort($dutchKeys);

        $this->assertSame($englishKeys, $dutchKeys);
    }

    public function test_dutch_translations_do_not_contain_blocked_terms(): void
    {
        $translations = $this->decodeLocaleFile('nl');
        $translationText = json_encode($translations, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);

        foreach ($this->blockedDutchTerms() as $term) {
            $this->assertStringNotContainsString($term, $translationText);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function decodeLocaleFile(string $locale): array
    {
        $contents = file_get_contents(lang_path("{$locale}.json"));

        $this->assertIsString($contents);

        $translations = json_decode($contents, true, 512, JSON_THROW_ON_ERROR);

        $this->assertIsArray($translations);

        return $translations;
    }

    /**
     * @return array<int, string>
     */
    private function blockedDutchTerms(): array
    {
        return [
            'gesuspend',
            'suspenden',
            'unsuspenden',
            'Geblokeerd',
        ];
    }
}
