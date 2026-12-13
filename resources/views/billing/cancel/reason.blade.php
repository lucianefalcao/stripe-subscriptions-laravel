@extends('layouts.app', ['title' => 'Cancel subscription', 'narrow' => true])

@section('content')
    <div class="card">
        <h1>Sorry to see you go</h1>
        <p class="lead">Before you cancel, can you tell us why? It helps us improve.</p>

        <form method="POST" action="{{ route('billing.cancel.store') }}">
            @csrf
            <fieldset style="border: 0; padding: 0">
                <legend class="muted">Main reason</legend>
                @foreach ($reasons as $reason)
                    <label class="radio">
                        <input type="radio" name="reason" value="{{ $reason->value }}" @checked(old('reason') === $reason->value) required>
                        {{ $reason->label() }}
                    </label>
                @endforeach
            </fieldset>

            <label for="feedback">Anything else? (optional)</label>
            <textarea id="feedback" name="feedback" rows="3" maxlength="1000">{{ old('feedback') }}</textarea>

            <p class="row">
                <button class="btn" type="submit">Continue</button>
                <a href="{{ route('billing.show') }}">Keep my subscription</a>
            </p>
        </form>
    </div>
@endsection
