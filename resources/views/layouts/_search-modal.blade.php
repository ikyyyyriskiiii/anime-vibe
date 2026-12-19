{{-- Modal pencarian mobile (tombol search di top bar) --}}
<div class="m-search" id="m-search" hidden>
    <div class="m-search-scrim" data-search-close></div>
    <div class="m-search-panel" role="dialog" aria-modal="true" aria-label="Cari anime">
        <form class="m-search-form" role="search" action="{{ route('anime.index') }}" method="GET">
            <div class="m-search-field">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                <input type="search" name="q" value="{{ request()->routeIs('anime.index') ? request('q') : '' }}" placeholder="Cari anime..." aria-label="Cari anime" autocomplete="off" enterkeyhint="search" data-search-input>
                <button type="button" class="m-search-close" data-search-close aria-label="Tutup pencarian">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg>
                </button>
            </div>
            <button type="submit" class="btn btn-primary m-search-submit">Cari</button>
        </form>
    </div>
</div>
