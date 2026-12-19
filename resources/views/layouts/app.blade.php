<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'AniVibe')</title>
    <meta name="description" content="@yield('meta-description', 'AniVibe — katalog, pencarian, dan daftar tontonan anime pribadimu.')">
    <link rel="canonical" href="{{ url()->current() }}">
    @stack('meta')
    <script>document.documentElement.classList.add('js');</script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Bitcount:wght@300&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="@assetVersi('css/app.css')">
    @stack('head')
</head>
<body class="@yield('body-class')" data-jikan-search-url="{{ route('anime.cari-jikan') }}">
    @hasSection('auth-layout')
        @yield('content')
    @else
        <header class="site-header">
            @include('layouts._navbar')
        </header>
        @include('layouts._mobile-drawer')
        @include('layouts._search-modal')

        <main class="site-main">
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
                    <p>Ruang pribadimu untuk mencatat, mengatur, dan menemukan anime. Kendalikan semua yang kamu tonton.</p>
                </div>
                <div class="footer-columns">
                    <div class="footer-col">
                        <h3>Jelajahi</h3>
                        <a href="{{ route('home') }}">Beranda</a>
                        <a href="{{ route('anime.index') }}">Paling Populer</a>
                        <a href="{{ route('anime.index', ['musim' => $musimSekarang]) }}">Anime Musim Ini</a>
                        <a href="{{ route('anime.index', ['status_tayang' => 'Upcoming']) }}">Anime Akan Datang</a>
                        <a href="{{ route('anime.index', ['status_tayang' => 'Airing']) }}">Sedang Tayang</a>
                    </div>
                    <div class="footer-col">
                        <h3>Genre</h3>
                        @foreach (['Action', 'Romance', 'Shounen', 'Sci-Fi', 'Fantasy'] as $g)
                            <a href="{{ route('anime.index', ['genre' => $g]) }}">{{ $g }}</a>
                        @endforeach
                    </div>
                    <div class="footer-col">
                        <h3>Musim {{ date('Y') }}</h3>
                        @foreach (['winter' => 'Winter', 'spring' => 'Spring', 'summer' => 'Summer', 'fall' => 'Fall'] as $k => $v)
                            <a href="{{ route('anime.index', ['musim' => $k]) }}">{{ $v }}</a>
                        @endforeach
                    </div>
                    <div class="footer-col">
                        <h3>Format</h3>
                        @foreach (['ONA' => 'ONAs', 'OVA' => 'OVAs', 'Special' => 'Specials', 'Movie' => 'Movies'] as $k => $v)
                            <a href="{{ route('anime.index', ['tipe' => $k]) }}">{{ $v }}</a>
                        @endforeach
                    </div>
                </div>
            </div>
            <div class="footer-divider"></div>
            <div class="footer-bottom">
                <p>&copy; {{ date('Y') }} AniVibe. Hak cipta dilindungi.</p>
                <div class="footer-legal">
                    <a href="https://docs.api.jikan.moe/" target="_blank" rel="noopener">Powered by Jikan API</a>
                    <a href="{{ route('privasi') }}">Kebijakan Privasi</a>
                    <a href="{{ route('ketentuan') }}">Ketentuan Penggunaan</a>
                </div>
            </div>
        </footer>

        @include('layouts._bottom-nav')

        @if (auth()->check())
            @include('anime._modal-tambah')
        @endif
        @include('layouts._toast')
    @endif

    <script src="@assetVersi('js/dropdown.js')" defer></script>
    <script src="@assetVersi('js/mobile-nav.js')" defer></script>
    <script src="@assetVersi('js/search-modal.js')" defer></script>
    <script src="@assetVersi('js/motion.js')" defer></script>
    <script src="@assetVersi('js/toast.js')" defer></script>
    @stack('scripts')
</body>
</html>
