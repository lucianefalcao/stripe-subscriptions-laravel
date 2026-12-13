<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'Billing demo' }} · {{ config('app.name') }}</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
    <nav class="nav">
        <a class="brand" href="{{ route('pricing') }}">{{ config('app.name') }}</a>
        <div class="links">
            <a href="{{ route('pricing') }}">Pricing</a>
            @auth
                <a href="{{ route('billing.show') }}">Billing</a>
                @if (auth()->user()->is_admin)
                    <a href="{{ url('/admin') }}">Admin</a>
                @endif
                <form class="inline" method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="btn link" type="submit">Log out</button>
                </form>
            @else
                <a href="{{ route('login') }}">Log in</a>
                <a class="btn" href="{{ route('register') }}">Sign up</a>
            @endauth
        </div>
    </nav>

    <main class="container {{ $narrow ?? false ? 'narrow' : '' }}">
        @if (session('status'))
            <div class="flash" role="status">{{ session('status') }}</div>
        @endif

        @if ($errors->any())
            <div class="errors" role="alert">
                @foreach ($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

        @yield('content')
    </main>
</body>
</html>
