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
            ':Attribute moet minimaal :min tekens bevatten.',
            $translations['validation.min.string'] ?? null,
        );
        $this->assertSame(
            ':Attribute is al in gebruik.',
            $translations['validation.unique'] ?? null,
        );
        $this->assertSame(
            'Dit e-mailadres is al in gebruik.',
            $translations['validation.custom.email.unique'] ?? null,
        );
        $this->assertSame(
            'Het wachtwoord moet minimaal :min tekens bevatten.',
            $translations['validation.custom.password.min'] ?? null,
        );
    }
}
