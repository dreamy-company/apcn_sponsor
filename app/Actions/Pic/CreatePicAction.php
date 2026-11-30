<?php

namespace App\Actions\Pic;

use App\DTOs\Pic\PicData;
use App\Models\Pic;
use Illuminate\Support\Facades\DB;

class CreatePicAction
{
    /**
     * Create a sponsor PIC (name + normalized phone number).
     */
    public function execute(PicData $data): Pic
    {
        return DB::transaction(fn (): Pic => Pic::create([
            'name' => $data->name,
            'phone' => $data->phone,
        ]));
    }
}
