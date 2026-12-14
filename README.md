# Stripe Subscription Billing for Laravel

A small, complete Laravel 13 app that shows how to build Stripe subscription billing that holds up in production:

- **Monthly and yearly plans** sold through Stripe Checkout, with plan changes and the Stripe Billing Portal.
- **Webhooks that never double-process**: signature check, de-duplication by event id, a queued job with retries, and protection against events that arrive out of order.
- **A cancel flow that tries to keep the customer**: it asks why, then offers a pause, a downgrade or a discount that fits the reason, before cancelling at the end of the paid period.
- **A Filament admin panel** with subscribers, every cancellation attempt and its outcome, the save rate, and a log of webhook events with a retry button.
- **58 tests that never call Stripe**, plus Larastan at level 8 and Pint, all run in CI.

Built with Laravel 13, Laravel Cashier 16, Filament 5, Pest 4 and Larastan 3.

## Screenshots

**Pricing.** Monthly and yearly plans, sold through Stripe Checkout.

![Pricing page with the Starter and Pro plans](docs/pricing.png)

**Cancel flow.** After the customer picks a reason, the offer that answers it comes first.

![Retention offers shown before cancelling: a discount, a downgrade and a pause](docs/cancel-offers.png)

**Admin: cancellations.** Every attempt, with the reason, the offers shown and the outcome.

![Filament admin listing cancellation attempts and their outcomes](docs/admin-cancellations.png)

## How it fits together

```
Browser ──> Controllers ──> CancellationFlow / RetentionOfferPolicy
                 │                       │
                 └────────> BillingGateway (interface)
                              ├─ StripeBillingGateway  (Laravel Cashier → Stripe API)
                              └─ FakeBillingGateway    (tests and local demo)

Stripe ──> POST /stripe/webhook ──> stripe_events table ──> ProcessStripeEvent (queued)
                                                               └─> StripeEventProcessor
                                                                     └─> Cashier's webhook handlers
```

| Where | What |
| --- | --- |
| `config/billing.php` | Plans, Stripe price ids, retention coupon and pause rules |
| `app/Billing/BillingGateway.php` | The only door to Stripe for the rest of the app |
| `app/Http/Controllers/StripeWebhookController.php` | Verifies, stores and queues webhooks |
| `app/Billing/Webhooks/StripeEventProcessor.php` | Applies an event once, in the right order |
| `app/Billing/RetentionOfferPolicy.php` | Which offers a customer sees, and in which order |
| `app/Billing/CancellationFlow.php` | Reason → offers → accept or cancel |
| `app/Filament` | Admin panel |
| `tests/` | Pest test suite |

## Technical decisions

### 1. Webhooks are idempotent

Stripe delivers each event **at least once**, so the same event can arrive twice, and a slow response makes Stripe retry.

