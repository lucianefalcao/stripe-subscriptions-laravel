<?php

use App\Billing\BillingGateway;
use App\Billing\FakeBillingGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature', 'Unit');

/*
| No test talks to Stripe. Calls that would reach Stripe go through the
| BillingGateway, which tests replace with an in-memory fake, and webhooks
| are signed locally with the test secret from phpunit.xml.
*/

function fakeBilling(): FakeBillingGateway
{
    $fake = new FakeBillingGateway;
    app()->instance(BillingGateway::class, $fake);

    return $fake;
}

/**
 * Send a webhook to the app, signed the same way Stripe signs it.
 *
 * @param  array<string, mixed>  $payload
 * @return TestResponse<Response>
 */
function postStripeWebhook(array $payload, ?string $secret = null, ?int $timestamp = null): TestResponse
{
    $json = (string) json_encode($payload);
    $timestamp ??= time();
    $signature = hash_hmac('sha256', $timestamp.'.'.$json, $secret ?? (string) config('cashier.webhook.secret'));

    return test()->call(
        'POST',
        '/stripe/webhook',
        server: ['HTTP_STRIPE_SIGNATURE' => "t={$timestamp},v1={$signature}", 'CONTENT_TYPE' => 'application/json'],
        content: $json,
    );
}

/**
 * A customer.subscription.* event shaped like the ones Stripe sends.
 *
 * @param  array<string, mixed>  $subscription  fields to override on the subscription object
 * @return array<string, mixed>
 */
function subscriptionEvent(string $type, string $customerId, array $subscription = [], ?int $created = null): array
{
    $priceId = $subscription['price'] ?? config('billing.plans.pro.prices.monthly.id');
    unset($subscription['price']);

    return [
        'id' => 'evt_'.Str::random(16),
        'object' => 'event',
        'type' => $type,
        'created' => $created ?? now()->getTimestamp(),
        'data' => [
            'object' => array_merge([
                'id' => 'sub_test_123',
                'object' => 'subscription',
                'customer' => $customerId,
                'status' => 'active',
                'cancel_at_period_end' => false,
                'cancel_at' => null,
                'canceled_at' => null,
                'trial_end' => null,
                'pause_collection' => null,
                'metadata' => ['type' => 'default'],
                'items' => [
                    'data' => [[
                        'id' => 'si_test_123',
                        'price' => ['id' => $priceId, 'product' => 'prod_test_123'],
                        'quantity' => 1,
                        'current_period_end' => now()->addMonth()->getTimestamp(),
                    ]],
                ],
            ], $subscription),
        ],
    ];
}
