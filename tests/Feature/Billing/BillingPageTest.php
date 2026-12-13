<?php

use App\Models\Subscription;
use App\Models\User;

it('shows the current plan', function () {
    $subscription = Subscription::factory()->onPrice('pro', 'monthly')->create();

    $this->actingAs($subscription->owner)
        ->get('/billing')
        ->assertOk()
        ->assertSee('Pro (Monthly)')
        ->assertSee('$29.00/month')
        ->assertSee('Cancel subscription');
});

it('explains the wait after checkout until the webhook arrives', function () {
    $this->actingAs(User::factory()->create())
        ->get('/billing?checkout=success')
        ->assertOk()
        ->assertSee('waiting for Stripe to confirm');
});

it('changes the plan', function () {
    $billing = fakeBilling();
    $subscription = Subscription::factory()->onPrice('starter', 'monthly')->create();
    $proMonthly = config('billing.plans.pro.prices.monthly.id');

    $this->actingAs($subscription->owner)
        ->post('/billing/swap', ['price' => $proMonthly])
        ->assertRedirect('/billing');

    expect($billing->calls('swap'))->toHaveCount(1)
        ->and($subscription->fresh()->stripe_price)->toBe($proMonthly);
});

it('rejects a price that is not in the catalog', function () {
    fakeBilling();
    $subscription = Subscription::factory()->create();

    $this->actingAs($subscription->owner)->post('/billing/swap', ['price' => 'price_free_forever'])->assertStatus(422);
});

it('resumes a cancelled subscription during its grace period', function () {
    $billing = fakeBilling();
    $subscription = Subscription::factory()->cancelled()->create();

    $this->actingAs($subscription->owner)
        ->get('/billing')
        ->assertSee('Resume subscription');

    $this->actingAs($subscription->owner)->post('/billing/resume')->assertRedirect('/billing');

    expect($billing->calls('resume'))->toHaveCount(1)
        ->and($subscription->fresh()->ends_at)->toBeNull();
});
