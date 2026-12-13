<?php

namespace Database\Factories;

use App\Models\Subscription;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Subscription>
 */
class SubscriptionFactory extends Factory
{
    protected $model = Subscription::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->customer(),
            'type' => 'default',
            'stripe_id' => 'sub_'.Str::random(14),
            'stripe_status' => 'active',
            'stripe_price' => config('billing.plans.pro.prices.monthly.id'),
            'quantity' => 1,
        ];
    }

    public function onPrice(string $planKey, string $interval): static
    {
        return $this->state(fn (array $attributes) => [
            'stripe_price' => config("billing.plans.{$planKey}.prices.{$interval}.id"),
        ]);
    }

    public function cancelled(): static
    {
        return $this->state(fn (array $attributes) => [
            'ends_at' => now()->addWeeks(2),
        ]);
    }

    public function configure(): static
    {
        return $this->afterCreating(function (Subscription $subscription): void {
            $subscription->items()->create([
                'stripe_id' => 'si_'.Str::random(14),
                'stripe_product' => 'prod_'.Str::random(14),
                'stripe_price' => $subscription->stripe_price,
                'quantity' => 1,
            ]);
        });
    }
}
