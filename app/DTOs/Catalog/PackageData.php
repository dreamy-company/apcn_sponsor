<?php

namespace App\DTOs\Catalog;

/**
 * Plain data carrier for package create/update.
 */
final readonly class PackageData
{
    /**
     * @param  list<int>  $itemIds
     * @param  array<int, int|null>  $itemQuantities  item id => units (null = shared inclusion)
     */
    public function __construct(
        public string $name,
        public string $defaultPrice,
        public ?int $quota,
        public array $itemIds,
        public array $itemQuantities = [],
        public ?string $priceUsd = null,
    ) {}
}
