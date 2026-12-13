<?php

namespace App\Enums;

enum RetentionOffer: string
{
    case Pause = 'pause';
    case Downgrade = 'downgrade';
    case Discount = 'discount';

    public function label(): string
    {
        return match ($this) {
            self::Pause => 'Pause',
            self::Downgrade => 'Downgrade',
            self::Discount => 'Discount',
        };
    }
}
