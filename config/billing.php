<?php

return [

    /*
    | "stripe" talks to Stripe through Laravel Cashier. "fake" keeps everything
    | local, which is handy for clicking through the app without Stripe keys.
    */
    'gateway' => env('BILLING_GATEWAY', 'stripe'),

    /*
    | The Cashier subscription type used by this app.
    */
    'subscription_type' => 'default',

    /*
    | Plans are ordered from cheapest to most expensive. The order matters:
    | the retention flow offers a downgrade to the next cheaper plan on the
    | same billing interval. Amounts are in cents and only used for display;
    | Stripe stays the source of truth for what is charged.
    */
    'plans' => [
        'starter' => [
            'name' => 'Starter',
            'description' => 'For solo founders getting started.',
            'features' => ['1 project', 'Email support', 'Basic reports'],
            'prices' => [
                'monthly' => ['id' => env('STRIPE_PRICE_STARTER_MONTHLY') ?: 'price_starter_monthly', 'amount' => 900],
                'yearly' => ['id' => env('STRIPE_PRICE_STARTER_YEARLY') ?: 'price_starter_yearly', 'amount' => 9000],
            ],
        ],
        'pro' => [
            'name' => 'Pro',
            'description' => 'For growing teams.',
            'features' => ['Unlimited projects', 'Priority support', 'Advanced reports', 'Team members'],
            'prices' => [
                'monthly' => ['id' => env('STRIPE_PRICE_PRO_MONTHLY') ?: 'price_pro_monthly', 'amount' => 2900],
                'yearly' => ['id' => env('STRIPE_PRICE_PRO_YEARLY') ?: 'price_pro_yearly', 'amount' => 29000],
            ],
        ],
    ],

    /*
    | Retention offers shown before a customer cancels.
    */
    'retention' => [
        // A Stripe coupon id, e.g. 30% off, duration "repeating" for 3 months.
        'coupon' => env('STRIPE_RETENTION_COUPON') ?: 'retention_30_off_3_months',
        'coupon_label' => '30% off your next 3 months',

        // How long a paused subscription stays paused.
        'pause_months' => 1,

        // A customer can pause again only after this many months.
        'pause_cooldown_months' => 12,
    ],

];
