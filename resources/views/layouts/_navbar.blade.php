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
        <a class="brand-wordmark" href="{{ route('home') }}">AniVibe</a>
        <div class="nav-links">
            <a class="nav-link {{ $aktifPopular ? 'is-active' : '' }}" href="{{ route('anime.index') }}">Popular</a>
            <a class="nav-link {{ $aktifSeasonal ? 'is-active' : '' }}" href="{{ route('anime.index', ['musim' => $musimSekarang]) }}">Seasonal</a>
            <a class="nav-link {{ $aktifUpcoming ? 'is-active' : '' }}" href="{{ route('anime.index', ['status_tayang' => 'Upcoming']) }}">Upcoming</a>
            <a class="nav-link {{ $aktifAiring ? 'is-active' : '' }}" href="{{ route('anime.index', ['status_tayang' => 'Airing']) }}">Top Airing</a>
            @auth
                <a class="nav-link {{ request()->routeIs('my-list') ? 'is-active' : '' }}" href="{{ route('my-list') }}">My List</a>
            @endauth
        </div>
    </div>
    <div class="nav-right">
        <form class="nav-search" role="search" action="{{ route('anime.index') }}" method="GET">
            <svg class="icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/></svg>
            <input type="search" name="q" value="{{ $diKatalog ? request('q') : '' }}" placeholder="Search anime..." aria-label="Cari anime">
        </form>
        @auth
            <span class="nav-divider" aria-hidden="true"></span>
            <details class="user-menu">
                <summary class="user-chip" aria-label="Menu akun">
                    <span class="avatar">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span>
                    <span class="user-name">{{ auth()->user()->name }}</span>
                    <svg class="chev" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                </summary>
                <div class="user-dropdown">
                    <a href="{{ route('my-list') }}">My List</a>
                    <a href="{{ route('profil.edit') }}">Profile</a>
                    @if (auth()->user()->isAdmin())
                        <a href="{{ route('anime.create') }}">Add Anime</a>
                        <a href="{{ route('admin.pengguna') }}">Pengguna</a>
                    @endif
                    <span class="user-dropdown-sep" aria-hidden="true"></span>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit">Sign out</button>
                    </form>
                </div>
            </details>
        @else
            <a class="nav-signin" href="{{ route('login') }}">Sign in</a>
            <a class="btn btn-primary btn-sm" href="{{ route('register') }}">Sign up</a>
        @endauth
    </div>
</nav>
