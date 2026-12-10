<?php

namespace App\Enums;

/**
 * How a piece of information reached J4U (e.g. Dr. Oriza via WhatsApp).
 */
enum NoteChannel: string
{
    case WhatsApp = 'whatsapp';
    case Email = 'email';
    case Phone = 'phone';
    case Meeting = 'meeting';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::WhatsApp => 'WhatsApp',
            self::Email => __('Email'),
            self::Phone => __('Phone'),
            self::Meeting => __('Meeting'),
            self::Other => __('Other'),
        };
    }

    /**
     * @return list<array{id: string, name: string}>
     */
    public static function options(): array
    {
        return array_map(
            fn (self $channel): array => ['id' => $channel->value, 'name' => $channel->label()],
            self::cases(),
        );
    }
}
