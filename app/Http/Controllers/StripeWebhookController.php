<?php

namespace App\Http\Controllers;

use App\Enums\StripeEventStatus;
use App\Jobs\ProcessStripeEvent;
use App\Models\StripeEvent;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Stripe\Exception\SignatureVerificationException;
use Stripe\Webhook;
use Throwable;
use UnexpectedValueException;

/**
 * Receives Stripe webhooks. It does as little as possible:
 *  1. verify the Stripe-Signature header;
 *  2. store the event, using the unique event id to drop duplicates;
 *  3. queue the processing and answer 200 right away.
 * The real work happens in App\Billing\Webhooks\StripeEventProcessor.
 */
class StripeWebhookController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $secret = config('cashier.webhook.secret');

        if (blank($secret)) {
            abort(500, 'STRIPE_WEBHOOK_SECRET is not configured.');
        }

        try {
            $event = Webhook::constructEvent(
                $request->getContent(),
                (string) $request->header('Stripe-Signature'),
                $secret,
                (int) config('cashier.webhook.tolerance'),
            );
        } catch (SignatureVerificationException|UnexpectedValueException) {
            return response('Invalid signature.', 400);
        }

        /** @var array<string, mixed> $payload */
        $payload = json_decode($request->getContent(), true);

        $inserted = StripeEvent::query()->insertOrIgnore([
            'stripe_event_id' => $event->id,
            'type' => $event->type,
            'stripe_created_at' => Carbon::createFromTimestamp($event->created),
            'payload' => json_encode($payload),
            'status' => StripeEventStatus::Pending->value,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        if ($inserted === 0) {
            // Stripe delivers at least once, so the same event can arrive again.
            return response('Duplicate event ignored.', 200);
        }

        $stored = StripeEvent::query()->where('stripe_event_id', $event->id)->firstOrFail();

        try {
            ProcessStripeEvent::dispatch($stored->id);
        } catch (Throwable $e) {
            // If the queue is down, forget the event and answer 500 so that
            // Stripe delivers it again later instead of it being lost.
            $stored->delete();

            throw $e;
        }

        return response('Queued.', 200);
    }
}
