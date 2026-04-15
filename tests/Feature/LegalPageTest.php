<?php

namespace Tests\Feature;

use App\Models\LegalContent;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class LegalPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_terms_of_service_page_loads_saved_content_with_updated_at(): void
    {
        Carbon::setTestNow('2026-04-14 09:15:00');
        LegalContent::setContent(LegalContent::TERMS, 'en', "Terms section 1\n\nTerms section 2");
        $terms = LegalContent::getEntry(LegalContent::TERMS, 'en');
        Carbon::setTestNow();

        $this->get(route('terms-of-service'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('TermsOfService')
                ->where('document.content', "Terms section 1\n\nTerms section 2")
                ->where('document.updatedAtIso', $terms?->updated_at?->toIso8601String())
            );
    }

    public function test_privacy_policy_page_loads_saved_content_with_updated_at(): void
    {
        Carbon::setTestNow('2026-04-14 16:45:00');
        LegalContent::setContent(LegalContent::PRIVACY, 'en', "Privacy section 1\n\nPrivacy section 2");
        $privacy = LegalContent::getEntry(LegalContent::PRIVACY, 'en');
        Carbon::setTestNow();

        $this->get(route('privacy-policy'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('PrivacyPolicy')
                ->where('document.content', "Privacy section 1\n\nPrivacy section 2")
                ->where('document.updatedAtIso', $privacy?->updated_at?->toIso8601String())
            );
    }
}
