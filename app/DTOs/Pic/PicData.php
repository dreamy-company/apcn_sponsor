<?php

namespace App\DTOs\Pic;

/**
 * Plain data carrier for sponsor PIC creation.
 */
final readonly class PicData
{
    public function __construct(
        public string $name,
        public string $phone,
    ) {}
}
