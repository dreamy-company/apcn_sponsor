<?php

namespace App\Http\Middleware;

use App\Enums\Locale;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Show the interface in the language picked by the visitor (a cookie, so it
 * also covers the login and public pages); Indonesian until they pick one.
 */
class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $picked = $request->cookie(Locale::COOKIE);

        app()->setLocale((Locale::tryFrom(is_string($picked) ? $picked : '') ?? Locale::default())->value);

        return $next($request);
    }
}
