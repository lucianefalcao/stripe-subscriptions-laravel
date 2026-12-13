<?php

use App\Jobs\ProcessStripeEvent;
use App\Models\StripeEvent;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Support\Facades\Queue;

beforeEach(fn () => Queue::fake());

it('stores a signed event and queues it for processing', function () {
    $payload = subscriptionEvent('customer.subscription.updated', 'cus_123');

    postStripeWebhook($payload)->assertOk()->assertSee('Queued.');

    $event = StripeEvent::sole();
    expect($event->stripe_event_id)->toBe($payload['id'])
        ->and($event->type)->toBe('customer.subscription.updated')
        ->and($event->status->value)->toBe('pending');

    Queue::assertPushed(ProcessStripeEvent::class, fn (ProcessStripeEvent $job) => $job->stripeEventId === $event->id);
});

it('ignores a duplicate delivery of the same event', function () {
    $payload = subscriptionEvent('customer.subscription.updated', 'cus_123');

    postStripeWebhook($payload)->assertOk();
    postStripeWebhook($payload)->assertOk()->assertSee('Duplicate event ignored.');

    expect(StripeEvent::count())->toBe(1);
    Queue::assertPushed(ProcessStripeEvent::class, 1);
});

it('rejects a request with a wrong signature', function () {
    postStripeWebhook(subscriptionEvent('customer.subscription.updated', 'cus_123'), secret: 'whsec_someone_else')
        ->assertStatus(400);

    expect(StripeEvent::count())->toBe(0);
    Queue::assertNothingPushed();
});

it('rejects a request without a signature', function () {
    $this->postJson('/stripe/webhook', subscriptionEvent('customer.subscription.updated', 'cus_123'))
        ->assertStatus(400);

    expect(StripeEvent::count())->toBe(0);
});

it('rejects a replayed request with an old timestamp', function () {
    postStripeWebhook(subscriptionEvent('customer.subscription.updated', 'cus_123'), timestamp: time() - 3600)
        ->assertStatus(400);

    expect(StripeEvent::count())->toBe(0);
});

it('refuses to accept webhooks when no signing secret is configured', function () {
    config(['cashier.webhook.secret' => null]);

    postStripeWebhook(subscriptionEvent('customer.subscription.updated', 'cus_123'), secret: 'anything')
        ->assertStatus(500);

    expect(StripeEvent::count())->toBe(0);
});

it('forgets the event when it cannot be queued, so Stripe sends it again', function () {
    $this->mock(Dispatcher::class)->shouldReceive('dispatch')->andThrow(new RuntimeException('Queue is down'));
    $this->withoutExceptionHandling();

    expect(fn () => postStripeWebhook(subscriptionEvent('customer.subscription.updated', 'cus_123')))
        ->toThrow(RuntimeException::class, 'Queue is down');

    expect(StripeEvent::count())->toBe(0);
});
