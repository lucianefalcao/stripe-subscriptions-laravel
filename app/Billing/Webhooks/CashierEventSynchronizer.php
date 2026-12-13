<?php

namespace App\Billing\Webhooks;

use Illuminate\Support\Str;
use Laravel\Cashier\Http\Controllers\WebhookController;
use Symfony\Component\HttpFoundation\Response;

/**
 * Reuses Laravel Cashier's webhook handlers (which keep the local
 * subscriptions table in sync) without going through HTTP. Our own
 * controller does signature checks, storage and de-duplication, and a
 * queued job calls this class.
 */
class CashierEventSynchronizer extends WebhookController
{
    public function __construct()
    {
        // Cashier's constructor registers HTTP middleware; this class is
        // only called from a queued job, so none of it applies.
    }

    public function handles(string $type): bool
    {
        return method_exists($this, $this->methodFor($type));
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function sync(array $payload): void
    {
        $this->{$this->methodFor($payload['type'])}($payload);
    }

    /**
     * When cancel_at_period_end is set, Cashier asks the Stripe API for the
     * period end. The event already carries that date, so we pass it as
     * cancel_at instead and avoid an API call inside webhook processing.
     *
     * @param  array<string, mixed>  $payload
     * @return Response|null
     */
    protected function handleCustomerSubscriptionUpdated(array $payload)
    {
        $data = $payload['data']['object'];

        if ($data['cancel_at_period_end'] ?? false) {
            $endsAt = $data['cancel_at'] ?? $data['items']['data'][0]['current_period_end'] ?? null;

            if ($endsAt !== null) {
                $payload['data']['object']['cancel_at_period_end'] = false;
                $payload['data']['object']['cancel_at'] = $endsAt;
            }
        }

        return parent::handleCustomerSubscriptionUpdated($payload);
    }

    private function methodFor(string $type): string
    {
        return 'handle'.Str::studly(str_replace('.', '_', $type));
    }
}
