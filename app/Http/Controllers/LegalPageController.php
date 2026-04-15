<?php

namespace App\Http\Controllers;

use App\Models\LegalContent;
use Inertia\Inertia;
use Inertia\Response;

class LegalPageController extends Controller
{
    public function terms(): Response
    {
        return Inertia::render('TermsOfService', [
            'document' => LegalContent::getPageData(LegalContent::TERMS, app()->getLocale()),
        ]);
    }

    public function privacy(): Response
    {
        return Inertia::render('PrivacyPolicy', [
            'document' => LegalContent::getPageData(LegalContent::PRIVACY, app()->getLocale()),
        ]);
    }
}
