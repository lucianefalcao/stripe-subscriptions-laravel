<?php

namespace App\Http\Controllers\Billing;

use App\Billing\BillingGateway;
use App\Billing\PlanCatalog;
use App\Http\Controllers\Controller;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BillingController extends Controller
{
    public function __construct(
        private readonly BillingGateway $gateway,
        private readonly PlanCatalog $plans,
    ) {}

    public function show(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        $subscription = $user->billingSubscription();

        return view('billing.show', [
            'subscription' => $subscription,
            'price' => $this->plans->findPrice($subscription?->stripe_price),
            'plans' => $this->plans->all(),
            // After Checkout, the subscription appears once Stripe's webhook arrives.
            'waitingForWebhook' => $request->query('checkout') === 'success' && $subscription === null,
        ]);
    }

    public function swap(Request $request): RedirectResponse
    {
        $request->validate(['price' => ['required', 'string']]);

        $subscription = $this->activeSubscription($request);
        $price = $this->plans->findPrice($request->string('price')->toString());

        abort_if($price === null, 422, 'Unknown price.');

        if ($price->stripeId !== $subscription->stripe_price) {
            $this->gateway->swap($subscription, $price);
        }

        return redirect()->route('billing.show')->with('status', 'You are now on '.$price->label().'.');
    }

    public function resume(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $subscription = $user->billingSubscription();

        abort_unless($subscription !== null && $subscription->onGracePeriod(), 404);

        $this->gateway->resume($subscription);

        return redirect()->route('billing.show')->with('status', 'Welcome back! Your subscription will continue.');
    }

    public function portal(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        abort_if($user->stripe_id === null, 404);

        return redirect()->away($this->gateway->billingPortalUrl($user, route('billing.show')));
    }

    private function activeSubscription(Request $request): Subscription
    {
        /** @var User $user */
        $user = $request->user();
        $subscription = $user->billingSubscription();

        abort_unless($subscription !== null && $subscription->active() && ! $subscription->onGracePeriod(), 404);

        return $subscription;
    }
}
