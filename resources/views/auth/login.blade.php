@extends('layouts.app', ['title' => 'Log in', 'narrow' => true])

@section('content')
    <div class="card">
        <h1>Log in</h1>
        <form method="POST" action="{{ route('login') }}">
            @csrf
            <label for="email">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus>

            <label for="password">Password</label>
            <input id="password" type="password" name="password" required>

            <label class="radio"><input type="checkbox" name="remember"> Remember me</label>

            <p><button class="btn" type="submit">Log in</button></p>
        </form>
        <p class="muted">No account yet? <a href="{{ route('register') }}">Sign up</a></p>
    </div>
@endsection
