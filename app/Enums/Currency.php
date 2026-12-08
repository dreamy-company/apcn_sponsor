<?php

namespace App\Enums;

/**
 * Currency of a deal, as written in the sponsor proposal. Amounts are never
 * converted between currencies: an IDR deal holds rupiah, a USD deal dollars.
 */
enum Currency: string
{
    case IDR = 'IDR';
    case USD = 'USD';

    public function label(): string
    {
        return match ($this) {
            self::IDR => 'IDR (Rupiah)',
            self::USD => 'USD (US Dollar)',
        };
    }

    /** Prefix shown before an amount and inside money inputs. */
    public function prefix(): string
    {
        return match ($this) {
            self::IDR => 'Rp',
            self::USD => 'USD',
        };
    }

    /** "Rp 1.000.000" / "USD 12,500.00". */
    public function format(string|int|float|null $amount): string
    {
        $value = is_numeric($amount) ? (float) $amount : 0.0;

        return match ($this) {
            self::IDR => 'Rp '.number_format($value, 0, ',', '.'),
            self::USD => 'USD '.number_format($value, 2, '.', ','),
        };
    }

    public static function fromValue(self|string|null $currency): self
    {
        if ($currency instanceof self) {
            return $currency;
        }

        return self::tryFrom((string) $currency) ?? self::IDR;
    }

    /**
     * @return list<array{id: string, name: string}>
     */
    public static function options(): array
    {
        return array_map(
            fn (self $currency): array => ['id' => $currency->value, 'name' => $currency->label()],
            self::cases(),
        );
    }
}
