@php
    /** @var \App\Models\Anime $item */
    $metaCard = array_filter([
        $item->tahun,
        $item->episode ? $item->episode . ' eps' : null,
    ]);
@endphp
<a class="card" href="{{ route('anime.show', $item) }}">
    <span class="card-poster-wrap">
        <span class="poster-fallback" style="--fb-hue: {{ $item->placeholder_hue }}" aria-hidden="true">{{ $item->initial }}</span>
        @if ($item->poster_url)
            <img class="card-poster" src="{{ $item->poster_url }}" alt="Poster {{ $item->judul }}" loading="lazy" referrerpolicy="no-referrer" onerror="this.remove()">
        @endif
        <span class="card-scrim" aria-hidden="true"></span>
        @if ($item->tipe)
            <span class="format-badge">{{ strtoupper($item->tipe) }}</span>
        @endif
        @if ($item->skor !== null)
            <span class="score-badge">
                <svg width="12" height="12" viewBox="0 0 24 24" fill="var(--star)" aria-hidden="true"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87L18.18 21 12 17.77 5.82 21 7 14.14 2 9.27l6.91-1.01z"/></svg>
                {{ rtrim(rtrim(number_format((float) $item->skor, 2), '0'), '.') }}
            </span>
        @endif
    </span>
    <span class="card-title">{{ $item->judul }}</span>
    <span class="card-meta">{{ $metaCard !== [] ? implode(' · ', $metaCard) : '-' }}</span>
</a>
