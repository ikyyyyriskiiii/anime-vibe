<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'AniVibe')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Bitcount:wght@300&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    @stack('head')
</head>
<body class="@yield('body-class')" data-jikan-search-url="{{ route('anime.cari-jikan') }}">
    @hasSection('auth-layout')
        @yield('content')
    @else
        <header class="site-header">
            @include('layouts._navbar')
        </header>

        <main class="site-main">
            @if (session('success') || session('sukses'))
                <div class="container">
                    <div class="alert alert-sukses" role="status">{{ session('success') ?? session('sukses') }}</div>
                </div>
            @endif
            @if (session('error'))
                <div class="container">
                    <div class="alert alert-error" role="alert">{{ session('error') }}</div>
                </div>
            @endif

            @yield('content')
        </main>

        <footer class="site-footer">
            @php
                $bulanFooter = (int) date('n');
                $musimSekarang = match (true) {
                    $bulanFooter <= 3 => 'winter',
                    $bulanFooter <= 6 => 'spring',
                    $bulanFooter <= 9 => 'summer',
                    default => 'fall',
                };
            @endphp
            <div class="footer-top">
                <div class="footer-brand">
                    <a class="brand-wordmark" href="{{ route('home') }}">AniVibe</a>
                    <p>Your personal space to track, organize, and discover anime. Keep control of everything you watch.</p>
                </div>
                <div class="footer-columns">
                    <div class="footer-col">
                        <h3>Browse</h3>
                        <a href="{{ route('home') }}">Home</a>
                        <a href="{{ route('anime.index') }}">Most Popular</a>
                        <a href="{{ route('anime.index', ['musim' => $musimSekarang]) }}">Seasonal Anime</a>
                        <a href="{{ route('anime.index', ['status_tayang' => 'Upcoming']) }}">Upcoming Anime</a>
                        <a href="{{ route('anime.index', ['status_tayang' => 'Airing']) }}">Top Airing</a>
                    </div>
                    <div class="footer-col">
                        <h3>Genres</h3>
                        @foreach (['Action', 'Romance', 'Shounen', 'Sci-Fi', 'Fantasy'] as $g)
                            <a href="{{ route('anime.index', ['genre' => $g]) }}">{{ $g }}</a>
                        @endforeach
                    </div>
                    <div class="footer-col">
                        <h3>Season {{ date('Y') }}</h3>
                        @foreach (['winter' => 'Winter', 'spring' => 'Spring', 'summer' => 'Summer', 'fall' => 'Fall'] as $k => $v)
                            <a href="{{ route('anime.index', ['musim' => $k]) }}">{{ $v }}</a>
                        @endforeach
                    </div>
                    <div class="footer-col">
                        <h3>Formats</h3>
                        @foreach (['ONA' => 'ONAs', 'OVA' => 'OVAs', 'Special' => 'Specials', 'Movie' => 'Movies'] as $k => $v)
                            <a href="{{ route('anime.index', ['tipe' => $k]) }}">{{ $v }}</a>
                        @endforeach
                    </div>
                </div>
            </div>
            <div class="footer-divider"></div>
            <div class="footer-bottom">
                <p>&copy; {{ date('Y') }} AniVibe. All rights reserved.</p>
                <div class="footer-legal">
                    <a href="https://docs.api.jikan.moe/" target="_blank" rel="noopener">Powered by Jikan API</a>
                    <a href="{{ route('privasi') }}">Privacy Policy</a>
                    <a href="{{ route('ketentuan') }}">Terms of Use</a>
                </div>
            </div>
        </footer>

        @if (auth()->check())
            @include('anime._modal-tambah')
        @endif
    @endif

    <script src="{{ asset('js/dropdown.js') }}" defer></script>
    @stack('scripts')
</body>
</html>
