<?php

namespace Database\Factories;

use App\Enums\CancellationOutcome;
use App\Enums\CancellationReason;
use App\Enums\RetentionOffer;
use App\Models\CancellationAttempt;
use App\Models\Subscription;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CancellationAttempt>
 */
class CancellationAttemptFactory extends Factory
{
    protected $model = CancellationAttempt::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'subscription_id' => Subscription::factory(),
            'user_id' => fn (array $attributes) => Subscription::query()->whereKey($attributes['subscription_id'])->firstOrFail()->user_id,
            'reason' => fake()->randomElement(CancellationReason::cases()),
            'feedback' => fake()->optional()->sentence(),
            'stripe_price' => fn (array $attributes) => Subscription::query()->whereKey($attributes['subscription_id'])->firstOrFail()->stripe_price,
            'offers_shown' => [RetentionOffer::Discount->value, RetentionOffer::Pause->value],
        ];
    }

    public function resolved(CancellationOutcome $outcome): static
    {
        return $this->state(fn (array $attributes) => [
            'outcome' => $outcome,
            'resolved_at' => now(),
        ]);
    }
}
