<?php

namespace App\Billing\Webhooks;

use App\Enums\StripeEventStatus;
use App\Models\StripeEvent;
use App\Models\Subscription;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Cashier\Cashier;
use Throwable;

/**
 * Applies one stored Stripe event to the local database.
 *
 * Safe to run more than once for the same event, and safe when Stripe
 * delivers events out of order:
 *  - an event that already finished is not applied again;
 *  - a subscription event older than the last one applied to that
 *    subscription is skipped, so a late "updated" can't undo a newer change.
 */
final class StripeEventProcessor
{
    public function __construct(private readonly CashierEventSynchronizer $synchronizer) {}

    public function process(StripeEvent $event): StripeEventStatus
    {
        try {
            return DB::transaction(function () use ($event): StripeEventStatus {
                /** @var StripeEvent $event */
                $event = StripeEvent::query()->lockForUpdate()->findOrFail($event->id);

                if ($event->isFinished()) {
                    return $event->status;
                }

                $event->increment('attempts');

                $skipReason = $this->skipReason($event);

                if ($skipReason !== null) {
                    $event->markAs(StripeEventStatus::Skipped, $skipReason);

                    return StripeEventStatus::Skipped;
                }

                $this->synchronizer->sync($event->payload);

                if ($this->isSubscriptionEvent($event)) {
                    $this->recordAppliedEvent($event);
                }

                $event->markAs(StripeEventStatus::Processed);

                return StripeEventStatus::Processed;
            });
        } catch (Throwable $e) {
            StripeEvent::query()->whereKey($event->id)->increment('attempts');
            $event->refresh()->markAs(StripeEventStatus::Failed, Str::limit($e->getMessage(), 1000));

            throw $e;
        }
    }

    private function skipReason(StripeEvent $event): ?string
    {
        if (! $this->synchronizer->handles($event->type)) {
            return 'No handler for this event type.';
        }

        $object = $event->payload['data']['object'] ?? [];
        $customerId = $event->type === 'customer.updated' || $event->type === 'customer.deleted'
            ? ($object['id'] ?? null)
            : ($object['customer'] ?? null);

        if (is_string($customerId) && Cashier::findBillable($customerId) === null) {
            return 'No local customer for '.$customerId.'.';
        }

        if ($this->isSubscriptionEvent($event) && $this->isStale($event)) {
            return 'Older than the last event applied to this subscription.';
        }

        return null;
    }

    private function isStale(StripeEvent $event): bool
    {
        $object = $event->payload['data']['object'];
        $subscription = Subscription::query()->where('stripe_id', $object['id'])->first();

        if ($subscription === null || $subscription->stripe_event_at === null) {
            return false;
        }

        if ($event->stripe_created_at->lt($subscription->stripe_event_at)) {
            return true;
        }

        // Stripe timestamps have one-second precision. Within the same second,
        // never let a non-final state bring back a subscription that ended.
        return $event->stripe_created_at->eq($subscription->stripe_event_at)
            && $subscription->stripe_status === 'canceled'
            && ($object['status'] ?? null) !== 'canceled';
    }

    private function recordAppliedEvent(StripeEvent $event): void
    {
        $object = $event->payload['data']['object'];
        $resumesAt = $object['pause_collection']['resumes_at'] ?? null;

        Subscription::query()
            ->where('stripe_id', $object['id'])
            ->update([
                'stripe_event_at' => $event->stripe_created_at,
                'pause_resumes_at' => $resumesAt !== null ? Carbon::createFromTimestamp($resumesAt) : null,
            ]);
    }

    private function isSubscriptionEvent(StripeEvent $event): bool
    {
        return str_starts_with($event->type, 'customer.subscription.');
    }
}
