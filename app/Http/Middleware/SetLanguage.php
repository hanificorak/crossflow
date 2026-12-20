<?php

namespace App\Http\Middleware;

use App\Support\Language;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Uses the language picked on this device. Runs before everything else, so error
 * pages and the installable app files are in that language too. The cookie is not
 * encrypted (it only holds a language code), which lets this run before sessions.
 */
class SetLanguage
{
    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->cookies->get(Language::COOKIE);

        app()->setLocale(Language::isAvailable($locale) ? $locale : Language::default());

        return $next($request);
    }
}
