<?php

namespace App\DTOs\Catalog;

use App\Enums\ItemSharing;

/**
 * Plain data carrier for catalog item create/update.
 */
final readonly class ItemData
{
    public function __construct(
        public string $name,
        public ?string $type,
        public ?ItemSharing $sharing,
        public ?int $quota,
        public ?string $defaultPrice,
        public bool $requiresMaterial,
        public ?string $priceUsd = null,
    ) {}
}
