<?php

namespace Tests\Unit;

use App\Support\PaymentTermMath;
use PHPUnit\Framework\TestCase;

class PaymentTermMathTest extends TestCase
{
    public function test_percent_of_the_final_price_is_whole_rupiah(): void
    {
        $this->assertSame(525_000_000, PaymentTermMath::amountFromPercent('1750000000.00', '30'));
        $this->assertSame(583_275_000, PaymentTermMath::amountFromPercent('1750000000', '33.33'));
        $this->assertSame(1, PaymentTermMath::amountFromPercent('3', '33.33'), '0.9999 rounds to 1');
        $this->assertSame(0, PaymentTermMath::amountFromPercent('', '50'));
        $this->assertSame(0, PaymentTermMath::amountFromPercent('1000', 'abc'));
    }

    public function test_share_of_the_final_price(): void
    {
        $this->assertSame(30.0, PaymentTermMath::percentOf('525000000.00', '1750000000.00'));
        $this->assertSame(33.33, PaymentTermMath::percentOf('1000', '3000'));
        $this->assertSame(150.0, PaymentTermMath::percentOf('150', '100'));
        $this->assertNull(PaymentTermMath::percentOf('100', '0'), 'No share without a final price.');
        $this->assertNull(PaymentTermMath::percentOf('100', ''));
    }

    public function test_percent_formatting_drops_trailing_zeros(): void
    {
        $this->assertSame('30', PaymentTermMath::formatPercent(30.0));
        $this->assertSame('12.5', PaymentTermMath::formatPercent(12.5));
        $this->assertSame('33.33', PaymentTermMath::formatPercent(33.333));
        $this->assertSame('0', PaymentTermMath::formatPercent(0.0));
        $this->assertSame('', PaymentTermMath::formatPercent(null));
    }

    public function test_even_split_adds_up_exactly(): void
    {
        $this->assertSame([333, 333, 334], PaymentTermMath::splitEvenly('1000', 3));
        $this->assertSame([1_764_750_000, 1_764_750_000], PaymentTermMath::splitEvenly('3529500000.00', 2));
        $this->assertSame([1000], PaymentTermMath::splitEvenly('1000', 1));
        $this->assertSame([], PaymentTermMath::splitEvenly('1000', 0));

        foreach ([1, 2, 3, 7, 12] as $count) {
            $this->assertSame(1_448_000_001, array_sum(PaymentTermMath::splitEvenly('1448000001', $count)));
        }
    }

    public function test_summary_reports_remaining_and_overage(): void
    {
        $terms = [['amount' => '500'], ['amount' => ''], ['amount' => '250.00']];

        $this->assertSame(
            ['final' => 1000, 'total' => 750, 'remaining' => 250, 'percent' => 75.0],
            PaymentTermMath::summary('1000.00', $terms),
        );

        $this->assertSame(-200, PaymentTermMath::summary('1000', [['amount' => '1200']])['remaining']);
        $this->assertNull(PaymentTermMath::summary('', [['amount' => '5']])['percent']);
    }
}
