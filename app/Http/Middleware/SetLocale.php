<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    /**
     * Apply the language chosen in the session, falling back to the default.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->session()->get('locale');

        if (! is_string($locale) || ! array_key_exists($locale, config('engine.locales'))) {
            $locale = config('engine.default_locale');
        }

        app()->setLocale($locale);

        return $next($request);
    }
}
