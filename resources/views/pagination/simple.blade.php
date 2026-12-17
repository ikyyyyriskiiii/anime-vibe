@php
    use Illuminate\Pagination\LengthAwarePaginator;

    $elemen = $paginator->linkCollection();
    $halamanSekarang = $paginator->currentPage();
    $halamanTerakhir = $paginator->lastPage();
    $urlHalaman = fn (int $n) => $paginator->url($n);
@endphp
@if ($paginator->hasPages())
    <nav class="pagination" aria-label="Navigasi halaman">
        @php
            $items = $elemen->map(function ($item) use ($halamanSekarang, $halamanTerakhir, $urlHalaman) {
                if ($item['label'] === '&laquo; Previous') {
                    return ['tipe' => 'sebelumnya', 'url' => $item['url'], 'aktif' => false];
                }
                if ($item['label'] === 'Next &raquo;') {
                    return ['tipe' => 'berikutnya', 'url' => $item['url'], 'aktif' => false];
                }
                if ($item['label'] === '...') {
                    return ['tipe' => 'elipsis', 'url' => null, 'aktif' => false];
                }
                return ['tipe' => 'nomor', 'url' => $item['url'], 'aktif' => (int) $item['label'] === $halamanSekarang, 'nomor' => (int) $item['label']];
            })->filter(fn ($i) => ! ($i['tipe'] === 'sebelumnya' && $halamanSekarang === 1) && ! ($i['tipe'] === 'berikutnya' && $halamanSekarang === $halamanTerakhir));
        @endphp

        @foreach ($items as $item)
            @if ($item['url'])
                <a class="page-btn {{ $item['aktif'] ? 'is-active' : '' }}" href="{{ $item['url'] }}" @if($item['aktif']) aria-current="page" @endif>
                    @if ($item['tipe'] === 'sebelumnya')
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
                    @elseif ($item['tipe'] === 'berikutnya')
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
                    @else
                        {{ $item['nomor'] }}
                    @endif
                </a>
            @else
                <span class="page-ellipsis">&hellip;</span>
            @endif
        @endforeach
    </nav>
@endif
