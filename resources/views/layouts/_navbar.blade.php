<nav class="controls" role="navigation" aria-label="Navigasi utama">
    <a class="toggle {{ request()->routeIs('home') ? 'is-active' : '' }}" href="{{ route('home') }}" @if (request()->routeIs('home')) aria-current="page" @endif>Beranda</a>
    <a class="toggle {{ request()->routeIs('anime.index', 'anime.show') ? 'is-active' : '' }}" href="{{ route('anime.index') }}" @if (request()->routeIs('anime.index', 'anime.show')) aria-current="page" @endif>Koleksi</a>
    <a class="toggle {{ request()->routeIs('anime.statistik') ? 'is-active' : '' }}" href="{{ route('anime.statistik') }}" @if (request()->routeIs('anime.statistik')) aria-current="page" @endif>Statistik</a>
    <a class="toggle {{ request()->routeIs('anime.saran') ? 'is-active' : '' }}" href="{{ route('anime.saran') }}" @if (request()->routeIs('anime.saran')) aria-current="page" @endif>Saran</a>
    @yield('topbar')

    @auth
        <a class="toggle {{ request()->routeIs('anime.import') ? 'is-active' : '' }}" href="{{ route('anime.import') }}" @if (request()->routeIs('anime.import')) aria-current="page" @endif>Impor</a>
        <a class="toggle {{ request()->routeIs('rak.*') ? 'is-active' : '' }}" href="{{ route('rak.index') }}" @if (request()->routeIs('rak.*')) aria-current="page" @endif>Rak</a>
        @if (auth()->user()->isAdmin())
            <a class="toggle {{ request()->routeIs('admin.*') ? 'is-active' : '' }}" href="{{ route('admin.pengguna') }}" @if (request()->routeIs('admin.*')) aria-current="page" @endif>Pengguna</a>
        @endif
        <a class="toggle" href="{{ route('anime.create') }}">+ Tambah</a>
        <form class="inline" action="{{ route('logout') }}" method="POST">
            @csrf
            <button type="submit" class="toggle">Keluar ({{ auth()->user()->name }})</button>
        </form>
    @else
        <a class="toggle {{ request()->routeIs('login') ? 'is-active' : '' }}" href="{{ route('login') }}">Masuk</a>
        <a class="toggle {{ request()->routeIs('register') ? 'is-active' : '' }}" href="{{ route('register') }}">Daftar</a>
    @endauth
</nav>
