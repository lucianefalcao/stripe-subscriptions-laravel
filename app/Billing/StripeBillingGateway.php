<?php

namespace App\Billing;

use App\Enums\CancellationReason;
use App\Models\User;
use Carbon\CarbonInterface;
use Laravel\Cashier\Subscription;

final class StripeBillingGateway implements BillingGateway
{
    public function __construct(private readonly string $subscriptionType) {}

    public function checkoutUrl(User $user, Price $price, string $successUrl, string $cancelUrl): string
    {
        $checkout = $user->newSubscription($this->subscriptionType, $price->stripeId)
            ->checkout([
                'success_url' => $successUrl,
                'cancel_url' => $cancelUrl,
                'allow_promotion_codes' => true,
            ]);

        return (string) $checkout->asStripeCheckoutSession()->url;
    }

    public function billingPortalUrl(User $user, string $returnUrl): string
    {
        return $user->billingPortalUrl($returnUrl);
    }

    public function swap(Subscription $subscription, Price $price): void
    {
        // Downgrades take effect without an immediate charge; the price
        // difference is settled on the next invoice.
        $subscription->swap($price->stripeId);
    }

    public function pause(Subscription $subscription, CarbonInterface $resumesAt): void
    {
        // "void" keeps the subscription active but voids the invoices
        // created while paused, so the customer is not charged.
        $subscription->updateStripeSubscription([
            'pause_collection' => [
                'behavior' => 'void',
                'resumes_at' => $resumesAt->getTimestamp(),
            ],
        ]);

        // The customer.subscription.updated webhook confirms this later.
        $subscription->forceFill(['pause_resumes_at' => $resumesAt])->save();
    }

    public function applyCoupon(Subscription $subscription, string $couponId): void
    {
        $subscription->applyCoupon($couponId);
    }

    public function cancelAtPeriodEnd(Subscription $subscription, CancellationReason $reason, ?string $feedback): void
    {
        $subscription->cancel([
            'cancellation_details' => array_filter([
                'feedback' => self::stripeFeedback($reason),
                'comment' => $feedback,
            ]),
        ]);
    }

    public function resume(Subscription $subscription): void
    {
        $subscription->resume();
    }

    /**
     * Map our reasons to the values Stripe accepts in cancellation_details.feedback,
     * so cancellations also show up correctly in Stripe's own reports.
     */
    private static function stripeFeedback(CancellationReason $reason): string
    {
        return match ($reason) {
            CancellationReason::TooExpensive => 'too_expensive',
            CancellationReason::NotUsingEnough, CancellationReason::Temporary => 'unused',
            CancellationReason::MissingFeature => 'missing_features',
            CancellationReason::SwitchingProduct => 'switched_service',
            CancellationReason::Other => 'other',
        };
    }
}
