<?php

namespace App\Billing;

use App\Enums\BillingInterval;
use Illuminate\Support\Collection;

/**
 * Reads the plans from config/billing.php. Plans are kept in config
 * (not the database) because they must match prices that exist in Stripe.
 */
final class PlanCatalog
{
    /** @var Collection<int, Plan> */
    private Collection $plans;

    /**
     * @param  array<string, array{name: string, description: string, features: list<string>, prices: array<string, array{id: string, amount: int}>}>  $config
     */
    public function __construct(array $config)
    {
        $this->plans = collect($config)
            ->map(function (array $plan, string $key): Plan {
                $prices = [];

                foreach ($plan['prices'] as $interval => $price) {
                    $prices[$interval] = new Price(
                        planKey: $key,
                        planName: $plan['name'],
                        interval: BillingInterval::from($interval),
                        stripeId: $price['id'],
                        amount: $price['amount'],
                    );
                }

                return new Plan($key, $plan['name'], $plan['description'], $plan['features'], $prices);
            })
            ->values();
    }

    /**
     * @return Collection<int, Plan>
     */
    public function all(): Collection
    {
        return $this->plans;
    }

    public function find(string $key): ?Plan
    {
        return $this->plans->first(fn (Plan $plan): bool => $plan->key === $key);
    }

    public function findPrice(?string $stripePriceId): ?Price
    {
        if ($stripePriceId === null) {
            return null;
        }

        foreach ($this->plans as $plan) {
            foreach ($plan->prices as $price) {
                if ($price->stripeId === $stripePriceId) {
                    return $price;
                }
            }
        }

        return null;
    }

    /**
     * The next cheaper plan on the same billing interval, if there is one.
     */
    public function downgradeFor(?string $stripePriceId): ?Price
    {
        $current = $this->findPrice($stripePriceId);

        if ($current === null) {
            return null;
        }

        return $this->plans
            ->map(fn (Plan $plan): ?Price => $plan->price($current->interval))
            ->filter(fn (?Price $price): bool => $price !== null && $price->amount < $current->amount)
            ->sortByDesc(fn (Price $price): int => $price->amount)
            ->first();
    }
}
