<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'Billing demo' }} · {{ config('app.name') }}</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link rel="stylesheet" href="https://fonts.bunny.net/css?family=public-sans:400,500,600,700|young-serif:400&display=swap">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
    @if (config('billing.gateway') === 'fake')
        <div class="demo-strip">Demo mode: Stripe is simulated, so no card is needed and nothing is charged.</div>
    @endif

    <nav class="nav" aria-label="Main">
        <a class="brand" href="{{ route('pricing') }}">
            <span class="brand-mark" aria-hidden="true"></span>
            {{ config('app.name') }}
        </a>
        <div class="nav-links">
            <a href="{{ route('pricing') }}" @if (request()->routeIs('pricing')) aria-current="page" @endif>Pricing</a>
            @auth
                <a href="{{ route('billing.show') }}" @if (request()->routeIs('billing.*')) aria-current="page" @endif>Billing</a>
                @if (auth()->user()->is_admin)
                    <a href="{{ url('/admin') }}">Admin</a>
                @endif
                <form class="inline" method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="link-button" type="submit">Log out</button>
                </form>
            @else
                <a href="{{ route('login') }}" @if (request()->routeIs('login')) aria-current="page" @endif>Log in</a>
                <a class="btn secondary" href="{{ route('register') }}">Sign up</a>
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

    <footer class="footer">
        A Stripe subscription billing demo built with Laravel, Cashier and Filament.
        <a href="https://github.com/lucianefalcao/stripe-subscriptions-laravel">Source on GitHub</a>
    </footer>
</body>
</html>
