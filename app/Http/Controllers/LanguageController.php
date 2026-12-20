<?php

namespace App\Http\Controllers;

use App\Support\Language;
use Illuminate\Http\Request;

class LanguageController extends Controller
{
    /** Keeps the picked language on this device for a year. */
    public function __invoke(Request $request)
    {
        $locale = $request->input('locale');
        abort_unless(Language::isAvailable($locale), 422);

        $cookie = cookie(Language::COOKIE, $locale, 60 * 24 * 365, httpOnly: true, sameSite: 'lax');

        return back(fallback: route('summary'))->withCookie($cookie);
    }
}
