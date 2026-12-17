<nav class="site-nav" role="navigation" aria-label="Navigasi utama">
    <div class="nav-links">
        <a class="nav-link {{ request()->routeIs('home') ? 'is-active' : '' }}" href="{{ route('home') }}" @if (request()->routeIs('home')) aria-current="page" @endif>Home</a>
        <a class="nav-link {{ request()->routeIs('anime.index', 'anime.show') ? 'is-active' : '' }}" href="{{ route('anime.index') }}" @if (request()->routeIs('anime.index', 'anime.show')) aria-current="page" @endif>Catalog</a>
        @yield('topbar')
        @auth
            <a class="nav-link {{ request()->routeIs('my-list') ? 'is-active' : '' }}" href="{{ route('my-list') }}" @if (request()->routeIs('my-list')) aria-current="page" @endif>My List</a>
            @if (auth()->user()->isAdmin())
                <a class="nav-link {{ request()->routeIs('admin.*') ? 'is-active' : '' }}" href="{{ route('admin.pengguna') }}" @if (request()->routeIs('admin.*')) aria-current="page" @endif>Pengguna</a>
            @endif
        @endauth
    </div>

    <div class="nav-actions">
        <a class="nav-search" href="{{ route('anime.index') }}" aria-label="Cari anime di catalog" title="Cari anime">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                <circle cx="11" cy="11" r="7"></circle>
                <path d="M20 20l-3.5-3.5"></path>
            </svg>
        </a>

        @auth
            <div class="user-chip">
                <span class="avatar" aria-hidden="true">{{ strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span>
                <span class="user-name">{{ auth()->user()->name }}</span>
                <form class="inline" action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="nav-link nav-logout">Keluar</button>
                </form>
            </div>
        @else
            <a class="nav-link {{ request()->routeIs('login') ? 'is-active' : '' }}" href="{{ route('login') }}">Sign in</a>
            <a class="btn btn-primary btn-sm" href="{{ route('register') }}">Sign up</a>
        @endauth
    </div>
</nav>
