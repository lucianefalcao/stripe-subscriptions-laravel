<?php

namespace App\Jobs;

use App\Billing\Webhooks\StripeEventProcessor;
use App\Models\StripeEvent;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class ProcessStripeEvent implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    public function __construct(public readonly int $stripeEventId) {}

    /**
     * Retry with growing gaps so a short outage (database, Stripe) can recover.
     *
     * @return list<int>
     */
    public function backoff(): array
    {
        return [10, 60, 300, 900];
    }

    public function handle(StripeEventProcessor $processor): void
    {
        $event = StripeEvent::query()->find($this->stripeEventId);

        if ($event !== null) {
            $processor->process($event);
        }
    }
}
