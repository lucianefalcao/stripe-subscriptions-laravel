<?php

namespace App\Providers;

use App\Billing\BillingGateway;
use App\Billing\FakeBillingGateway;
use App\Billing\PlanCatalog;
use App\Billing\RetentionOfferPolicy;
use App\Billing\StripeBillingGateway;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\ServiceProvider;
use Laravel\Cashier\Cashier;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // The app ships its own webhook endpoint (see routes/web.php).
        Cashier::ignoreRoutes();

        $this->app->singleton(PlanCatalog::class, fn (): PlanCatalog => new PlanCatalog(config('billing.plans')));

        $this->app->singleton(BillingGateway::class, function (): BillingGateway {
            $type = config('billing.subscription_type');

            return config('billing.gateway') === 'fake'
                ? new FakeBillingGateway($type)
                : new StripeBillingGateway($type);
        });

        $this->app->bind(RetentionOfferPolicy::class, fn (Application $app): RetentionOfferPolicy => new RetentionOfferPolicy(
            plans: $app->make(PlanCatalog::class),
            couponId: config('billing.retention.coupon'),
            couponLabel: config('billing.retention.coupon_label'),
            pauseMonths: (int) config('billing.retention.pause_months'),
            pauseCooldownMonths: (int) config('billing.retention.pause_cooldown_months'),
        ));
    }

    public function boot(): void
    {
        Cashier::useCustomerModel(User::class);
        Cashier::useSubscriptionModel(Subscription::class);
    }
}
