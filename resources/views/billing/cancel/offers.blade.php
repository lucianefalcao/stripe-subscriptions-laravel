@extends('layouts.app', ['title' => 'Before you go', 'narrow' => true])

@section('content')
    <ol class="steps" aria-label="Cancellation steps">
        <li class="done">1. Your reason</li>
        <li aria-current="step">2. Your options</li>
    </ol>

    <header class="page-head">
        <h1>Before you go</h1>
        @if (count($offers) > 0)
            <p class="lead">Would one of these work better for you?</p>
        @else
            <p class="lead">Thanks for telling us. You can confirm below.</p>
        @endif
    </header>

    @if (count($offers) > 0)
        <div class="offers">
            @foreach ($offers as $offer)
                <section @class(['offer', 'is-suggested' => $loop->first])>
                    @if ($loop->first)
                        <span class="offer-tag">Suggested for your reason</span>
                    @endif
                    <h2>{{ $offer->headline }}</h2>
                    <p>{{ $offer->description }}</p>
                    <form method="POST" action="{{ route('billing.cancel.accept', [$attempt, $offer->offer->value]) }}">
                        @csrf
                        <button @class(['btn', 'secondary' => ! $loop->first]) type="submit">
                            {{ match ($offer->offer) {
                                \App\Enums\RetentionOffer::Discount => 'Apply the discount',
                                \App\Enums\RetentionOffer::Downgrade => 'Switch to '.$offer->downgradeTo?->planName,
                                \App\Enums\RetentionOffer::Pause => 'Pause billing',
                            } }}
                        </button>
                    </form>
                </section>
            @endforeach
        </div>
    @endif

    <section class="cancel-confirm">
        <h2 class="visually-hidden">Cancel anyway</h2>
        <p>Cancelling stops future payments. You keep access until the end of the period you already paid for.</p>
        <div class="actions">
            <form method="POST" action="{{ route('billing.cancel.confirm', $attempt) }}">
                @csrf
                <button class="btn danger" type="submit">Cancel my subscription</button>
            </form>
            <a href="{{ route('billing.show') }}">Never mind, keep my plan</a>
        </div>
    </section>

    <aside class="hood" aria-labelledby="hood-title">
        <h2 id="hood-title">How the offers are chosen</h2>
        <ul>
            <li>The offer that answers your reason comes first.</li>
            <li>The discount is a Stripe coupon, offered once per customer. A pause is only offered on monthly plans, at most once every 12 months.</li>
            <li>Cancelling happens at period end, and your reason is sent to Stripe as <code>cancellation_details</code>.</li>
        </ul>
    </aside>
@endsection
