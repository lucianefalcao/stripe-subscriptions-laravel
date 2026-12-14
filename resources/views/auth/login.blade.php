@extends('layouts.app', ['title' => 'Log in', 'narrow' => true])

@section('content')
    <div class="form-panel">
        <h1>Log in</h1>
        <form method="POST" action="{{ route('login') }}">
            @csrf
            <div class="field">
                <label for="email">Email</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" autocomplete="email" required autofocus>
            </div>

            <div class="field">
                <label for="password">Password</label>
                <input id="password" type="password" name="password" autocomplete="current-password" required>
            </div>

            <label class="check"><input type="checkbox" name="remember"> Remember me</label>

            <button class="btn block" type="submit">Log in</button>
        </form>

        <p class="form-foot">No account yet? <a href="{{ route('register') }}">Sign up</a></p>
    </div>

    @if (config('billing.gateway') === 'fake')
        <div class="demo-accounts">
            Demo accounts, both with the password <code>password</code>:
            <ul>
                <li><code>customer@example.com</code> to try subscribing and cancelling</li>
                <li><code>admin@example.com</code> to see the admin panel</li>
            </ul>
        </div>
    @endif
@endsection
