@extends('layouts.app', ['title' => 'Billing'])

@section('content')
    <h1>Billing</h1>

    @if ($waitingForWebhook)
        <div class="card">
            <h2>Payment received</h2>
            <p class="muted">We are waiting for Stripe to confirm your subscription. This usually takes a few seconds. Refresh the page in a moment.</p>
        </div>
    @elseif (! $subscription || $subscription->ended())
        <div class="card">
            <h2>No active subscription</h2>
            <p class="muted">Pick a plan to get started.</p>
            <a class="btn" href="{{ route('pricing') }}">See plans</a>
        </div>
    @else
        <div class="card">
            <h2>Your plan</h2>
            <dl>
                <dt>Plan</dt>
                <dd>{{ $price?->label() ?? $subscription->stripe_price }}</dd>

                <dt>Price</dt>
                <dd>{{ $price?->formattedAmount() ?? '—' }}</dd>

                <dt>Status</dt>
                <dd>
                    @if ($subscription->onGracePeriod())
                        <span class="badge warn">Cancelled, access until {{ $subscription->ends_at?->toFormattedDateString() }}</span>
                    @elseif ($subscription->isPaused())
                        <span class="badge warn">Paused until {{ $subscription->pause_resumes_at?->toFormattedDateString() }}</span>
                    @else
                        <span class="badge">{{ ucfirst(str_replace('_', ' ', $subscription->stripe_status)) }}</span>
                    @endif
                </dd>
            </dl>
        </div>

        @if ($subscription->onGracePeriod())
            <div class="card">
                <h2>Changed your mind?</h2>
                <p class="muted">Resume now and nothing changes: same plan, same billing date.</p>
                <form method="POST" action="{{ route('billing.resume') }}">
                    @csrf
                    <button class="btn" type="submit">Resume subscription</button>
                </form>
            </div>
        @else
            <div class="card">
                <h2>Change plan</h2>
                <div class="row">
                    @foreach ($plans as $plan)
                        @foreach ($plan->prices as $option)
                            @continue($option->stripeId === $subscription->stripe_price)
                            <form method="POST" action="{{ route('billing.swap') }}">
                                @csrf
                                <input type="hidden" name="price" value="{{ $option->stripeId }}">
                                <button class="btn secondary" type="submit">{{ $option->label() }} · {{ $option->formattedAmount() }}</button>
                            </form>
                        @endforeach
                    @endforeach
                </div>
            </div>

            <div class="card">
                <div class="row">
                    <a class="btn secondary" href="{{ route('billing.portal') }}">Payment method and invoices</a>
                    <a class="btn danger" href="{{ route('billing.cancel') }}">Cancel subscription</a>
                </div>
            </div>
        @endif
    @endif
@endsection
