<?php

use App\Models\Subscription;
use App\Models\User;

it('asks guests to log in before subscribing', function () {
    $this->post('/checkout/pro/monthly')->assertRedirect('/login');
});

it('sends the customer to checkout for the chosen plan', function () {
    $billing = fakeBilling();
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post('/checkout/pro/yearly')
        ->assertRedirect(route('billing.show', ['checkout' => 'success']));

    expect($billing->calls('checkout'))->toHaveCount(1)
        ->and($billing->calls('checkout')[0][1]['price'])->toBe(config('billing.plans.pro.prices.yearly.id'));
});

it('does not start a second subscription', function () {
    $billing = fakeBilling();
    $subscription = Subscription::factory()->create();

    $this->actingAs($subscription->owner)
        ->post('/checkout/starter/monthly')
        ->assertRedirect(route('billing.show'))
        ->assertSessionHas('status');

    expect($billing->calls())->toBeEmpty();
});

it('returns 404 for a plan that does not exist', function () {
    fakeBilling();

    $this->actingAs(User::factory()->create())->post('/checkout/enterprise/monthly')->assertNotFound();
});

it('shows both plans on the pricing page', function () {
    $this->get('/pricing?interval=yearly')
        ->assertOk()
        ->assertSee('Starter')
        ->assertSee('$90.00/year')
        ->assertSee('$290.00/year');
});
