@extends('layouts.app', ['title' => 'Sign up', 'narrow' => true])

@section('content')
    <div class="card">
        <h1>Create your account</h1>
        <form method="POST" action="{{ route('register') }}">
            @csrf
            <label for="name">Name</label>
            <input id="name" type="text" name="name" value="{{ old('name') }}" required autofocus>

            <label for="email">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required>

            <label for="password">Password</label>
            <input id="password" type="password" name="password" required>

            <label for="password_confirmation">Confirm password</label>
            <input id="password_confirmation" type="password" name="password_confirmation" required>

            <p><button class="btn" type="submit">Sign up</button></p>
        </form>
    </div>
@endsection
