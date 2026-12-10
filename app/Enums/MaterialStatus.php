<?php

namespace App\Enums;

enum MaterialStatus: string
{
    case Pending = 'pending';
    case Received = 'received';

    public function label(): string
    {
        return match ($this) {
            self::Pending => __('Pending'),
            self::Received => __('Received'),
        };
    }
}
