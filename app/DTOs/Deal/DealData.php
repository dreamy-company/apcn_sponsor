<?php

namespace App\DTOs\Deal;

use App\Enums\Currency;

/**
 * Plain data carrier for deal creation/update. No Model dependencies.
 */
final readonly class DealData
{
    /**
     * @param  int  $doctorId  Doctor who initiated the deal (the lead).
     * @param  string  $companyName  Sponsor company name.
     * @param  string  $picName  Sponsor PIC name.
     * @param  string  $picContact  Sponsor PIC contact.
     * @param  int|null  $packageId  Base package (tier), if any.
     * @param  string  $finalPrice  Agreed final price, in $currency.
     * @param  array<int, array{item_id: int, is_addon: bool, custom_price: string|null}>  $items
     * @param  array<int, array{id?: int|string|null, description: string, due_date: string, amount: string}>  $paymentTerms  `id` = existing term to keep (edit only)
     * @param  list<int>  $coDoctorIds  Other doctors on the deal.
     */
    public function __construct(
        public int $doctorId,
        public string $companyName,
        public string $picName,
        public string $picContact,
        public ?int $packageId,
        public string $finalPrice,
        public array $items,
        public array $paymentTerms,
        public Currency $currency = Currency::IDR,
        public array $coDoctorIds = [],
    ) {}
}