- The controller verifies the `Stripe-Signature` header (with Stripe's tolerance window against replays) and rejects anything unsigned with `400`.
- It stores the event in `stripe_events`, which has a **unique index on the Stripe event id**. A duplicate is detected by the database, not by a "check then insert" race, and is answered with `200` so Stripe stops retrying.
- It then queues `ProcessStripeEvent` and answers `200` right away. Stripe does not wait for our business logic.
- If the queue is down, the stored event is removed and the request fails with `500`, so Stripe sends it again later instead of the event being lost.
- The processor locks the event row and does nothing if the event is already processed, so running the same job twice is harmless.

### 2. Events can arrive out of order

Stripe does not guarantee order. A late `customer.subscription.updated` could overwrite a newer state, or bring back a subscription that was already cancelled.

Each subscription stores `stripe_event_at`, the Stripe `created` timestamp of the newest event applied to it. Older events are **skipped and kept in the log with the reason**. Because Stripe timestamps have one-second precision, an event from the same second can never turn a cancelled subscription back into an active one.

An `updated` event that arrives before its `created` event is fine: the subscription is created from the update, and the late `created` event is skipped.

### 3. Failures are visible and recoverable

`ProcessStripeEvent` retries 5 times with growing gaps (10 s to 15 min). Each event records its status (`pending`, `processed`, `skipped`, `failed`), the number of attempts and the last error. The admin panel lists failed events and can queue one again after a fix.

### 4. Reuse Cashier, but no API calls inside webhook processing

Cashier's own webhook handlers already know how to sync subscriptions and items, so the app reuses them (`CashierEventSynchronizer`) instead of rewriting them. The app replaces Cashier's HTTP endpoint with its own to add storage, de-duplication and ordering.

One change: when `cancel_at_period_end` is set, Cashier asks the Stripe API for the period end. The event already contains that date, so the synchronizer passes it along and webhook processing stays free of API calls.

### 5. The cancel flow follows the customer's reason

The customer first picks a reason, then sees only the offers that make sense, the most relevant first:

| Reason | Offers, in order |
| --- | --- |
| Too expensive | Discount, downgrade, pause |
| Not using it enough | Downgrade, pause, discount |
| I only need a break | Pause, discount, downgrade |
| Missing feature, switching, other | Discount, pause, downgrade |

Rules that protect revenue:

- **Discount**: a Stripe coupon (30% off for 3 months by default), offered **once per customer**.
- **Downgrade**: only when a cheaper plan exists on the same billing interval.
- **Pause**: monthly plans only, not while already paused, at most once every 12 months. It uses Stripe's `pause_collection` with `void`, so no invoice is charged while paused.
- **Cancel**: at period end. The customer keeps access until then and can resume with one click. The reason and comment are sent to Stripe as `cancellation_details`, so Stripe's own reports show them too.

Every visit to the flow is stored in `cancellation_attempts`, including the offers shown. The admin dashboard shows the save rate over the last 30 days, and attempts with no outcome show up as abandoned. An offer that was not shown to the customer cannot be accepted by posting to its URL.

### 6. Stripe sits behind one interface

Controllers and services depend on `BillingGateway`, never on Stripe or Cashier's checkout directly. An architecture test enforces that only the gateway and the webhook endpoint use the Stripe SDK. The same seam gives a `FakeBillingGateway` for tests and for clicking through the app without a Stripe account.

### 7. Testing without Stripe

- Calls to Stripe go through `FakeBillingGateway`, which records each call so tests can assert on it, for example "the retention coupon was applied" or "the reason was passed to Stripe".
- Webhook tests build realistic event payloads and **sign them with the test secret**, so the real signature verification runs.
- `STRIPE_SECRET` is empty in `phpunit.xml`. Any accidental call to the Stripe API would fail the suite.

## Running it locally

Requirements: PHP 8.3+ with `bcmath`, `intl` and `pdo_sqlite`, and Composer.

```bash
composer run setup      # install, create .env and the SQLite database, migrate and seed
php artisan serve
```

Demo users created by the seeder (password `password`):

- `customer@example.com`: a customer without a subscription
- `admin@example.com`: can open the admin panel at `/admin`

### Option A: without a Stripe account

`.env.example` sets `BILLING_GATEWAY=fake`. Subscribing, changing plans and the whole cancel flow work locally, with no network calls. This is the quickest way to look around.

### Option B: with Stripe test mode and the Stripe CLI

1. In `.env`, set `BILLING_GATEWAY=stripe` and your **test** keys `STRIPE_KEY` and `STRIPE_SECRET`. Never commit real keys.
2. Create the products, prices and the retention coupon in test mode:

   ```bash
   stripe products create --name="Starter"
   stripe prices create --product=prod_... --currency=usd --unit-amount=900 -d "recurring[interval]=month"
   stripe prices create --product=prod_... --currency=usd --unit-amount=9000 -d "recurring[interval]=year"

   stripe products create --name="Pro"
   stripe prices create --product=prod_... --currency=usd --unit-amount=2900 -d "recurring[interval]=month"
   stripe prices create --product=prod_... --currency=usd --unit-amount=29000 -d "recurring[interval]=year"

   stripe coupons create --id=retention_30_off_3_months --percent-off=30 --duration=repeating --duration-in-months=3
   ```

   Put the four price ids in `STRIPE_PRICE_*` and the coupon id in `STRIPE_RETENTION_COUPON`.
3. Turn on the customer portal in the Stripe Dashboard (test mode), so the "Payment method and invoices" button works.
4. Forward webhooks to the app and copy the signing secret it prints into `STRIPE_WEBHOOK_SECRET`:

   ```bash
   stripe listen --forward-to localhost:8000/stripe/webhook \
     --events customer.subscription.created,customer.subscription.updated,customer.subscription.deleted,customer.updated,customer.deleted,invoice.payment_action_required,invoice.payment_succeeded
   ```

5. Run a queue worker in another terminal, since webhooks are processed on the queue:

   ```bash
   php artisan queue:work
   ```

6. Subscribe with the test card `4242 4242 4242 4242`, any future date and any CVC.

To try ordering and duplicates, resend an event from the Stripe CLI (`stripe events resend evt_...`) and watch it show up as skipped or ignored in **Admin → Webhook events**.

## Tests and code quality

```bash
composer test       # Pest
composer analyse    # Larastan, level 8
composer lint       # Pint
```

GitHub Actions runs all three on every push and pull request (`.github/workflows/ci.yml`).

## Not covered on purpose

To keep the example focused, it leaves out: emails for failed payments (Stripe's own dunning emails cover the basics), taxes, metered billing, multiple seats, and a full authentication system (the login is minimal; a real app would use a starter kit or Laravel Fortify).

## License

MIT
