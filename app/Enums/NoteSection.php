<?php

namespace App\Enums;

/**
 * The part of a deal (or sponsor) a note is about.
 */
enum NoteSection: string
{
    case General = 'general';
    case Items = 'items';
    case Assets = 'assets';
    case Payments = 'payments';
    case Materials = 'materials';

    public function label(): string
    {
        return match ($this) {
            self::General => 'General',
            self::Items => 'Items',
            self::Assets => 'Assets',
            self::Payments => 'Payment Terms',
            self::Materials => 'Materials',
        };
    }
}
