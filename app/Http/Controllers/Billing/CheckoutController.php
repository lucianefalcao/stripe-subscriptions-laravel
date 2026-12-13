<?php

namespace App\Http\Controllers\Billing;

use App\Billing\BillingGateway;
use App\Billing\PlanCatalog;
use App\Enums\BillingInterval;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CheckoutController extends Controller
{
    public function __invoke(Request $request, string $plan, string $interval, PlanCatalog $plans, BillingGateway $gateway): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $price = $plans->find($plan)?->price(BillingInterval::tryFrom($interval) ?? BillingInterval::Monthly);
        abort_if($price === null, 404);

        if ($user->billingSubscription()?->valid()) {
            return redirect()->route('billing.show')
                ->with('status', 'You already have a subscription. Change plans from here instead.');
        }

        $url = $gateway->checkoutUrl(
            $user,
            $price,
            successUrl: route('billing.show', ['checkout' => 'success']),
            cancelUrl: route('pricing', ['interval' => $price->interval->value]),
        );

        return redirect()->away($url);
    }
}
