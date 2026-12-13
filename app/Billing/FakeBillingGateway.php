<?php

namespace App\Billing;

use App\Enums\CancellationReason;
use App\Models\Subscription;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Str;
use Laravel\Cashier\Subscription as CashierSubscription;

/**
 * An in-memory stand-in for Stripe.
 *
 * Used by the test suite, and by local demos when BILLING_GATEWAY=fake,
 * so the whole flow can be clicked through without Stripe keys.
 * It records every call and applies the same local changes Cashier would.
 */
final class FakeBillingGateway implements BillingGateway
{
    /** @var list<array{0: string, 1: array<string, mixed>}> */
    private array $calls = [];

    public function __construct(private readonly string $subscriptionType = 'default') {}

    public function checkoutUrl(User $user, Price $price, string $successUrl, string $cancelUrl): string
    {
        $this->record('checkout', ['user' => $user->id, 'price' => $price->stripeId]);

        // A real checkout ends with a customer.subscription.created webhook.
        // Here the subscription is created right away.
        $user->forceFill(['stripe_id' => $user->stripe_id ?? 'cus_fake_'.Str::random(10)])->save();

        $subscription = Subscription::query()->create([
            'user_id' => $user->id,
            'type' => $this->subscriptionType,
            'stripe_id' => 'sub_fake_'.Str::random(10),
            'stripe_status' => 'active',
            'stripe_price' => $price->stripeId,
            'quantity' => 1,
        ]);

        $subscription->items()->create([
            'stripe_id' => 'si_fake_'.Str::random(10),
            'stripe_product' => 'prod_fake_'.$price->planKey,
            'stripe_price' => $price->stripeId,
            'quantity' => 1,
        ]);

        return $successUrl;
    }

    public function billingPortalUrl(User $user, string $returnUrl): string
    {
        $this->record('billingPortal', ['user' => $user->id]);

        return $returnUrl;
    }

    public function swap(CashierSubscription $subscription, Price $price): void
    {
        $this->record('swap', ['subscription' => $subscription->stripe_id, 'price' => $price->stripeId]);

        $subscription->forceFill(['stripe_price' => $price->stripeId])->save();
        $subscription->items()->update(['stripe_price' => $price->stripeId]);
    }

    public function pause(CashierSubscription $subscription, CarbonInterface $resumesAt): void
    {
        $this->record('pause', ['subscription' => $subscription->stripe_id, 'resumes_at' => $resumesAt->getTimestamp()]);

        $subscription->forceFill(['pause_resumes_at' => $resumesAt])->save();
    }

    public function applyCoupon(CashierSubscription $subscription, string $couponId): void
    {
        $this->record('applyCoupon', ['subscription' => $subscription->stripe_id, 'coupon' => $couponId]);
    }

    public function cancelAtPeriodEnd(CashierSubscription $subscription, CancellationReason $reason, ?string $feedback): void
    {
        $this->record('cancel', ['subscription' => $subscription->stripe_id, 'reason' => $reason->value, 'feedback' => $feedback]);

        $subscription->forceFill(['ends_at' => now()->addMonth()])->save();
    }

    public function resume(CashierSubscription $subscription): void
    {
        $this->record('resume', ['subscription' => $subscription->stripe_id]);

        $subscription->forceFill(['ends_at' => null])->save();
    }

    /**
     * @return list<array{0: string, 1: array<string, mixed>}>
     */
    public function calls(?string $method = null): array
    {
        if ($method === null) {
            return $this->calls;
        }

        return array_values(array_filter($this->calls, fn (array $call): bool => $call[0] === $method));
    }

    /**
     * @param  array<string, mixed>  $arguments
     */
    private function record(string $method, array $arguments): void
    {
        $this->calls[] = [$method, $arguments];
    }
}
