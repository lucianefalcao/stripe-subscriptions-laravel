<?php

namespace App\Enums;

enum CancellationOutcome: string
{
    case Paused = 'paused';
    case Downgraded = 'downgraded';
    case Discounted = 'discounted';
    case Cancelled = 'cancelled';

    public static function fromOffer(RetentionOffer $offer): self
    {
        return match ($offer) {
            RetentionOffer::Pause => self::Paused,
            RetentionOffer::Downgrade => self::Downgraded,
            RetentionOffer::Discount => self::Discounted,
        };
    }

    public function retained(): bool
    {
        return $this !== self::Cancelled;
    }

    public function label(): string
    {
        return ucfirst($this->value);
    }
}
