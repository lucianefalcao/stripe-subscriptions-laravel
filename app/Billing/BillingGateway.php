<?php

namespace App\Billing;

use App\Enums\CancellationReason;
use App\Models\User;
use Carbon\CarbonInterface;
use Laravel\Cashier\Subscription;

/**
 * Every call that leaves the app for Stripe goes through this interface.
 *
 * The app talks to StripeBillingGateway (backed by Laravel Cashier) in
 * production, and tests swap in FakeBillingGateway, so the test suite
 * never needs network access or Stripe keys.
 */
interface BillingGateway
{
    /**
     * Start a Stripe Checkout session for a new subscription and return its URL.
     */
    public function checkoutUrl(User $user, Price $price, string $successUrl, string $cancelUrl): string;

    /**
     * Return a Stripe Billing Portal URL where the customer manages cards and invoices.
     */
    public function billingPortalUrl(User $user, string $returnUrl): string;

    public function swap(Subscription $subscription, Price $price): void;

    public function pause(Subscription $subscription, CarbonInterface $resumesAt): void;

    public function applyCoupon(Subscription $subscription, string $couponId): void;

    /**
     * Cancel at the end of the current period. The customer keeps access until then.
     */
    public function cancelAtPeriodEnd(Subscription $subscription, CancellationReason $reason, ?string $feedback): void;

    /**
     * Undo a cancellation while the subscription is still in its grace period.
     */
    public function resume(Subscription $subscription): void;
}
