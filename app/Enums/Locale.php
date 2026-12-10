<?php

namespace App\Enums;

/** Interface languages. */
enum Locale: string
{
    case Indonesian = 'id';
    case English = 'en';

    public const COOKIE = 'locale';

    public function label(): string
    {
        return match ($this) {
            self::Indonesian => 'Bahasa Indonesia',
            self::English => 'English',
        };
    }

    public static function default(): self
    {
        return self::tryFrom((string) config('app.default_locale')) ?? self::Indonesian;
    }
}
