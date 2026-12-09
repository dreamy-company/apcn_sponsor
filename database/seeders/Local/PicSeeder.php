<?php

namespace Database\Seeders\Local;

use App\Models\Pic;
use Illuminate\Database\Seeder;

/**
 * pics: the PIC dropdown of the deal form (fake people).
 */
class PicSeeder extends Seeder
{
    /** @var list<array{name: string, phone: string}> */
    public const PICS = [
        ['name' => 'Rina Wijaya', 'phone' => '+628129000100'],
        ['name' => 'Agus Salim', 'phone' => '+628129000200'],
        ['name' => 'Dewi Kartika', 'phone' => '+628139100200'],
        ['name' => 'Sarah Thompson', 'phone' => '+447700900123'],
        ['name' => 'Kenji Tan', 'phone' => '+6581234567'],
    ];

    public function run(): void
    {
        foreach (self::PICS as $pic) {
            Pic::firstOrCreate(['name' => $pic['name']], ['phone' => $pic['phone']]);
        }
    }
}
