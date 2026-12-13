@extends('layouts.app', ['title' => 'Pricing'])

@section('content')
    <h1>Simple pricing</h1>
    <p class="lead">Pay monthly, or yearly and get two months free. Cancel any time.</p>

    <div class="toggle" role="group" aria-label="Billing interval">
        @foreach (\App\Enums\BillingInterval::cases() as $option)
            <a href="{{ route('pricing', ['interval' => $option->value]) }}" @class(['active' => $option === $interval])>{{ $option->label() }}</a>
        @endforeach
    </div>

    <div class="grid">
        @foreach ($plans as $plan)
            @php($price = $plan->price($interval))
            <div class="card">
                <h2>{{ $plan->name }}</h2>
                <p class="muted">{{ $plan->description }}</p>
                <div class="price">{{ $price?->formattedAmount() }}</div>
                <ul class="features">
                    @foreach ($plan->features as $feature)
                        <li>{{ $feature }}</li>
                    @endforeach
                </ul>

                @if ($subscription?->valid())
                    @if ($subscription->stripe_price === $price?->stripeId)
                        <span class="badge">Your current plan</span>
                    @else
                        <a class="btn secondary" href="{{ route('billing.show') }}">Change plan in Billing</a>
                    @endif
                @elseif ($price)
                    <form method="POST" action="{{ route('checkout', [$plan->key, $interval->value]) }}">
                        @csrf
                        <button class="btn" type="submit">Subscribe to {{ $plan->name }}</button>
                    </form>
                @endif
            </div>
        @endforeach
    </div>
@endsection
