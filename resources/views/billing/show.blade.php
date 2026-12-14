@extends('layouts.app', ['title' => 'Billing'])

@section('content')
    <header class="page-head">
        <h1>Billing</h1>
    </header>

    @if ($waitingForWebhook)
        <section class="panel boxed empty" role="status">
            <h2>Payment received</h2>
            <p>We are waiting for Stripe to confirm your subscription. This usually takes a few seconds. Refresh the page in a moment.</p>
            <a class="btn secondary" href="{{ route('billing.show', ['checkout' => 'success']) }}">Refresh</a>
        </section>
    @elseif (! $subscription || $subscription->ended())
        <section class="panel boxed empty">
            <h2>No active subscription</h2>
            <p>Pick a plan to get started. You can change or cancel it here at any time.</p>
            <a class="btn" href="{{ route('pricing') }}">See plans</a>
        </section>
    @else
        <div class="billing-grid">
            <article class="note is-current" aria-labelledby="current-plan">
                <div class="note-face">
                    <h2 class="note-name" id="current-plan">{{ $price?->planName ?? 'Your plan' }}</h2>
                    <p class="note-blurb">{{ $price?->interval->label() }} billing</p>
                    <div class="note-amount">{{ $price?->formattedAmount() ?? '—' }}</div>
                </div>
                <div class="note-body">
                    <dl class="facts">
                        <dt>Plan</dt>
                        <dd>{{ $price?->label() ?? $subscription->stripe_price }}</dd>

                        <dt>Status</dt>
                        <dd>
                            @if ($subscription->onGracePeriod())
                                <span class="seal warn">Cancelled, access until {{ $subscription->ends_at?->toFormattedDateString() }}</span>
                            @elseif ($subscription->isPaused())
                                <span class="seal warn">Paused until {{ $subscription->pause_resumes_at?->toFormattedDateString() }}</span>
                            @else
                                <span class="seal">{{ ucfirst(str_replace('_', ' ', $subscription->stripe_status)) }}</span>
                            @endif
                        </dd>
                    </dl>
                </div>
            </article>

            <div>
                @if ($subscription->onGracePeriod())
                    <section class="panel">
                        <h2>Changed your mind?</h2>
                        <p>Resume now and nothing changes: same plan, same billing date.</p>
                        <form method="POST" action="{{ route('billing.resume') }}">
                            @csrf
                            <button class="btn" type="submit">Resume subscription</button>
                        </form>
                    </section>
                @else
                    <section class="panel">
                        <h2>Change plan</h2>
                        <p>The switch takes effect right away. Stripe prorates the difference on your next invoice.</p>
                        <ul class="options">
                            @foreach ($plans as $plan)
                                @foreach ($plan->prices as $option)
                                    @continue($option->stripeId === $subscription->stripe_price)
                                    <li>
                                        <span>
                                            {{ $option->label() }}
                                            <span class="option-price">{{ $option->formattedAmount() }}</span>
                                        </span>
                                        <form method="POST" action="{{ route('billing.swap') }}">
                                            @csrf
                                            <input type="hidden" name="price" value="{{ $option->stripeId }}">
                                            <button class="btn secondary" type="submit" aria-label="Switch to {{ $option->label() }}">Switch</button>
                                        </form>
                                    </li>
                                @endforeach
                            @endforeach
                        </ul>
                    </section>

                    <section class="panel">
                        <h2>Payment and invoices</h2>
                        <p>Update your card and download invoices in the Stripe billing portal.</p>
                        <div class="actions">
                            <a class="btn secondary" href="{{ route('billing.portal') }}">Open billing portal</a>
                            <a class="text-danger" href="{{ route('billing.cancel') }}">Cancel subscription</a>
                        </div>
                    </section>
                @endif
            </div>
        </div>

        <aside class="hood" aria-labelledby="hood-title">
            <h2 id="hood-title">How this page stays in sync</h2>
            <ul>
                <li>Plan changes go through one <code>BillingGateway</code> interface, so the app never calls Stripe from a controller.</li>
                <li>Stripe webhooks keep the status up to date. Each event is applied once, and an older event never overwrites a newer state.</li>
            </ul>
        </aside>
    @endif
@endsection
