<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum CancellationReason: string implements HasLabel
{
    case TooExpensive = 'too_expensive';
    case NotUsingEnough = 'not_using_enough';
    case MissingFeature = 'missing_feature';
    case Temporary = 'temporary';
    case SwitchingProduct = 'switching_product';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::TooExpensive => 'It is too expensive',
            self::NotUsingEnough => 'I am not using it enough',
            self::MissingFeature => 'It is missing a feature I need',
            self::Temporary => 'I only need a break',
            self::SwitchingProduct => 'I am switching to another product',
            self::Other => 'Something else',
        };
    }

    /**
     * The order in which retention offers are shown for this reason.
     * The offer that answers the customer's reason comes first.
     *
     * @return list<RetentionOffer>
     */
    public function offerPriority(): array
    {
        return match ($this) {
            self::TooExpensive => [RetentionOffer::Discount, RetentionOffer::Downgrade, RetentionOffer::Pause],
            self::NotUsingEnough => [RetentionOffer::Downgrade, RetentionOffer::Pause, RetentionOffer::Discount],
            self::Temporary => [RetentionOffer::Pause, RetentionOffer::Discount, RetentionOffer::Downgrade],
            self::MissingFeature, self::SwitchingProduct, self::Other => [RetentionOffer::Discount, RetentionOffer::Pause, RetentionOffer::Downgrade],
        };
    }

    public function getLabel(): string
    {
        return $this->label();
    }
}
