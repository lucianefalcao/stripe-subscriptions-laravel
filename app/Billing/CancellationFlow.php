<?php

namespace App\Billing;

use App\Enums\CancellationOutcome;
use App\Enums\CancellationReason;
use App\Enums\RetentionOffer;
use App\Models\CancellationAttempt;
use App\Models\Subscription;
use App\Models\User;
use InvalidArgumentException;

/**
 * The cancel flow, in three steps:
 *  1. start(): the customer says why they want to cancel; we record the
 *     attempt and the offers we are about to show;
 *  2. accept(): they take one of the offers (pause, downgrade, discount);
 *  3. cancel(): or they confirm the cancellation, which takes effect at
 *     the end of the paid period.
 */
final class CancellationFlow
{
    public function __construct(
        private readonly BillingGateway $gateway,
        private readonly RetentionOfferPolicy $offers,
    ) {}

    public function start(User $user, Subscription $subscription, CancellationReason $reason, ?string $feedback): CancellationAttempt
    {
        $offers = $this->offers->offersFor($user, $subscription, $reason);

        return $user->cancellationAttempts()->create([
            'subscription_id' => $subscription->id,
            'reason' => $reason,
            'feedback' => $feedback,
            'stripe_price' => $subscription->stripe_price,
            'offers_shown' => array_map(fn (AvailableOffer $offer): string => $offer->offer->value, $offers),
        ]);
    }

    /**
     * @return list<AvailableOffer>
     */
    public function offersFor(CancellationAttempt $attempt): array
    {
        $subscription = $this->subscriptionOf($attempt);

        return array_values(array_filter(
            $this->offers->offersFor($attempt->user, $subscription, $attempt->reason),
            fn (AvailableOffer $offer): bool => $attempt->offered($offer->offer),
        ));
    }

    public function accept(CancellationAttempt $attempt, RetentionOffer $offer): CancellationOutcome
    {
        $this->ensureOpen($attempt);

        $subscription = $this->subscriptionOf($attempt);
        $available = $attempt->offered($offer)
            ? $this->offers->find($offer, $attempt->user, $subscription)
            : null;

        if ($available === null) {
            throw new InvalidArgumentException('This offer is not available for this cancellation.');
        }

        // The Stripe call goes first: if it fails, the attempt stays open
        // and the customer can try again or choose something else.
        match ($offer) {
            RetentionOffer::Pause => $this->gateway->pause($subscription, now()->addMonths($this->offers->pauseMonths())),
            RetentionOffer::Downgrade => $this->gateway->swap($subscription, $available->downgradeTo ?? throw new InvalidArgumentException('No downgrade target.')),
            RetentionOffer::Discount => $this->gateway->applyCoupon($subscription, (string) $this->offers->couponId()),
        };

        $outcome = CancellationOutcome::fromOffer($offer);
        $attempt->resolve($outcome);

        return $outcome;
    }

    public function cancel(CancellationAttempt $attempt): void
    {
        $this->ensureOpen($attempt);

        $this->gateway->cancelAtPeriodEnd($this->subscriptionOf($attempt), $attempt->reason, $attempt->feedback);

        $attempt->resolve(CancellationOutcome::Cancelled);
    }

    private function subscriptionOf(CancellationAttempt $attempt): Subscription
    {
        $subscription = $attempt->subscription;

        if ($subscription === null) {
            throw new InvalidArgumentException('The subscription for this cancellation no longer exists.');
        }

        return $subscription;
    }

    private function ensureOpen(CancellationAttempt $attempt): void
    {
        if ($attempt->outcome !== null) {
            throw new InvalidArgumentException('This cancellation was already resolved.');
        }
    }
}
