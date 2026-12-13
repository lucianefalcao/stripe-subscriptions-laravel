<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum CancellationOutcome: string implements HasColor, HasLabel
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

    public function getLabel(): string
    {
        return $this->label();
    }

    public function getColor(): string
    {
        return $this->retained() ? 'success' : 'danger';
    }
}
