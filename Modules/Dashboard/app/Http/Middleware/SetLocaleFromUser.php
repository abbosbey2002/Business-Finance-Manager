<?php

declare(strict_types=1);

namespace Modules\Dashboard\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Resolve the request locale once per request.
 *
 * Order of precedence:
 *   1. ?lang=xx query string (also persists to session for subsequent requests)
 *   2. session('locale')
 *   3. authenticated user's `language` column
 *   4. config('app.locale') fallback
 */
final class SetLocaleFromUser
{
    public function handle(Request $request, Closure $next): Response
    {
        $supported = ['uz', 'ru', 'en'];

        $locale = $request->query('lang');
        if (is_string($locale) && in_array($locale, $supported, true)) {
            $request->session()->put('locale', $locale);
        } else {
            $locale = $request->session()->get('locale');
        }

        if (! is_string($locale) || ! in_array($locale, $supported, true)) {
            $locale = $request->user()?->language ?? config('app.locale');
        }

        if (is_string($locale) && in_array($locale, $supported, true)) {
            app()->setLocale($locale);
        }

        return $next($request);
    }
}
