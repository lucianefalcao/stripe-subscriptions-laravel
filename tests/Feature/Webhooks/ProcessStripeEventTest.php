<?php

use App\Billing\Webhooks\CashierEventSynchronizer;
use App\Billing\Webhooks\StripeEventProcessor;
use App\Enums\StripeEventStatus;
use App\Models\StripeEvent;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Support\Facades\Queue;

/*
| These tests run the real processing (the queue is "sync" in tests) and use
| Cashier's own handlers. STRIPE_SECRET is empty in phpunit.xml, so any call
| to the Stripe API would fail: these pass only because none is made.
*/

beforeEach(function () {
    $this->user = User::factory()->create(['stripe_id' => 'cus_123']);
});

function storedEvent(string $stripeEventId): StripeEvent
{
    return StripeEvent::query()->where('stripe_event_id', $stripeEventId)->sole();
}

it('creates the local subscription from customer.subscription.created', function () {
    $event = subscriptionEvent('customer.subscription.created', 'cus_123');

    postStripeWebhook($event)->assertOk();

    $subscription = $this->user->fresh()->billingSubscription();
    expect($subscription)->not->toBeNull()
        ->and($subscription->stripe_id)->toBe('sub_test_123')
        ->and($subscription->stripe_status)->toBe('active')
        ->and($subscription->stripe_price)->toBe(config('billing.plans.pro.prices.monthly.id'))
        ->and($subscription->items)->toHaveCount(1)
        ->and($subscription->stripe_event_at->getTimestamp())->toBe($event['created']);

    expect(storedEvent($event['id'])->status)->toBe(StripeEventStatus::Processed);
});

it('sets the end date of a subscription cancelled at period end without calling Stripe', function () {
    $periodEnd = now()->addDays(12)->startOfSecond();
    postStripeWebhook(subscriptionEvent('customer.subscription.created', 'cus_123', created: 100));

    postStripeWebhook(subscriptionEvent('customer.subscription.updated', 'cus_123', [
        'cancel_at_period_end' => true,
        'items' => ['data' => [[
            'id' => 'si_test_123',
            'price' => ['id' => config('billing.plans.pro.prices.monthly.id'), 'product' => 'prod_test_123'],
            'quantity' => 1,
            'current_period_end' => $periodEnd->getTimestamp(),
        ]]],
    ], created: 200))->assertOk();

    $subscription = Subscription::sole();
    expect($subscription->ends_at->equalTo($periodEnd))->toBeTrue()
        ->and($subscription->onGracePeriod())->toBeTrue();
});

it('applies a newer update that arrives before the created event, then skips the late created event', function () {
    $updated = subscriptionEvent('customer.subscription.updated', 'cus_123', [
        'price' => config('billing.plans.starter.prices.monthly.id'),
    ], created: 200);
    $created = subscriptionEvent('customer.subscription.created', 'cus_123', created: 100);

    postStripeWebhook($updated)->assertOk();
    postStripeWebhook($created)->assertOk();

    expect(Subscription::sole()->stripe_price)->toBe(config('billing.plans.starter.prices.monthly.id'))
        ->and(storedEvent($created['id'])->status)->toBe(StripeEventStatus::Skipped);
});

it('skips an update that is older than the last one applied', function () {
    postStripeWebhook(subscriptionEvent('customer.subscription.updated', 'cus_123', ['status' => 'past_due'], created: 300));
    $late = subscriptionEvent('customer.subscription.updated', 'cus_123', ['status' => 'active'], created: 250);

    postStripeWebhook($late)->assertOk();

    expect(Subscription::sole()->stripe_status)->toBe('past_due')
        ->and(storedEvent($late['id'])->status)->toBe(StripeEventStatus::Skipped)
        ->and(storedEvent($late['id'])->error)->toContain('Older than');
});

it('does not bring back a cancelled subscription with an update from the same second', function () {
    postStripeWebhook(subscriptionEvent('customer.subscription.created', 'cus_123', created: 100));
    postStripeWebhook(subscriptionEvent('customer.subscription.deleted', 'cus_123', ['status' => 'canceled'], created: 200));
    $sameSecond = subscriptionEvent('customer.subscription.updated', 'cus_123', ['status' => 'active'], created: 200);

    postStripeWebhook($sameSecond);

    $subscription = Subscription::sole();
    expect($subscription->stripe_status)->toBe('canceled')
        ->and($subscription->ended())->toBeTrue()
        ->and(storedEvent($sameSecond['id'])->status)->toBe(StripeEventStatus::Skipped);
});

it('records when a paused subscription resumes', function () {
    $resumesAt = now()->addMonth()->startOfSecond();

    postStripeWebhook(subscriptionEvent('customer.subscription.updated', 'cus_123', [
        'pause_collection' => ['behavior' => 'void', 'resumes_at' => $resumesAt->getTimestamp()],
    ]));

    $subscription = Subscription::sole();
    expect($subscription->isPaused())->toBeTrue()
        ->and($subscription->pause_resumes_at->equalTo($resumesAt))->toBeTrue();
});

it('skips events for customers that are not in this app', function () {
    $event = subscriptionEvent('customer.subscription.created', 'cus_unknown');

    postStripeWebhook($event)->assertOk();

    expect(Subscription::count())->toBe(0)
        ->and(storedEvent($event['id'])->status)->toBe(StripeEventStatus::Skipped)
        ->and(storedEvent($event['id'])->error)->toContain('cus_unknown');
});

it('skips event types the app does not handle', function () {
    $event = ['id' => 'evt_charge', 'object' => 'event', 'type' => 'charge.refunded', 'created' => time(), 'data' => ['object' => ['id' => 'ch_1']]];

    postStripeWebhook($event)->assertOk();

    expect(storedEvent('evt_charge')->status)->toBe(StripeEventStatus::Skipped);
});

it('does nothing when the same stored event is processed twice', function () {
    $event = subscriptionEvent('customer.subscription.created', 'cus_123');
    postStripeWebhook($event);
    $stored = storedEvent($event['id']);

    $status = app(StripeEventProcessor::class)->process($stored);

    expect($status)->toBe(StripeEventStatus::Processed)
        ->and($stored->fresh()->attempts)->toBe(1)
        ->and(Subscription::count())->toBe(1);
});

it('marks a failing event as failed and processes it on retry', function () {
    Queue::fake();
    $event = subscriptionEvent('customer.subscription.created', 'cus_123');
    postStripeWebhook($event);
    $stored = storedEvent($event['id']);

    $broken = Mockery::mock(CashierEventSynchronizer::class)->makePartial();
    $broken->shouldReceive('sync')->andThrow(new RuntimeException('Database went away'));

    expect(fn () => (new StripeEventProcessor($broken))->process($stored))->toThrow(RuntimeException::class);

    $stored->refresh();
    expect($stored->status)->toBe(StripeEventStatus::Failed)
        ->and($stored->error)->toBe('Database went away')
        ->and($stored->attempts)->toBe(1);

    $stored->retry();
    app(StripeEventProcessor::class)->process($stored);

    expect($stored->fresh()->status)->toBe(StripeEventStatus::Processed)
        ->and(Subscription::count())->toBe(1);
});
