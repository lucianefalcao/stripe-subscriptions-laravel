@extends('layouts.app', ['title' => 'Pricing'])

@section('content')
    <header class="page-head">
        <h1>Plans and pricing</h1>
        <p class="lead">Pay monthly, or pay yearly and get two months free. Cancel any time.</p>
    </header>

    <nav class="interval" aria-label="Billing interval">
        @foreach (\App\Enums\BillingInterval::cases() as $option)
            <a href="{{ route('pricing', ['interval' => $option->value]) }}" @if ($option === $interval) aria-current="page" @endif>
                {{ $option->label() }}
                @if ($option === \App\Enums\BillingInterval::Yearly)
                    <small>2 months free</small>
                @endif
            </a>
        @endforeach
    </nav>

    <div class="notes">
        @foreach ($plans as $plan)
            @php($price = $plan->price($interval))
            @php($isCurrent = $subscription?->valid() && $subscription->stripe_price === $price?->stripeId)
            <article @class(['note', 'is-current' => $isCurrent]) aria-labelledby="plan-{{ $plan->key }}">
                <div class="note-face">
                    <h2 class="note-name" id="plan-{{ $plan->key }}">{{ $plan->name }}</h2>
                    <p class="note-blurb">{{ $plan->description }}</p>
                    <div class="note-amount">{{ $price?->formattedAmount() }}</div>
                </div>

                <div class="note-body">
                    <ul class="features">
                        @foreach ($plan->features as $feature)
                            <li>{{ $feature }}</li>
                        @endforeach
                    </ul>

                    <div class="note-footer">
                        @if ($subscription?->valid())
                            @if ($isCurrent)
                                <span class="seal">Your current plan</span>
                            @else
                                <a class="btn secondary block" href="{{ route('billing.show') }}">Change plan in Billing</a>
                            @endif
                        @elseif ($price)
                            <form method="POST" action="{{ route('checkout', [$plan->key, $interval->value]) }}">
                                @csrf
                                <button class="btn block" type="submit">Subscribe to {{ $plan->name }}</button>
                            </form>
                        @endif
                    </div>
                </div>
            </article>
        @endforeach
    </div>

    <aside class="hood" aria-labelledby="hood-title">
        <h2 id="hood-title">What happens when you subscribe</h2>
        <ol>
            <li>The app creates a Stripe Checkout session and sends you there to pay.</li>
            <li>Stripe sends a signed webhook. The app stores it once, keyed by event id, and processes it on a queue.</li>
            <li>Your subscription appears on the Billing page as soon as that event is applied.</li>
        </ol>
    </aside>
@endsection
