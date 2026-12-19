<?php

namespace App\Http\Controllers;

use App\Models\Anime;
use App\Models\UserAnime;
use App\Services\AnimeApiService;
use App\Support\BerkasPublik;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class AnimeController extends Controller
{
    public function home(): View
    {
        $data = [
            'topAnime' => Anime::whereNotNull('skor')->orderByDesc('skor')->orderByDesc('id')->take(8)->get(),
        ];

        if (auth()->check()) {
            $userId = auth()->id();
            $entri = fn () => UserAnime::where('user_id', $userId);

            $data['stats'] = [
                'total' => $entri()->count(),
                'selesai' => $entri()->where('status', 'Selesai')->count(),
                'sedang' => $entri()->where('status', 'Sedang ditonton')->count(),
                'favorit' => $entri()->where('favorit', true)->count(),
                'episode' => (int) $entri()->sum('episode_ditonton'),
                'skor' => $entri()->whereNotNull('skor')->avg('skor'),
            ];
            $data['lanjut'] = $entri()->where('status', 'Sedang ditonton')->with('anime')->latest()->take(4)->get();
            $data['favoritList'] = $entri()->where('favorit', true)->with('anime')->latest()->take(4)->get();
        }

        return view('anime.home', $data);
    }

    /**
     * Potongan beranda (hero + Musim Ini) yang dimuat lewat JS setelah skeleton tampil.
     */
    public function season(AnimeApiService $api): Response
    {
        $inSeason = $this->katalogMusimBerjalan($api);

        return response()->view('anime._home-season', [
            'inSeason' => $inSeason->take(6)->values(),
            'heroSlides' => $inSeason->take(3)->values(),
        ])->header('Cache-Control', 'no-store');
    }

    public function index(Request $request, AnimeApiService $api): View
    {
        $q = trim((string) $request->query('q', ''));
        $apiError = null;

        if (config('services.auto_catalog')) {
            if ($q !== '') {
                $hasil = $api->cari($q);
                if (is_array($hasil)) {
                    $this->simpanKatalog($hasil);
                } else {
                    $apiError = $this->pesanApiGagal();
                }
            } else {
                $this->katalogMusimBerjalan($api);
            }
        }

        $query = Anime::query();

        if ($q !== '') {
            $query->where(function ($w) use ($q) {
                $w->where('judul', 'like', "%{$q}%")
                    ->orWhere('judul_alternatif', 'like', "%{$q}%");
            });
        }

        $genre = (string) $request->query('genre', '');
        if ($genre !== '') {
            $query->where(function ($w) use ($genre) {
                $w->where('genre', $genre)
                    ->orWhere('genre', 'like', "{$genre}, %")
                    ->orWhere('genre', 'like', "%, {$genre}")
                    ->orWhere('genre', 'like', "%, {$genre}, %");
            });
        }

        $tipe = (string) $request->query('tipe', '');
        if ($tipe !== '') {
            $query->where('tipe', $tipe);
        }

        $statusTayang = (string) $request->query('status_tayang', '');
        if ($statusTayang !== '') {
            if ($statusTayang === 'Upcoming') {
                // Katalog belum punya baris berstatus "Upcoming"; baris tanpa status dengan tahun >= tahun ini dianggap belum tayang.
                $tahunIni = (int) date('Y');
                $query->where(function ($w) use ($tahunIni) {
                    $w->where('status_tayang', 'Upcoming')
                        ->orWhere(function ($w2) use ($tahunIni) {
                            $w2->whereNull('status_tayang')->where('tahun', '>=', $tahunIni);
                        });
                });
            } else {
                $query->where('status_tayang', $statusTayang);
            }
        }

        $musim = (string) $request->query('musim', '');
        if ($musim !== '') {
            $query->where('musim', $musim);
        }

        $tahun = (string) $request->query('tahun', '');
        if ($tahun !== '' && ctype_digit($tahun)) {
            $query->where('tahun', (int) $tahun);
        } elseif ($musim !== '') {
            // Filter "Musim" tanpa Tahun = musim berjalan tahun ini
            $query->where('tahun', (int) date('Y'));
        }

        $sortDiminta = (string) $request->query('sort', '');
        $sort = $sortDiminta !== '' ? $sortDiminta : (($musim !== '' || $statusTayang !== '') ? 'tahun' : 'skor');
        match ($sort) {
            'judul' => $query->orderBy('judul'),
            'tahun' => $query->orderByDesc('tahun')->orderByDesc('skor')->orderByDesc('id'),
            'baru' => $query->orderByDesc('created_at')->orderByDesc('id'),
            default => $query->orderByDesc('skor')->orderByDesc('id'),
        };

        $anime = $query->paginate(24)->withQueryString();

        $genres = Cache::remember('anime.genres', 600, function () {
            return Anime::whereNotNull('genre')->distinct()->pluck('genre')
                ->flatMap(fn ($g) => array_map('trim', explode(',', $g)))
                ->filter()
                ->unique(fn ($g) => mb_strtolower($g))
                ->sort(SORT_NATURAL | SORT_FLAG_CASE)
                ->values()
                ->all();
        });

        $optsTipe = Anime::whereNotNull('tipe')->distinct()->orderBy('tipe')->pluck('tipe')->all();
        $optsStatus = Anime::whereNotNull('status_tayang')->distinct()->orderBy('status_tayang')->pluck('status_tayang')->all();
        $optsTahun = Anime::whereNotNull('tahun')->distinct()->orderByDesc('tahun')->limit(24)->pluck('tahun')->all();
        $optsMusim = ['winter' => 'Winter', 'spring' => 'Spring', 'summer' => 'Summer', 'fall' => 'Fall'];

        $daftarIds = auth()->check()
            ? UserAnime::where('user_id', auth()->id())->pluck('anime_id')->all()
            : [];

        [$judulHalaman, $subJudul] = $this->judulKatalog($q, $statusTayang, $musim, $tipe, $genre, $tahun);

        return view('anime.index', compact(
            'anime', 'genres', 'q', 'genre', 'sort', 'sortDiminta', 'daftarIds', 'apiError',
            'tipe', 'statusTayang', 'musim', 'tahun', 'optsTipe', 'optsStatus', 'optsTahun', 'optsMusim',
            'judulHalaman', 'subJudul'
        ));
    }

    /**
     * Judul & subjudul halaman katalog sesuai filter yang aktif.
     */
    private function judulKatalog(string $q, string $status, string $musim, string $tipe, string $genre, string $tahun): array
    {
        if ($q !== '') {
            return ['Hasil Pencarian', 'Hasil untuk "'.$q.'"'];
        }
        if ($status === 'Airing') {
            return ['Sedang Tayang', 'Anime yang sedang tayang'];
        }
        if ($status === 'Upcoming') {
            return ['Akan Datang', 'Anime yang belum tayang'];
        }
        if ($status !== '') {
            $label = ['Finished' => 'Selesai'][$status] ?? $status;

            return [$label, 'Anime berstatus '.$label];
        }
        if ($musim !== '') {
            $label = ucfirst($musim);
            if ($tahun !== '') {
                return ['Musim '.$label.' '.$tahun, 'Anime musim '.$label.' tahun '.$tahun];
            }

            return ['Musim Ini', 'Anime musim '.$label.' '.date('Y')];
        }
        if ($tipe !== '') {
            return [$tipe.' Anime', 'Anime dengan format '.$tipe];
        }
        if ($genre !== '') {
            return [$genre.' Anime', 'Anime bergenre '.$genre];
        }
        if ($tahun !== '') {
            return ['Anime '.$tahun, 'Anime rilis tahun '.$tahun];
        }

        return ['Paling Populer', 'Anime paling populer sepanjang masa'];
    }

    public function show(Anime $anime, AnimeApiService $api): View
    {
        $anime->load(['ulasan.user']);

        $myEntry = auth()->check()
            ? UserAnime::where('user_id', auth()->id())->where('anime_id', $anime->id)->first()
            : null;

        $rank = $anime->skor !== null
            ? Anime::where('skor', '>', $anime->skor)->count() + 1
            : null;

        if (config('services.auto_catalog')) {
            $detail = $api->detailTambahan($anime->mal_id, $anime->episode);
        } else {
            $episodes = [];
            for ($i = 1; $i <= min((int) $anime->episode, 60); $i++) {
                $episodes[] = ['nomor' => $i, 'judul' => 'Episode '.$i, 'tanggal' => null];
            }
            $detail = ['characters' => [], 'episodes' => $episodes];
        }

        $genrePertama = $anime->genre_list[0] ?? null;
        $related = Anime::where('id', '!=', $anime->id)
            ->when($genrePertama, fn ($w) => $w->where('genre', 'like', "%{$genrePertama}%"))
            ->orderByDesc('skor')
            ->take(4)
            ->get();
        if ($related->isEmpty()) {
            $related = Anime::where('id', '!=', $anime->id)->orderByDesc('skor')->take(4)->get();
        }

        return view('anime.show', compact('anime', 'myEntry', 'rank', 'detail', 'related'));
    }

    public function myList(Request $request): View
    {
        $userId = $request->user()->id;
        $entri = fn () => UserAnime::where('user_id', $userId);

        $stats = [
            'total' => $entri()->count(),
            'sedang' => $entri()->where('status', 'Sedang ditonton')->count(),
            'selesai' => $entri()->where('status', 'Selesai')->count(),
            'belum' => $entri()->where('status', 'Belum ditonton')->count(),
            'ditunda' => $entri()->where('status', 'Ditunda')->count(),
            'dibatalkan' => $entri()->where('status', 'Dibatalkan')->count(),
            'skor' => $entri()->whereNotNull('skor')->avg('skor'),
            'episode' => (int) $entri()->sum('episode_ditonton'),
        ];

        $status = (string) $request->query('status', '');
        if (! in_array($status, UserAnime::STATUSES, true)) {
            $status = '';
        }

        $q = trim((string) $request->query('q', ''));
        $sort = (string) $request->query('sort', 'skor');

        $query = $entri()->with('anime');
        if ($status !== '') {
            $query->where('status', $status);
        }
        if ($q !== '') {
            $query->whereHas('anime', fn ($w) => $w->where('judul', 'like', "%{$q}%"));
        }
        match ($sort) {
            'judul' => $query->whereHas('anime', fn ($w) => $w->orderBy('judul'))->orderBy('id'),
            'progres' => $query->orderByDesc('episode_ditonton'),
            'baru' => $query->orderByDesc('updated_at')->orderByDesc('id'),
            default => $query->orderByDesc('skor')->orderByDesc('updated_at'),
        };

        $daftar = $query->paginate(18)->withQueryString();

        return view('anime.mylist', [
            'daftar' => $daftar,
            'stats' => $stats,
            'status' => $status,
            'q' => $q,
            'sort' => $sort,
            'statuses' => UserAnime::STATUSES,
            'statusLabels' => UserAnime::STATUS_LABELS,
        ]);
    }

    public function create(): View
    {
        Gate::authorize('kelola-anime', new Anime);

        return view('anime.create');
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('kelola-anime', new Anime);
        $data = $this->validatedData($request);
        if ($request->hasFile('poster_file')) {
            $path = BerkasPublik::simpan($request->file('poster_file'), BerkasPublik::FOLDER_POSTER);
            $data['poster_url'] = BerkasPublik::url($path);
        }
        Anime::create($data);
        Cache::forget('anime.genres');

        return redirect()->route('anime.index')->with('success', 'Anime berhasil ditambahkan.');
    }

    public function edit(Anime $anime): View
    {
        Gate::authorize('kelola-anime', $anime);

        return view('anime.edit', compact('anime'));
    }

    public function update(Request $request, Anime $anime): RedirectResponse
    {
        Gate::authorize('kelola-anime', $anime);
        $data = $this->validatedData($request);
        $posterLama = $anime->poster_url;
        $posterBaru = null;
        if ($request->hasFile('poster_file')) {
            // Simpan file baru dulu; file lama baru dihapus setelah update sukses.
            $posterBaru = BerkasPublik::simpan($request->file('poster_file'), BerkasPublik::FOLDER_POSTER);
            $data['poster_url'] = BerkasPublik::url($posterBaru);
        }
        $anime->update($data);
        if ($posterBaru !== null) {
            BerkasPublik::hapusUrl($posterLama, BerkasPublik::FOLDER_POSTER);
        }
        Cache::forget('anime.genres');

        return redirect()->route('anime.index')->with('success', 'Anime berhasil diperbarui.');
    }

    public function destroy(Anime $anime): RedirectResponse
    {
        Gate::authorize('kelola-anime', $anime);
        BerkasPublik::hapusUrl($anime->poster_url, BerkasPublik::FOLDER_POSTER);
        $anime->delete();
        Cache::forget('anime.genres');

        return redirect()->route('anime.index')->with('success', 'Anime berhasil dihapus.');
    }

    /**
     * Simpan / perbarui entri user di My List (dipakai modal Add to List).
     */
    public function tambahKeDaftar(Request $request, Anime $anime): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:'.implode(',', UserAnime::STATUSES)],
            'episode_ditonton' => ['nullable', 'integer', 'min:0', 'max:10000'],
            'skor' => ['nullable', 'numeric', 'min:0', 'max:10'],
            'favorit' => ['nullable', 'boolean'],
            'catatan' => ['nullable', 'string'],
        ]);

        $entri = UserAnime::firstOrNew([
            'user_id' => $request->user()->id,
            'anime_id' => $anime->id,
        ]);

        $entri->status = $data['status'];
        $entri->episode_ditonton = $data['episode_ditonton'] ?? null;
        if ($anime->episode && $entri->episode_ditonton !== null && $entri->episode_ditonton > $anime->episode) {
            $entri->episode_ditonton = $anime->episode;
        }
        if (array_key_exists('skor', $data)) {
            $entri->skor = $data['skor'];
        }
        $entri->favorit = $request->boolean('favorit');
        if (array_key_exists('catatan', $data)) {
            $entri->catatan = filled($data['catatan'] ?? null) ? $data['catatan'] : null;
        }
        if ($anime->episode && $entri->episode_ditonton !== null && $entri->episode_ditonton >= $anime->episode) {
            $entri->status = 'Selesai';
        } elseif ($entri->status === 'Belum ditonton' && ($entri->episode_ditonton ?? 0) > 0) {
            $entri->status = 'Sedang ditonton';
        }
        $entri->save();

        return back()->with('success', 'Disimpan ke Daftar Saya.');
    }

    public function toggleFavorit(Anime $anime): JsonResponse
    {
        $entri = UserAnime::firstOrNew([
            'user_id' => auth()->id(),
            'anime_id' => $anime->id,
        ]);
        $entri->favorit = ! $entri->favorit;
        if (! $entri->exists) {
            $entri->status = 'Belum ditonton';
        }
        $entri->save();

        return response()->json(['favorit' => $entri->favorit]);
    }

    public function updateProgres(Request $request, Anime $anime): JsonResponse
    {
        $data = $request->validate([
            'episode_ditonton' => ['nullable', 'integer', 'min:0', 'max:10000'],
        ]);

        $entri = UserAnime::firstOrNew([
            'user_id' => $request->user()->id,
            'anime_id' => $anime->id,
        ]);

        $nilai = $data['episode_ditonton'] ?? null;
        if ($nilai !== null && $anime->episode && $nilai > $anime->episode) {
            $nilai = $anime->episode;
        }

        $entri->episode_ditonton = $nilai;
        if ($nilai !== null && $anime->episode && $nilai >= $anime->episode) {
            $entri->status = 'Selesai';
        } elseif ($entri->status === 'Belum ditonton' && ($nilai ?? 0) > 0) {
            $entri->status = 'Sedang ditonton';
        }
        if (! $entri->exists && ! $entri->status) {
            $entri->status = 'Belum ditonton';
        }
        $entri->save();

        return response()->json([
            'episode_ditonton' => $entri->episode_ditonton,
            'status' => $entri->status,
        ]);
    }

    public function hapusDariDaftar(Request $request, Anime $anime): RedirectResponse
    {
        $dihapus = UserAnime::where('user_id', $request->user()->id)
            ->where('anime_id', $anime->id)
            ->delete();

        return back()->with($dihapus ? 'success' : 'error', $dihapus ? 'Anime dihapus dari Daftar Saya.' : 'Anime tidak ada di Daftar Saya.');
    }

    private function pesanApiGagal(): string
    {
        return config('services.anilist_fallback', true)
            ? 'Jikan dan AniList sedang tidak bisa dihubungi. Coba lagi nanti.'
            : 'Jikan sedang tidak bisa dihubungi. Coba lagi nanti.';
    }

    public function cariJikan(Request $request, AnimeApiService $api): JsonResponse
    {
        $q = $request->string('q')->trim()->toString();

        if ($q === '') {
            return response()->json(['results' => []]);
        }

        $results = $api->cari($q);

        if ($results === null) {
            return response()->json(['error' => $this->pesanApiGagal()], 502);
        }

        return response()->json(['results' => $results]);
    }

    /**
     * Anime musim berjalan dari API (cache 6 jam), otomatis di-upsert ke tabel anime master.
     *
     * @return Collection<int, Anime>
     */
    private function katalogMusimBerjalan(AnimeApiService $api): Collection
    {
        if (! config('services.auto_catalog')) {
            return collect();
        }

        $items = $api->berjalan(24);
        if ($items === null) {
            return Anime::orderByDesc('skor')->orderByDesc('id')->take(12)->get();
        }

        $this->simpanKatalog($items);
        $malIds = array_values(array_filter(array_column($items, 'mal_id')));

        $rows = Anime::whereIn('mal_id', $malIds)->get()->keyBy('mal_id');
        $tahunIni = (int) date('Y');

        return collect($items)
            ->map(fn ($item) => $rows->get($item['mal_id'] ?? 0))
            ->filter()
            // Buang judul lama yang masih tayang (mis. One Piece 1999, Detective Conan 1996)
            ->filter(fn (Anime $anime) => $anime->tahun !== null && $anime->tahun >= $tahunIni)
            // Urutkan tetap: tahun terbaru, lalu skor tertinggi, lalu judul
            ->sortBy([['tahun', 'desc'], ['skor', 'desc'], ['judul', 'asc']])
            ->values();
    }

    /**
     * Upsert otomatis hasil API ke tabel anime master berdasarkan mal_id.
     *
     * @param  array<int, array<string, mixed>>  $items
     */
    private function simpanKatalog(array $items): void
    {
        $berubah = 0;
        foreach ($items as $item) {
            $malId = $item['mal_id'] ?? null;
            $judul = trim((string) ($item['judul'] ?? ''));
            if (! $malId || $judul === '') {
                continue;
            }

            $anime = Anime::where('mal_id', $malId)->first()
                ?? $this->cariKembarTanpaMalId($judul, (string) ($item['judul_alternatif'] ?? ''), $item['tahun'] ?? null)
                ?? new Anime;
            $anime->mal_id = $malId;
            $anime->fill([
                'judul' => $judul,
                'judul_alternatif' => $item['judul_alternatif'] ?? $anime->judul_alternatif,
                'tahun' => $item['tahun'] ?? $anime->tahun,
                'tipe' => $item['tipe'] ?? $anime->tipe,
                'status_tayang' => $item['status_tayang'] ?? $anime->status_tayang,
                'musim' => $item['musim'] ?? $anime->musim,
                'studio' => $item['studio'] ?? $anime->studio,
                'genre' => $item['genre'] ?? $anime->genre,
                'skor' => $item['skor'] ?? $anime->skor,
                'episode' => $item['episode'] ?? $anime->episode,
                'sinopsis' => $item['sinopsis'] ?? $anime->sinopsis,
                'poster_url' => $item['poster_url'] ?? $anime->poster_url,
                'trailer_youtube_id' => $item['trailer_youtube_id'] ?? $anime->trailer_youtube_id,
            ]);
            if ($anime->isDirty()) {
                $anime->save();
                $berubah++;
            }
        }

        if ($berubah > 0) {
            Cache::forget('anime.genres');
        }
    }

    /**
     * Cari baris dump (mal_id NULL) yang judul/alternatifnya sama dengan item API
     * agar sync mengisi mal_id di baris itu, bukan membuat baris kembar baru.
     */
    private function cariKembarTanpaMalId(string $judul, string $judulAlt, mixed $tahun): ?Anime
    {
        $judulDicari = array_values(array_filter(array_unique([$judul, $judulAlt]), fn ($t) => trim($t) !== ''));
        if ($judulDicari === []) {
            return null;
        }

        $query = Anime::whereNull('mal_id');
        if ($tahun) {
            $query->where(function ($q) use ($tahun) {
                $q->whereNull('tahun')->orWhere('tahun', (int) $tahun);
            });
        }

        return $query->where(function ($q) use ($judulDicari) {
            foreach ($judulDicari as $teks) {
                $lower = mb_strtolower(trim($teks));
                $q->orWhereRaw('LOWER(judul) = ?', [$lower])
                    ->orWhereRaw('LOWER(judul_alternatif) = ?', [$lower]);
            }
        })->orderByRaw('mal_id IS NOT NULL')->orderBy('id')->first();
    }

    private function validatedData(Request $request): array
    {
        $data = $request->validate([
            'judul' => ['required', 'string', 'max:200'],
            'judul_alternatif' => ['nullable', 'string', 'max:200'],
            'tahun' => ['nullable', 'integer', 'min:1917', 'max:2100'],
            'tipe' => ['nullable', 'string', 'max:20'],
            'status_tayang' => ['nullable', 'string', 'max:20'],
            'musim' => ['nullable', 'string', 'max:10'],
            'studio' => ['nullable', 'string', 'max:120'],
            'genre' => ['nullable', 'string', 'max:200'],
            'skor' => ['nullable', 'numeric', 'min:0', 'max:10'],
            'episode' => ['nullable', 'integer', 'min:1', 'max:10000'],
            'sinopsis' => ['nullable', 'string'],
            'poster_url' => ['nullable', 'url', 'max:500'],
            'poster_file' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048', $this->fileTidakKosong('File poster kosong atau tidak terbaca.')],
            'trailer_youtube_id' => ['nullable', 'string', 'max:32', 'regex:/^[A-Za-z0-9_-]*$/'],
        ], [
            'poster_file.file' => 'Poster harus berupa file yang valid.',
            'poster_file.image' => 'File poster harus berupa gambar.',
            'poster_file.mimes' => 'Format poster harus jpg, jpeg, png, atau webp.',
            'poster_file.max' => 'Ukuran poster maksimal 2 MB.',
            'judul.required' => 'Judul wajib diisi.',
            'judul.max' => 'Judul maksimal 200 karakter.',
            'tahun.integer' => 'Tahun harus berupa angka.',
            'tahun.min' => 'Tahun tidak valid.',
            'skor.numeric' => 'Skor harus berupa angka.',
            'skor.min' => 'Skor minimal 0.',
            'skor.max' => 'Skor maksimal 10.',
            'episode.integer' => 'Episode harus berupa angka.',
            'poster_url.url' => 'URL poster tidak valid.',
        ]);

        return $data;
    }

    /**
     * Tolak file kosong (0 byte) walau ekstensi/MIME-nya tampak sesuai.
     */
    private function fileTidakKosong(string $pesan): \Closure
    {
        return function (string $attribute, mixed $value, \Closure $fail) use ($pesan): void {
            if ($value instanceof UploadedFile && $value->getSize() === 0) {
                $fail($pesan);
            }
        };
    }
}
