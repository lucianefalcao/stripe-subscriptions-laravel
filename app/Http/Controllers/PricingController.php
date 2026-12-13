<?php

namespace App\Http\Controllers;

use App\Billing\PlanCatalog;
use App\Enums\BillingInterval;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PricingController extends Controller
{
    public function __invoke(Request $request, PlanCatalog $plans): View
    {
        $interval = BillingInterval::tryFrom((string) $request->query('interval')) ?? BillingInterval::Monthly;

        return view('pricing', [
            'plans' => $plans->all(),
            'interval' => $interval,
            'subscription' => $request->user()?->billingSubscription(),
        ]);
    }
}
