<?php

namespace App\Billing;

use App\Enums\RetentionOffer;

final readonly class AvailableOffer
{
    public function __construct(
        public RetentionOffer $offer,
        public string $headline,
        public string $description,
        public ?Price $downgradeTo = null,
    ) {}
}
