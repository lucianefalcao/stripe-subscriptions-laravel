<?php

arch('only the gateway and the webhook endpoint touch the Stripe SDK')
    ->expect('Stripe')
    ->toOnlyBeUsedIn([
        'App\Billing\StripeBillingGateway',
        'App\Http\Controllers\StripeWebhookController',
    ]);

arch('controllers reach Stripe through the BillingGateway, not through Cashier directly')
    ->expect('App\Http\Controllers')
    ->not->toUse(['Laravel\Cashier\Cashier', 'Laravel\Cashier\Checkout']);

arch('no debugging leftovers')
    ->expect(['dd', 'dump', 'ray', 'var_dump'])
    ->not->toBeUsed();
