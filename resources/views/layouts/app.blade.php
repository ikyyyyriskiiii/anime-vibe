<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="dark">
    <meta name="description" content="Anime Vibe - koleksi anime dengan latar trailer dan poster.">
    <title>@yield('title', 'Anime Vibe')</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body data-jikan-search-url="{{ route('anime.cari-jikan') }}">
    <div class="bg" aria-hidden="true">
        <div class="bg-poster">
            <img id="bg-poster-img" alt="" decoding="async" referrerpolicy="no-referrer">
        </div>
        <div class="bg-video" id="bg-video"></div>
        <div class="bg-shade"></div>
    </div>

    <header class="topbar panel">
        <a class="brand" href="{{ route('home') }}">
            <span class="brand-mark" aria-hidden="true"></span>
            <div>
                <h1>Anime Vibe</h1>
                <p class="tagline">Cari anime, lalu biarkan latarnya berubah mengikutinya.</p>
            </div>
        </a>
        @include('layouts._navbar')
    </header>

    <main class="@yield('main-class', 'page')">
        @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="alert alert-error">{{ session('error') }}</div>
        @endif

        @yield('content')
    </main>

    <footer class="footer">
        <p>Data anime dari koleksi MySQL <code>anime_vibe</code> &middot; Latar trailer dari YouTube</p>
    </footer>

    @stack('scripts')
</body>
</html>
