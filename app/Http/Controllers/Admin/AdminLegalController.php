<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AdminLegalUpdateRequest;
use App\Models\LegalContent;
use App\Support\Locales\LocaleRegistry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AdminLegalController extends Controller
{
    public function __construct(private LocaleRegistry $locales) {}

    public function edit(Request $request): Response
    {
        $availableLocales = $this->locales->codes();

        $contents = [];
        foreach ($availableLocales as $locale) {
            $contents[$locale] = [
                LegalContent::TERMS => LegalContent::getPageData(LegalContent::TERMS, $locale),
                LegalContent::PRIVACY => LegalContent::getPageData(LegalContent::PRIVACY, $locale),
            ];
        }

        return Inertia::render('admin/Legal', [
            'availableLocales' => $this->locales->options(),
            'contents' => $contents,
        ]);
    }

    public function updateTerms(AdminLegalUpdateRequest $request, string $locale): RedirectResponse
    {
        $validated = $request->validated();

        LegalContent::setContent(LegalContent::TERMS, $validated['locale'], $validated['content']);

        return to_route('admin.legal')->with('flash.success', __('pages.admin_legal.saved'));
    }

    public function updatePrivacy(AdminLegalUpdateRequest $request, string $locale): RedirectResponse
    {
        $validated = $request->validated();

        LegalContent::setContent(LegalContent::PRIVACY, $validated['locale'], $validated['content']);

        return to_route('admin.legal')->with('flash.success', __('pages.admin_legal.saved'));
    }
}
