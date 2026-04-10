<?php

namespace Tests\Feature\Language;

use Tests\TestCase;

class NlJsonTranslationsTest extends TestCase
{
    public function test_nederlandse_json_vertalingen_bevatten_de_belangrijkste_auth_en_validatie_sleutels(): void
    {
        $translations = json_decode(
            file_get_contents(lang_path('nl.json')),
            true,
            512,
            JSON_THROW_ON_ERROR,
        );

        $this->assertIsArray($translations);
        $this->assertSame(
            'We hebben je een link gemaild om je wachtwoord opnieuw in te stellen.',
            $translations['passwords.sent'] ?? null,
        );
        $this->assertSame(
            'Deze link om je wachtwoord opnieuw in te stellen is ongeldig.',
            $translations['passwords.token'] ?? null,
        );
        $this->assertSame(
            'De bevestiging van :attribute komt niet overeen.',
            $translations['validation.confirmed'] ?? null,
        );
        $this->assertSame(
            'Het veld :attribute moet waar of onwaar zijn.',
            $translations['validation.boolean'] ?? null,
        );
        $this->assertSame(
            'Het veld :attribute moet een tekstwaarde zijn.',
            $translations['validation.string'] ?? null,
        );
    }
}
