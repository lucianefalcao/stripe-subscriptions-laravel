<?php

namespace App\Billing;

use App\Enums\BillingInterval;

final readonly class Plan
{
    /**
     * @param  list<string>  $features
     * @param  array<string, Price>  $prices  keyed by BillingInterval value
     */
    public function __construct(
        public string $key,
        public string $name,
        public string $description,
        public array $features,
        public array $prices,
    ) {}

    public function price(BillingInterval $interval): ?Price
    {
        return $this->prices[$interval->value] ?? null;
    }
}
