@extends('layouts.app', ['title' => 'Cancel subscription', 'narrow' => true])

@section('content')
    <ol class="steps" aria-label="Cancellation steps">
        <li aria-current="step">1. Your reason</li>
        <li>2. Your options</li>
    </ol>

    <header class="page-head">
        <h1>Sorry to see you go</h1>
        <p class="lead">Before you cancel, can you tell us why? It helps us improve.</p>
    </header>

    <form method="POST" action="{{ route('billing.cancel.store') }}">
        @csrf
        <fieldset>
            <legend>Main reason</legend>
            <div class="choices">
                @foreach ($reasons as $reason)
                    <label class="choice">
                        <input type="radio" name="reason" value="{{ $reason->value }}" @checked(old('reason') === $reason->value) required>
                        {{ $reason->label() }}
                    </label>
                @endforeach
            </div>
        </fieldset>

        <div class="field">
            <label for="feedback">Anything else? (optional)</label>
            <textarea id="feedback" name="feedback" rows="3" maxlength="1000">{{ old('feedback') }}</textarea>
        </div>

        <div class="actions">
            <button class="btn" type="submit">Continue</button>
            <a href="{{ route('billing.show') }}">Keep my subscription</a>
        </div>
    </form>
@endsection
