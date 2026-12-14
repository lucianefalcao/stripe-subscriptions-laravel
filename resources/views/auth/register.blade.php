@extends('layouts.app', ['title' => 'Sign up', 'narrow' => true])

@section('content')
    <div class="form-panel">
        <h1>Create your account</h1>
        <form method="POST" action="{{ route('register') }}">
            @csrf
            <div class="field">
                <label for="name">Name</label>
                <input id="name" type="text" name="name" value="{{ old('name') }}" autocomplete="name" required autofocus>
            </div>

            <div class="field">
                <label for="email">Email</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" autocomplete="email" required>
            </div>

            <div class="field">
                <label for="password">Password</label>
                <input id="password" type="password" name="password" autocomplete="new-password" required>
            </div>

            <div class="field">
                <label for="password_confirmation">Confirm password</label>
                <input id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password" required>
            </div>

            <button class="btn block" type="submit">Sign up</button>
        </form>

        <p class="form-foot">Already have an account? <a href="{{ route('login') }}">Log in</a></p>
    </div>
@endsection
