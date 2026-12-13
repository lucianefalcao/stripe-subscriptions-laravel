<?php

namespace App\Models;

use Database\Factories\SubscriptionFactory;
use Illuminate\Support\Carbon;
use Laravel\Cashier\Subscription as CashierSubscription;

/**
 * @property Carbon|null $stripe_event_at
 * @property Carbon|null $pause_resumes_at
 */
class Subscription extends CashierSubscription
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        // Cashier's own casts live in the $casts property; Laravel merges both.
        return [
            'stripe_event_at' => 'datetime',
            'pause_resumes_at' => 'datetime',
        ];
    }

    public function isPaused(): bool
    {
        return $this->pause_resumes_at !== null && $this->pause_resumes_at->isFuture();
    }

    protected static function newFactory(): SubscriptionFactory
    {
        return SubscriptionFactory::new();
    }
}
