<?php

namespace App\Support;

/**
 * USD prices as printed in the sponsorship proposal (APCN2027 Sponsorship
 * Packages V3022, p. 8 "Package Pricing" and p. 16 "Additional Programs").
 * Entered as written — never converted from IDR (BR-10).
 */
final class ProposalUsdPrices
{
    /** @var array<string, int> package name => USD */
    public const PACKAGES = [
        'Diamond' => 130_000,
        'Platinum' => 100_000,
        'White Gold' => 80_000,
        'Gold' => 60_000,
        'Silver' => 40_000,
        'Bronze' => 25_000,
        'Supporting' => 13_000,
    ];

    /** @var array<string, int> item name => USD */
    public const ITEMS = [
        // "Exhibition Booth Only — USD 6,000 (IDR 108,600,000), per unit"
        'Booth 3x3m' => 6_000,
        // "Exhibitor Spotlight — USD 15,000 (IDR 271,500,000)"
        'Spotlight Session — Exhibition Gallery (20–30 min)' => 15_000,
    ];
}
