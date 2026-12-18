@php
    $nilaiRating = max(1, min(10, (int) ($nilai ?? 8)));
    $idRating = $id ?? 'rating';
@endphp

<details class="dropdown rating-dropdown" data-rating-dropdown>
    <summary class="dropdown-trigger" aria-label="Pilih rating">
        <span data-rating-label>{{ $nilaiRating }} / 10</span>
        <svg class="chev" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
    </summary>
    <div class="dropdown-menu" role="menu" aria-label="Rating 1 sampai 10">
        @for ($i = 10; $i >= 1; $i--)
            <button type="button" class="dropdown-item {{ $nilaiRating === $i ? 'is-selected' : '' }}" data-rating-opsi="{{ $i }}" role="menuitemradio" aria-checked="{{ $nilaiRating === $i ? 'true' : 'false' }}">{{ $i }} / 10</button>
        @endfor
    </div>
</details>
<input type="hidden" name="rating" id="{{ $idRating }}" value="{{ $nilaiRating }}" data-rating-input>
