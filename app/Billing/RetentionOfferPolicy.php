<?php

namespace App\Billing;

use App\Enums\BillingInterval;
use App\Enums\CancellationOutcome;
use App\Enums\CancellationReason;
use App\Enums\RetentionOffer;
use App\Models\Subscription;
use App\Models\User;

/**
 * Decides which retention offers a customer sees before cancelling.
 *
 * Rules:
 *  - Discount: only if a coupon is configured, and only once per customer.
 *  - Downgrade: only if a cheaper plan exists on the same billing interval.
 *  - Pause: monthly plans only, not while already paused, and at most once
 *    per cooldown window.
 * The offer that answers the customer's reason is shown first.
 */
final class RetentionOfferPolicy
{
    public function __construct(
        private readonly PlanCatalog $plans,
        private readonly ?string $couponId,
        private readonly string $couponLabel,
        private readonly int $pauseMonths,
        private readonly int $pauseCooldownMonths,
    ) {}

    /**
     * @return list<AvailableOffer>
     */
    public function offersFor(User $user, Subscription $subscription, CancellationReason $reason): array
    {
        $offers = [];

        foreach ($reason->offerPriority() as $offer) {
            $available = $this->build($offer, $user, $subscription);

            if ($available !== null) {
                $offers[] = $available;
            }
        }

        return $offers;
    }

    public function find(RetentionOffer $offer, User $user, Subscription $subscription): ?AvailableOffer
    {
        return $this->build($offer, $user, $subscription);
    }

    public function couponId(): ?string
    {
        return $this->couponId;
    }

    public function pauseMonths(): int
    {
        return $this->pauseMonths;
    }

    private function build(RetentionOffer $offer, User $user, Subscription $subscription): ?AvailableOffer
    {
        return match ($offer) {
            RetentionOffer::Discount => $this->discount($user),
            RetentionOffer::Downgrade => $this->downgrade($subscription),
            RetentionOffer::Pause => $this->pause($user, $subscription),
        };
    }

    private function discount(User $user): ?AvailableOffer
    {
        if (blank($this->couponId)) {
            return null;
        }

        $alreadyUsed = $user->cancellationAttempts()
            ->where('outcome', CancellationOutcome::Discounted)
            ->exists();

        if ($alreadyUsed) {
            return null;
        }

        return new AvailableOffer(
            RetentionOffer::Discount,
            'Stay and get '.$this->couponLabel,
            'The discount is applied to your next invoices automatically. Nothing else changes.',
        );
    }

    private function downgrade(Subscription $subscription): ?AvailableOffer
    {
        $cheaper = $this->plans->downgradeFor($subscription->stripe_price);

        if ($cheaper === null) {
            return null;
        }

        return new AvailableOffer(
            RetentionOffer::Downgrade,
            'Switch to '.$cheaper->planName.' for '.$cheaper->formattedAmount(),
            'Keep your account and data on a smaller plan. You can upgrade again at any time.',
            $cheaper,
        );
    }

    private function pause(User $user, Subscription $subscription): ?AvailableOffer
    {
        $price = $this->plans->findPrice($subscription->stripe_price);

        if ($price === null || $price->interval !== BillingInterval::Monthly || $subscription->isPaused()) {
            return null;
        }

        $pausedRecently = $user->cancellationAttempts()
            ->where('outcome', CancellationOutcome::Paused)
            ->where('resolved_at', '>=', now()->subMonths($this->pauseCooldownMonths))
            ->exists();

        if ($pausedRecently) {
            return null;
        }

        $months = $this->pauseMonths === 1 ? '1 month' : $this->pauseMonths.' months';

        return new AvailableOffer(
            RetentionOffer::Pause,
            'Pause billing for '.$months,
            'You will not be charged while paused. Billing restarts automatically on '
                .now()->addMonths($this->pauseMonths)->toFormattedDateString().'.',
        );
    }
}
