<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="dark">
    <meta name="description" content="AniVibe - katalog anime pribadi dengan latar trailer dan poster.">
    <title>@yield('title', 'AniVibe')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Bitcount:wght@300&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body data-jikan-search-url="{{ route('anime.cari-jikan') }}">
@hasSection('auth-layout')
    @yield('content')
@else
    <div class="bg" aria-hidden="true">
        <div class="bg-poster">
            <img id="bg-poster-img" alt="" decoding="async" referrerpolicy="no-referrer">
        </div>
        <div class="bg-video" id="bg-video"></div>
        <div class="bg-shade"></div>
    </div>

    <header class="site-header">
        <div class="site-header-inner">
            <a class="brand brand-wordmark" href="{{ route('home') }}">AniVibe</a>
            @include('layouts._navbar')
        </div>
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
        <div class="footer-inner">
            <div class="footer-grid">
                <div class="footer-brand">
                    <span class="brand-wordmark">AniVibe</span>
                    <p class="footer-tagline">Katalog anime pribadi: cari dari Jikan dan AniList secara otomatis, lalu simpan daftarmu sendiri.</p>
                </div>
                <div class="footer-col">
                    <h2 class="footer-heading">Jelajah</h2>
                    <a href="{{ route('home') }}">Home</a>
                    <a href="{{ route('anime.index') }}">Catalog</a>
                    @auth
                        <a href="{{ route('my-list') }}">My List</a>
                    @endauth
                </div>
                <div class="footer-col">
                    <h2 class="footer-heading">Akun</h2>
                    @auth
                        <a href="{{ route('anime.create') }}">Add Anime</a>
                        @if (auth()->user()->isAdmin())
                            <a href="{{ route('admin.pengguna') }}">Kelola pengguna</a>
                        @endif
                    @else
                        <a href="{{ route('login') }}">Sign in</a>
                        <a href="{{ route('register') }}">Sign up</a>
                    @endauth
                </div>
                <div class="footer-col">
                    <h2 class="footer-heading">Sumber data</h2>
                    <a href="https://jikan.moe" target="_blank" rel="noopener">Jikan (MyAnimeList)</a>
                    <a href="https://anilist.co" target="_blank" rel="noopener">AniList</a>
                    <a href="https://www.youtube.com" target="_blank" rel="noopener">Trailer YouTube</a>
                </div>
            </div>
            <div class="footer-legal">
                <span>Data anime dari Jikan (MyAnimeList) &amp; AniList</span>
                <span>AniVibe &middot; koleksi anime pribadi</span>
            </div>
        </div>
    </footer>
@endif

    @stack('scripts')
</body>
</html>
