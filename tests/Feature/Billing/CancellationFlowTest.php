<?php

use App\Enums\CancellationOutcome;
use App\Models\CancellationAttempt;
use App\Models\Subscription;
use App\Models\User;

beforeEach(function () {
    $this->billing = fakeBilling();
    $this->subscription = Subscription::factory()->onPrice('pro', 'monthly')->create();
    $this->user = $this->subscription->owner;
});

function startCancellation(User $user, string $reason, ?string $feedback = null): CancellationAttempt
{
    test()->actingAs($user)
        ->post('/billing/cancel', ['reason' => $reason, 'feedback' => $feedback])
        ->assertRedirect();

    return CancellationAttempt::query()->latest('id')->firstOrFail();
}

it('asks for a reason first', function () {
    $this->actingAs($this->user)
        ->get('/billing/cancel')
        ->assertOk()
        ->assertSee('It is too expensive');
});

it('has no cancel flow without an active subscription', function () {
    $this->actingAs(User::factory()->create())->get('/billing/cancel')->assertNotFound();
});

it('records the attempt and shows the offers that fit the reason', function () {
    $attempt = startCancellation($this->user, 'too_expensive', 'Budget cuts');

    expect($attempt->offers_shown)->toBe(['discount', 'downgrade', 'pause'])
        ->and($attempt->feedback)->toBe('Budget cuts')
        ->and($attempt->outcome)->toBeNull();

    $this->actingAs($this->user)
        ->get(route('billing.cancel.offers', $attempt))
        ->assertOk()
        ->assertSeeInOrder(['30% off your next 3 months', 'Switch to Starter', 'Pause billing']);
});

it('applies the retention coupon when the customer takes the discount', function () {
    $attempt = startCancellation($this->user, 'too_expensive');

    $this->actingAs($this->user)
        ->post(route('billing.cancel.accept', [$attempt, 'discount']))
        ->assertRedirect('/billing');

    expect($this->billing->calls('applyCoupon')[0][1]['coupon'])->toBe('retention_30_off_3_months')
        ->and($this->billing->calls('cancel'))->toBeEmpty()
        ->and($attempt->fresh()->outcome)->toBe(CancellationOutcome::Discounted);
});

it('moves the customer to the cheaper plan when they take the downgrade', function () {
    $attempt = startCancellation($this->user, 'not_using_enough');

    $this->actingAs($this->user)->post(route('billing.cancel.accept', [$attempt, 'downgrade']));

    expect($this->subscription->fresh()->stripe_price)->toBe(config('billing.plans.starter.prices.monthly.id'))
        ->and($attempt->fresh()->outcome)->toBe(CancellationOutcome::Downgraded);
});

it('pauses billing for a month when the customer takes the pause', function () {
    $this->freezeSecond();
    $attempt = startCancellation($this->user, 'temporary');

    $this->actingAs($this->user)->post(route('billing.cancel.accept', [$attempt, 'pause']));

    expect($this->billing->calls('pause')[0][1]['resumes_at'])->toBe(now()->addMonth()->getTimestamp())
        ->and($this->subscription->fresh()->isPaused())->toBeTrue()
        ->and($attempt->fresh()->outcome)->toBe(CancellationOutcome::Paused);
});

it('refuses an offer that was not shown', function () {
    $yearly = Subscription::factory()->onPrice('pro', 'yearly')->create();
    $attempt = startCancellation($yearly->owner, 'temporary');

    expect($attempt->offers_shown)->not->toContain('pause');

    $this->actingAs($yearly->owner)
        ->post(route('billing.cancel.accept', [$attempt, 'pause']))
        ->assertRedirect(route('billing.cancel.offers', $attempt))
        ->assertSessionHasErrors('offer');

    expect($this->billing->calls('pause'))->toBeEmpty()
        ->and($attempt->fresh()->outcome)->toBeNull();
});

it('cancels at period end and passes the reason to Stripe', function () {
    $attempt = startCancellation($this->user, 'switching_product', 'Moving to an in-house tool');

    $this->actingAs($this->user)
        ->post(route('billing.cancel.confirm', $attempt))
        ->assertRedirect('/billing')
        ->assertSessionHas('status');

    expect($this->billing->calls('cancel')[0][1])->toMatchArray([
        'reason' => 'switching_product',
        'feedback' => 'Moving to an in-house tool',
    ]);
    expect($attempt->fresh()->outcome)->toBe(CancellationOutcome::Cancelled)
        ->and($this->subscription->fresh()->onGracePeriod())->toBeTrue();
});

it('does not let a customer use someone else\'s cancellation', function () {
    $attempt = startCancellation($this->user, 'too_expensive');
    $stranger = Subscription::factory()->create()->owner;

    $this->actingAs($stranger)->get(route('billing.cancel.offers', $attempt))->assertNotFound();
    $this->actingAs($stranger)->post(route('billing.cancel.confirm', $attempt))->assertNotFound();

    expect($this->billing->calls('cancel'))->toBeEmpty();
});

it('does not let a finished attempt be used twice', function () {
    $attempt = startCancellation($this->user, 'too_expensive');
    $this->actingAs($this->user)->post(route('billing.cancel.accept', [$attempt, 'discount']));

    $this->actingAs($this->user)->post(route('billing.cancel.confirm', $attempt))->assertNotFound();

    expect($this->billing->calls('cancel'))->toBeEmpty();
});

it('leaves the attempt open when Stripe fails, so the customer can try again', function () {
    $attempt = startCancellation($this->user, 'too_expensive');
    $this->subscription->delete();

    $this->actingAs($this->user)
        ->post(route('billing.cancel.accept', [$attempt, 'discount']))
        ->assertSessionHasErrors('offer');

    expect($attempt->fresh()->outcome)->toBeNull();
});
