<?php

use App\Billing\PlanCatalog;
use App\Enums\BillingInterval;

beforeEach(fn () => $this->plans = app(PlanCatalog::class));

it('finds a price by its Stripe id', function () {
    $price = $this->plans->findPrice(config('billing.plans.pro.prices.yearly.id'));

    expect($price->planKey)->toBe('pro')
        ->and($price->interval)->toBe(BillingInterval::Yearly)
        ->and($price->formattedAmount())->toBe('$290.00/year');
});

it('returns null for a price it does not know', function () {
    expect($this->plans->findPrice('price_unknown'))->toBeNull()
        ->and($this->plans->findPrice(null))->toBeNull();
});

it('offers a downgrade to the cheaper plan on the same interval', function () {
    $downgrade = $this->plans->downgradeFor(config('billing.plans.pro.prices.yearly.id'));

    expect($downgrade->stripeId)->toBe(config('billing.plans.starter.prices.yearly.id'));
});

it('has no downgrade from the cheapest plan', function () {
    expect($this->plans->downgradeFor(config('billing.plans.starter.prices.monthly.id')))->toBeNull();
});
