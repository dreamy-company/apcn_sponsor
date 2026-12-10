<?php

namespace App\Http\Controllers;

use App\Enums\Locale;
use Illuminate\Http\RedirectResponse;

class LocaleController extends Controller
{
    /** Remember the chosen interface language and return to the same page. */
    public function update(Locale $locale): RedirectResponse
    {
        return back()->withCookie(cookie()->forever(Locale::COOKIE, $locale->value));
    }
}
