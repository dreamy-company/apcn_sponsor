<?php

namespace App\Enums;

enum ItemSharing: string
{
    case Sole = 'sole';
    case Co = 'co';
    case Shared = 'shared';
    case Rotating = 'rotating';

    public function label(): string
    {
        return match ($this) {
            self::Sole => 'Sole',
            self::Co => 'Co-sponsorship',
            self::Shared => 'Shared',
            self::Rotating => 'Rotating',
        };
    }

    /**
     * daisyUI badge colour used to render this sharing model.
     */
    public function tone(): string
    {
        return match ($this) {
            self::Sole => 'badge-primary',
            self::Co => 'badge-info',
            self::Shared => 'badge-ghost',
            self::Rotating => 'badge-accent',
        };
    }
}
