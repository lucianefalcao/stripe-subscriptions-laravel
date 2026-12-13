@extends('layouts.app', ['title' => 'Before you go', 'narrow' => true])

@section('content')
    <h1>Before you go</h1>

    @if (count($offers) > 0)
        <p class="lead">Would one of these work better for you?</p>

        @foreach ($offers as $offer)
            <div class="card offer">
                <h2>{{ $offer->headline }}</h2>
                <p class="muted">{{ $offer->description }}</p>
                <form method="POST" action="{{ route('billing.cancel.accept', [$attempt, $offer->offer->value]) }}">
                    @csrf
                    <button class="btn" type="submit">{{ $offer->headline }}</button>
                </form>
            </div>
        @endforeach
    @else
        <p class="lead">Thanks for telling us. You can confirm below.</p>
    @endif

    <div class="card">
        <p class="muted">Cancelling stops future payments. You keep access until the end of the period you already paid for.</p>
        <div class="row">
            <form method="POST" action="{{ route('billing.cancel.confirm', $attempt) }}">
                @csrf
                <button class="btn danger" type="submit">Cancel my subscription</button>
            </form>
            <a href="{{ route('billing.show') }}">Never mind, keep my plan</a>
        </div>
    </div>
@endsection
