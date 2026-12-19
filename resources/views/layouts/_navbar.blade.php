@php
    $bulan = (int) date('n');
    $musimSekarang = match (true) {
        $bulan <= 3 => 'winter',
        $bulan <= 6 => 'spring',
        $bulan <= 9 => 'summer',
        default => 'fall',
    };
    $diKatalog = request()->routeIs('anime.index');
    $aktifPopular = $diKatalog && ! request('status_tayang') && ! request('musim') && ! request('genre') && ! request('tipe') && ! request('q');
    $aktifSeasonal = $diKatalog && request('musim');
    $aktifUpcoming = $diKatalog && request('status_tayang') === 'Upcoming';
    $aktifAiring = $diKatalog && request('status_tayang') === 'Airing';
@endphp
<nav class="nav" aria-label="Navigasi utama">
    <div class="nav-left">
        <button type="button" class="nav-burger" data-drawer-open aria-label="Buka menu" aria-controls="mobile-drawer" aria-expanded="false">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
        </button>
        <a class="brand-wordmark" href="{{ route('home') }}">AniVibe</a>
        <div class="nav-links">
            <a class="nav-link {{ $aktifPopular ? 'is-active' : '' }}" href="{{ route('anime.index') }}">Populer</a>
            <a class="nav-link {{ $aktifSeasonal ? 'is-active' : '' }}" href="{{ route('anime.index', ['musim' => $musimSekarang]) }}">Musim</a>
            <a class="nav-link {{ $aktifUpcoming ? 'is-active' : '' }}" href="{{ route('anime.index', ['status_tayang' => 'Upcoming']) }}">Akan Datang</a>
            <a class="nav-link {{ $aktifAiring ? 'is-active' : '' }}" href="{{ route('anime.index', ['status_tayang' => 'Airing']) }}">Sedang Tayang</a>
            @auth
                <a class="nav-link {{ request()->routeIs('my-list') ? 'is-active' : '' }}" href="{{ route('my-list') }}">Daftar Saya</a>
            @endauth
        </div>
    </div>
    <div class="nav-right">
        <form class="nav-search" role="search" action="{{ route('anime.index') }}" method="GET">
            <svg class="icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/></svg>
            <input type="search" name="q" value="{{ $diKatalog ? request('q') : '' }}" placeholder="Cari anime..." aria-label="Cari anime">
        </form>
        <button type="button" class="nav-search-link" data-search-open aria-label="Cari anime" aria-controls="m-search" aria-expanded="false">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
        </button>
        @auth
            <span class="nav-divider" aria-hidden="true"></span>
            <details class="user-menu">
                <summary class="user-chip" aria-label="Menu akun">
                    <span class="avatar">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span>
                    <span class="user-name">{{ auth()->user()->name }}</span>
                    <svg class="chev" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                </summary>
                <div class="user-dropdown">
                    <a href="{{ route('my-list') }}">Daftar Saya</a>
                    <a href="{{ route('profil.edit') }}">Profil</a>
                    @if (auth()->user()->isAdmin())
                        <a href="{{ route('anime.create') }}">Tambah Anime</a>
                        <a href="{{ route('admin.pengguna') }}">Pengguna</a>
                    @endif
                    <span class="user-dropdown-sep" aria-hidden="true"></span>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit">Keluar</button>
                    </form>
                </div>
            </details>
            <a class="nav-avatar-mobile" href="{{ route('profil.edit') }}" aria-label="Profil {{ auth()->user()->name }}">
                <span class="avatar">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span>
            </a>
        @else
            <a class="nav-signin" href="{{ route('login') }}">Masuk</a>
            <a class="btn btn-primary btn-sm" href="{{ route('register') }}">Daftar</a>
        @endauth
    </div>
</nav>
