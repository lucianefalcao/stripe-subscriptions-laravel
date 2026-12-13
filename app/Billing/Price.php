<?php

namespace App\Billing;

use App\Enums\BillingInterval;

final readonly class Price
{
    public function __construct(
        public string $planKey,
        public string $planName,
        public BillingInterval $interval,
        public string $stripeId,
        public int $amount,
    ) {}

    public function formattedAmount(): string
    {
        $suffix = $this->interval === BillingInterval::Monthly ? '/month' : '/year';

        return '$'.number_format($this->amount / 100, 2).$suffix;
    }

    public function label(): string
    {
        return $this->planName.' ('.$this->interval->label().')';
    }
}
