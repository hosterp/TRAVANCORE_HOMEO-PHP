<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login — Athurasramam Homeo Medicals</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/pharmacy/login.css') }}">
</head>
<body class="o-homeo-login">
<div class="login-shell">
    <div class="login-card">
        <div class="login-brand">
            <img
                src="{{ asset('images/login/athurasramam-logo.jpg') }}"
                alt="Athurasramam Homeo Medicals and Bookstall — In Service to Homeopathy"
                class="login-logo"
            >
        </div>
        <hr class="login-divider">

        @if ($errors->any())
            <ul class="login-errors">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        @endif

        <form method="post" action="{{ route('login', absolute: false) }}" class="login-form">
            @csrf
            <div class="field">
                <label for="email">Email</label>
                <input
                    id="email"
                    type="email"
                    name="email"
                    value="{{ old('email') }}"
                    placeholder="Email"
                    required
                    autofocus
                    autocomplete="username"
                >
            </div>
            <div class="field">
                <label for="password">Password</label>
                <input
                    id="password"
                    type="password"
                    name="password"
                    placeholder="Password"
                    required
                    autocomplete="current-password"
                >
            </div>
            <button type="submit" class="login-submit">Log in</button>
        </form>
    </div>
</div>
</body>
</html>
