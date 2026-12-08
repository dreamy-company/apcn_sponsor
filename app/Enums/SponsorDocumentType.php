<?php

namespace App\Enums;

enum SponsorDocumentType: string
{
    case LetterOfAgreement = 'letter_of_agreement';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::LetterOfAgreement => __('Letter of Agreement'),
            self::Other => __('Other supporting document'),
        };
    }

    /**
     * @return list<array{id: string, name: string}>
     */
    public static function options(): array
    {
        return array_map(fn (self $type): array => ['id' => $type->value, 'name' => $type->label()], self::cases());
    }
}
