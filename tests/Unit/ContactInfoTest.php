<?php

namespace Tests\Unit;

use App\Support\ContactInfo;
use PHPUnit\Framework\TestCase;

class ContactInfoTest extends TestCase
{
    public function test_phones_are_normalized_to_one_format(): void
    {
        foreach (['081234567890', '0812 3456 7890', '0812-3456-7890', '+62 812-3456-7890', '6281234567890', '81234567890', ' (0812) 3456.7890 '] as $typed) {
            $this->assertSame('+6281234567890', ContactInfo::normalizePhone($typed), $typed);
        }

        $this->assertSame('+6561234567', ContactInfo::normalizePhone('+65 6123 4567'), 'Other country codes are kept.');
    }

    public function test_non_phones_are_rejected(): void
    {
        foreach (['', 'abc', '0812abc5678', '0812', '+', '++6281234567', '0812345678901234567', 'budi@pt.test'] as $typed) {
            $this->assertNull(ContactInfo::normalizePhone($typed), $typed);
        }
    }

    public function test_contact_accepts_a_phone_or_an_email(): void
    {
        $this->assertSame('+6281234567890', ContactInfo::normalizeContact('0812 3456 7890'));
        $this->assertSame('rina@pharma.test', ContactInfo::normalizeContact(' Rina@Pharma.test '));
        $this->assertNull(ContactInfo::normalizeContact('rina@'));
        $this->assertNull(ContactInfo::normalizeContact('call Rina'));
    }

    public function test_display_formats_indonesian_numbers_and_leaves_the_rest(): void
    {
        $this->assertSame('+62 812-3456-7890', ContactInfo::display('+6281234567890'));
        $this->assertSame('+62 812-3456-789', ContactInfo::display('+628123456789'));
        $this->assertSame('+62 812-1000-2000', ContactInfo::display('+62 812 1000 2000'), 'Older free-text numbers too.');
        $this->assertSame('+6561234567', ContactInfo::display('+6561234567'));
        $this->assertSame('rina@pharma.test', ContactInfo::display('rina@pharma.test'));
        $this->assertSame('ask the front desk', ContactInfo::display('ask the front desk'));
        $this->assertSame('', ContactInfo::display(null));
    }
}
