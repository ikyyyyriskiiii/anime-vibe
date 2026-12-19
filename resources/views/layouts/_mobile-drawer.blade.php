@php
    $bulanDrawer = (int) date('n');
    $musimDrawer = match (true) {
        $bulanDrawer <= 3 => 'winter',
        $bulanDrawer <= 6 => 'spring',
        $bulanDrawer <= 9 => 'summer',
        default => 'fall',
    };
    $diKatalogDrawer = request()->routeIs('anime.index');
    $aktifPopularDrawer = $diKatalogDrawer && ! request('status_tayang') && ! request('musim') && ! request('genre') && ! request('tipe') && ! request('q');
    $aktifSeasonalDrawer = $diKatalogDrawer && request('musim');
    $aktifUpcomingDrawer = $diKatalogDrawer && request('status_tayang') === 'Upcoming';
    $aktifAiringDrawer = $diKatalogDrawer && request('status_tayang') === 'Airing';
@endphp

{{-- Menu drawer mobile (tombol burger di top bar) --}}
<div class="m-drawer" id="mobile-drawer" hidden>
    <div class="m-drawer-scrim" data-drawer-close></div>
    <aside class="m-drawer-panel" role="dialog" aria-modal="true" aria-labelledby="m-drawer-title">
        <div class="m-drawer-head">
            <span class="brand-wordmark" id="m-drawer-title">AniVibe</span>
            <button type="button" class="m-drawer-close" data-drawer-close aria-label="Tutup menu">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg>
            </button>
        </div>

        @auth
            <a class="m-drawer-profile" href="{{ route('profil.edit') }}">
                <span class="avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span>
                <span class="m-drawer-profile-info">
                    <strong>{{ auth()->user()->name }}</strong>
                    <span>Akun AniVibe</span>
                </span>
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
            </a>
        @endauth

        <p class="m-drawer-label">Jelajahi</p>
        <nav class="m-drawer-menu" aria-label="Jelajahi">
            <a class="m-drawer-item {{ request()->routeIs('home') ? 'is-active' : '' }}" href="{{ route('home') }}">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
                Beranda
            </a>
            <a class="m-drawer-item {{ $aktifPopularDrawer ? 'is-active' : '' }}" href="{{ route('anime.index') }}">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="7" height="7" x="3" y="3" rx="1"/><rect width="7" height="7" x="14" y="3" rx="1"/><rect width="7" height="7" x="14" y="14" rx="1"/><rect width="7" height="7" x="3" y="14" rx="1"/></svg>
                Populer
            </a>
            <a class="m-drawer-item {{ $aktifSeasonalDrawer ? 'is-active' : '' }}" href="{{ route('anime.index', ['musim' => $musimDrawer]) }}">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="18" height="18" x="3" y="4" rx="2"/><line x1="16" x2="16" y1="2" y2="6"/><line x1="8" x2="8" y1="2" y2="6"/><line x1="3" x2="21" y1="10" y2="10"/></svg>
                Musim
            </a>
            <a class="m-drawer-item {{ $aktifUpcomingDrawer ? 'is-active' : '' }}" href="{{ route('anime.index', ['status_tayang' => 'Upcoming']) }}">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                Akan Datang
            </a>
            <a class="m-drawer-item {{ $aktifAiringDrawer ? 'is-active' : '' }}" href="{{ route('anime.index', ['status_tayang' => 'Airing']) }}">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="20" height="14" x="2" y="7" rx="2"/><polyline points="17 2 12 7 7 2"/></svg>
                Sedang Tayang
            </a>
            @auth
                <a class="m-drawer-item {{ request()->routeIs('my-list') ? 'is-active' : '' }}" href="{{ route('my-list') }}">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m19 21-7-4-7 4V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2v16z"/></svg>
                    Daftar Saya
                </a>
            @endauth
        </nav>

        <div class="m-drawer-divider" aria-hidden="true"></div>
        <p class="m-drawer-label">Akun</p>
        <nav class="m-drawer-menu" aria-label="Akun">
            @auth
                <a class="m-drawer-item {{ request()->routeIs('profil.edit') ? 'is-active' : '' }}" href="{{ route('profil.edit') }}">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                    Profil
                </a>
                @if (auth()->user()->isAdmin())
                    <a class="m-drawer-item" href="{{ route('anime.create') }}">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M5 12h14"/><path d="M12 5v14"/></svg>
                        Tambah Anime
                    </a>
                    <a class="m-drawer-item {{ request()->routeIs('admin.pengguna') ? 'is-active' : '' }}" href="{{ route('admin.pengguna') }}">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                        Pengguna
                    </a>
                @endif
                <form method="POST" action="{{ route('logout') }}" class="m-drawer-logout">
                    @csrf
                    <button type="submit" class="m-drawer-item">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" x2="9" y1="12" y2="12"/></svg>
                        Keluar
                    </button>
                </form>
            @else
                <a class="m-drawer-item {{ request()->routeIs('login') ? 'is-active' : '' }}" href="{{ route('login') }}">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                    Masuk
                </a>
                <a class="m-drawer-item {{ request()->routeIs('register') ? 'is-active' : '' }}" href="{{ route('register') }}">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><line x1="19" x2="19" y1="8" y2="14"/><line x1="22" x2="16" y1="11" y2="11"/></svg>
                    Daftar
                </a>
            @endauth
        </nav>

        <p class="m-drawer-foot">&copy; {{ date('Y') }} AniVibe &middot; Didukung oleh Jikan API</p>
    </aside>
</div>
