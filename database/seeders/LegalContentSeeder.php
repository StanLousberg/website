<?php

namespace Database\Seeders;

use App\Models\LegalContent;
use Illuminate\Database\Seeder;

class LegalContentSeeder extends Seeder
{
    public function run(): void
    {
        $disclaimer = "⚠️  LET OP: Dit is een placeholder-tekst. Deze inhoud is niet juridisch getoetst en dient vóór publicatie te worden vervangen door een versie die is opgesteld of goedgekeurd door een juridisch adviseur.\n\n";

        $termsEn = <<<TEXT
{$disclaimer}
# Terms of Service

**Last updated: April 14, 2026**

## 1. Acceptance of Terms

By accessing or using this service, you agree to be bound by these Terms of Service. If you do not agree to these terms, please do not use the service.

## 2. Use of the Service

You may use the service only for lawful purposes and in accordance with these terms. You agree not to use the service in any way that violates applicable laws or regulations.

## 3. User Accounts

You are responsible for maintaining the confidentiality of your account credentials and for all activities that occur under your account.

## 4. Intellectual Property

All content, trademarks, and data on this service are the property of the company and are protected by applicable intellectual property laws.

## 5. Limitation of Liability

To the fullest extent permitted by law, the company shall not be liable for any indirect, incidental, or consequential damages arising from your use of the service.

## 6. Changes to Terms

We reserve the right to update these terms at any time. Continued use of the service after changes constitutes acceptance of the new terms.

## 7. Contact

For questions about these Terms of Service, please contact us.
TEXT;

        $termsNl = <<<TEXT
{$disclaimer}
# Algemene voorwaarden

**Laatst bijgewerkt: 14 april 2026**

## 1. Akkoord met de voorwaarden

Door gebruik te maken van deze dienst ga je akkoord met deze algemene voorwaarden. Als je niet akkoord gaat, gebruik de dienst dan niet.

## 2. Gebruik van de dienst

Je mag de dienst uitsluitend gebruiken voor wettige doeleinden en in overeenstemming met deze voorwaarden. Je stemt ermee in de dienst niet te gebruiken op enige wijze die in strijd is met toepasselijke wet- en regelgeving.

## 3. Gebruikersaccounts

Je bent verantwoordelijk voor het vertrouwelijk houden van je accountgegevens en voor alle activiteiten die plaatsvinden onder je account.

## 4. Intellectueel eigendom

Alle inhoud, merken en gegevens op deze dienst zijn eigendom van het bedrijf en worden beschermd door toepasselijke intellectuele-eigendomswetten.

## 5. Beperking van aansprakelijkheid

Voor zover wettelijk toegestaan, is het bedrijf niet aansprakelijk voor indirecte, incidentele of gevolgschade die voortvloeit uit je gebruik van de dienst.

## 6. Wijzigingen in de voorwaarden

Wij behouden het recht om deze voorwaarden op elk moment te wijzigen. Voortgezet gebruik van de dienst na wijzigingen geldt als aanvaarding van de nieuwe voorwaarden.

## 7. Contact

Voor vragen over deze algemene voorwaarden kun je contact met ons opnemen.
TEXT;

        $privacyEn = <<<TEXT
{$disclaimer}
# Privacy Policy

**Last updated: April 14, 2026**

## 1. Introduction

We are committed to protecting your personal data. This Privacy Policy explains how we collect, use, and protect your information.

## 2. Data We Collect

We may collect the following information:
- Name and email address
- Usage data and log files
- Device and browser information

## 3. How We Use Your Data

We use your data to:
- Provide and improve the service
- Send important account notifications
- Comply with legal obligations

## 4. Data Retention

We retain your personal data only as long as necessary to provide the service or as required by law.

## 5. Your Rights

You have the right to access, correct, or delete your personal data. Please contact us to exercise these rights.

## 6. Cookies

We use cookies to remember your preferences and keep you logged in. See our cookie policy for details.

## 7. Contact

For privacy-related questions or requests, please contact us.
TEXT;

        $privacyNl = <<<TEXT
{$disclaimer}
# Privacybeleid

**Laatst bijgewerkt: 14 april 2026**

## 1. Introductie

Wij hechten grote waarde aan de bescherming van je persoonsgegevens. Dit privacybeleid legt uit hoe wij je gegevens verzamelen, gebruiken en beschermen.

## 2. Gegevens die wij verzamelen

Wij kunnen de volgende informatie verzamelen:
- Naam en e-mailadres
- Gebruiksgegevens en logbestanden
- Apparaat- en browserinformatie

## 3. Hoe wij je gegevens gebruiken

Wij gebruiken je gegevens voor:
- Het leveren en verbeteren van de dienst
- Het verzenden van belangrijke accountmeldingen
- Het naleven van wettelijke verplichtingen

## 4. Bewaartermijn

Wij bewaren je persoonsgegevens alleen zo lang als nodig is voor het leveren van de dienst of zoals wettelijk vereist.

## 5. Jouw rechten

Je hebt het recht op inzage, correctie of verwijdering van je persoonsgegevens. Neem contact met ons op om deze rechten uit te oefenen.

## 6. Cookies

Wij gebruiken cookies om je voorkeuren te onthouden en je ingelogd te houden. Zie ons cookiebeleid voor meer informatie.

## 7. Contact

Voor privacygerelateerde vragen of verzoeken kun je contact met ons opnemen.
TEXT;

        LegalContent::setContent(LegalContent::TERMS, 'en', $termsEn);
        LegalContent::setContent(LegalContent::TERMS, 'nl', $termsNl);
        LegalContent::setContent(LegalContent::PRIVACY, 'en', $privacyEn);
        LegalContent::setContent(LegalContent::PRIVACY, 'nl', $privacyNl);
    }
}
