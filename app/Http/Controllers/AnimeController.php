<?php

namespace App\Http\Controllers;

use App\Models\Anime;
use App\Services\AnimeApiService;
use App\Services\AnimeRecommendationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AnimeController extends Controller
{
    public function home(): View
    {
        $total = Anime::count();
        $selesai = Anime::where('status', 'Selesai')->count();
        $sedang = Anime::where('status', 'Sedang ditonton')->count();
        $favorit = Anime::where('favorit', true)->count();
        $episodeDitonton = (int) Anime::sum('episode_ditonton');
        $skorRata = Anime::whereNotNull('skor')->avg('skor');

        $lanjut = Anime::where('status', 'Sedang ditonton')->latest()->take(4)->get();
        $favoritList = Anime::where('favorit', true)->latest()->take(4)->get();
        $terbaru = Anime::latest()->take(6)->get();

        return view('anime.home', compact(
            'total', 'selesai', 'sedang', 'favorit', 'episodeDitonton', 'skorRata',
            'lanjut', 'favoritList', 'terbaru'
        ));
    }

    public function index(Request $request): View
    {
        $query = Anime::query();

        $q = trim((string) $request->query('q', ''));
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

        $status = (string) $request->query('status', '');
        if ($status !== '') {
            $query->where('status', $status);
        }

        if ($request->boolean('favorit')) {
            $query->where('favorit', true);
        }

        $sort = (string) $request->query('sort', 'baru');
        match ($sort) {
            'judul' => $query->orderBy('judul'),
            'skor' => $query->orderByDesc('skor')->orderByDesc('id'),
            'tahun' => $query->orderByDesc('tahun')->orderByDesc('id'),
            default => $query->orderByDesc('created_at')->orderByDesc('id'),
        };

        $anime = $query->paginate(24)->withQueryString();

        $genres = \Illuminate\Support\Facades\Cache::remember('anime.genres', 600, function () {
            $genres = Anime::whereNotNull('genre')->distinct()->pluck('genre')
                ->flatMap(fn ($g) => array_map('trim', explode(',', $g)))
                ->filter()
                ->unique(fn ($g) => mb_strtolower($g))
                ->sort(SORT_NATURAL | SORT_FLAG_CASE)
                ->values();

            return $genres->all();
        });

        return view('anime.index', compact('anime', 'genres', 'q', 'genre', 'status', 'sort'));
    }

    public function acak(): JsonResponse
    {
        $anime = Anime::inRandomOrder()->first();

        return response()->json($anime);
    }

    public function statistik(): View
    {
        $perStatusRaw = Anime::selectRaw('status, COUNT(*) as jumlah')->groupBy('status')->pluck('jumlah', 'status');

        $total = (int) $perStatusRaw->sum();
        $selesai = (int) ($perStatusRaw['Selesai'] ?? 0);
        $sedang = (int) ($perStatusRaw['Sedang ditonton'] ?? 0);
        $belum = (int) ($perStatusRaw['Belum ditonton'] ?? 0);
        $ditunda = (int) ($perStatusRaw['Ditunda'] ?? 0);
        $dibatalkan = (int) ($perStatusRaw['Dibatalkan'] ?? 0);
        $favorit = Anime::where('favorit', true)->count();

        $episodeDitonton = (int) Anime::sum('episode_ditonton');
        $episodeTotal = (int) Anime::sum('episode');

        $skorRata = Anime::whereNotNull('skor')->avg('skor');
        $skorTertinggi = Anime::whereNotNull('skor')->orderByDesc('skor')->take(5)->get();

        $perStatus = [
            'Selesai' => $selesai,
            'Sedang ditonton' => $sedang,
            'Belum ditonton' => $belum,
            'Ditunda' => $ditunda,
            'Dibatalkan' => $dibatalkan,
        ];

        $perGenre = Anime::whereNotNull('genre')->pluck('genre')
            ->flatMap(fn ($g) => array_map('trim', explode(',', $g)))
            ->filter()
            ->countBy()
            ->sortDesc()
            ->take(10);

        $perTahun = Anime::whereNotNull('tahun')
            ->selectRaw('tahun, COUNT(*) as jumlah')
            ->groupBy('tahun')
            ->orderByDesc('tahun')
            ->take(10)
            ->pluck('jumlah', 'tahun');

        return view('anime.statistik', compact(
            'total', 'selesai', 'sedang', 'belum', 'ditunda', 'dibatalkan', 'favorit',
            'episodeDitonton', 'episodeTotal', 'skorRata', 'skorTertinggi',
            'perStatus', 'perGenre', 'perTahun'
        ));
    }

    public function create(): View
    {
        $rak = \App\Models\Rak::where('user_id', auth()->id())->orderBy('nama_rak')->get();

        return view('anime.create', compact('rak'));
    }

    public function importForm(): View
    {
        $syncTerakhir = Cache::get('anime.sync.last');
        $syncRingkasan = Cache::get('anime.sync.summary', []);

        return view('anime.import', compact('syncTerakhir', 'syncRingkasan'));
    }

    public function saran(): View
    {
        $aiSiap = trim((string) config('services.openai.key')) !== '';

        return view('anime.saran', compact('aiSiap'));
    }

    public function saranData(Request $request, AnimeRecommendationService $service): JsonResponse
    {
        $limit = max(1, min(12, (int) $request->query('limit', 6)));
        $pakaiAi = !$request->boolean('lokal');

        return response()->json($service->suggest($limit, $pakaiAi));
    }

    public function syncJikan(): JsonResponse
    {
        Artisan::call('anime:sync-jikan');

        return response()->json([
            'output' => trim(Artisan::output()),
            'terakhir' => Cache::get('anime.sync.last'),
            'ringkasan' => Cache::get('anime.sync.summary', []),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validatedData($request);
        if ($request->hasFile('poster_file')) {
            $path = $request->file('poster_file')->store('posters', 'public');
            $data['poster_url'] = asset('storage/' . $path);
        }
        $data['user_id'] = $request->user()->id;
        Anime::create($data);

        return redirect()->route('anime.index')->with('success', 'Anime berhasil ditambahkan.');
    }
    public function show(Anime $anime): View
    {
        $anime->load(['rak', 'ulasan.user']);

        return view('anime.show', compact('anime'));
    }

    public function edit(Anime $anime): View
    {
        Gate::authorize('kelola-anime', $anime);
        $rak = \App\Models\Rak::where('user_id', auth()->id())->orderBy('nama_rak')->get();

        return view('anime.edit', compact('anime', 'rak'));
    }

    public function update(Request $request, Anime $anime): RedirectResponse
    {
        Gate::authorize('kelola-anime', $anime);
        $data = $this->validatedData($request);
        if ($request->hasFile('poster_file')) {
            $this->hapusPosterLama($anime);
            $path = $request->file('poster_file')->store('posters', 'public');
            $data['poster_url'] = asset('storage/' . $path);
        }
        $anime->update($data);

        return redirect()->route('anime.index')->with('success', 'Anime berhasil diperbarui.');
    }

    private function hapusPosterLama(Anime $anime): void
    {
        $url = (string) $anime->poster_url;
        $prefix = asset('storage/');
        if ($url !== '' && str_starts_with($url, $prefix)) {
            \Illuminate\Support\Facades\Storage::disk('public')->delete(substr($url, strlen($prefix)));
        }
    }

    public function destroy(Anime $anime): RedirectResponse
    {
        Gate::authorize('kelola-anime', $anime);
        $anime->delete();
        \Illuminate\Support\Facades\Cache::forget('anime.genres');

        return redirect()->route('anime.index')->with('success', 'Anime berhasil dihapus.');
    }

    public function toggleFavorit(Anime $anime): JsonResponse
    {
        Gate::authorize('kelola-anime', $anime);
        $anime->favorit = !$anime->favorit;
        $anime->save();

        return response()->json(['favorit' => $anime->favorit]);
    }

    public function updateProgres(Request $request, Anime $anime): JsonResponse
    {
        Gate::authorize('kelola-anime', $anime);
        $data = $request->validate([
            'episode_ditonton' => ['nullable', 'integer', 'min:0', 'max:10000'],
        ]);

        $nilai = $data['episode_ditonton'] ?? null;
        if ($nilai !== null && $anime->episode && $nilai > $anime->episode) {
            $nilai = $anime->episode;
        }

        $anime->episode_ditonton = $nilai;
        if ($nilai !== null && $anime->episode && $nilai >= $anime->episode) {
            $anime->status = 'Selesai';
        }
        $anime->save();

        return response()->json([
            'episode_ditonton' => $anime->episode_ditonton,
            'status' => $anime->status,
        ]);
    }

    public function export(): StreamedResponse
    {
        $headers = ['Content-Type' => 'text/csv; charset=UTF-8', 'Content-Disposition' => 'attachment; filename="koleksi-anime.csv"'];
        $kolom = ['judul', 'judul_alternatif', 'tahun', 'status', 'genre', 'favorit', 'skor', 'episode', 'episode_ditonton', 'sinopsis', 'catatan', 'poster_url', 'trailer_youtube_id'];

        return response()->streamDownload(function () use ($kolom) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $kolom);
            foreach (Anime::orderBy('judul')->cursor() as $a) {
                $row = [];
                foreach ($kolom as $k) {
                    $row[] = $a->{$k};
                }
                fputcsv($out, $row);
            }
            fclose($out);
        }, 'koleksi-anime.csv', $headers);
    }

    public function importJikan(Request $request): JsonResponse
    {
        $data = $request->validate([
            'items' => ['required', 'array', 'min:1', 'max:20'],
            'items.*.mal_id' => ['nullable', 'integer', 'min:1'],
            'items.*.judul' => ['required', 'string', 'max:200'],
            'items.*.judul_alternatif' => ['nullable', 'string', 'max:200'],
            'items.*.tahun' => ['nullable', 'integer', 'min:1917', 'max:2100'],
            'items.*.skor' => ['nullable', 'numeric', 'min:0', 'max:10'],
            'items.*.episode' => ['nullable', 'integer', 'min:1', 'max:10000'],
            'items.*.genre' => ['nullable', 'string', 'max:200'],
            'items.*.sinopsis' => ['nullable', 'string'],
            'items.*.poster_url' => ['nullable', 'string', 'max:500'],
            'items.*.trailer_youtube_id' => ['nullable', 'string', 'max:32'],
        ]);

        $tersimpan = 0;
        $dilewati = 0;
        foreach ($data['items'] as $item) {
            if (Anime::where('judul', $item['judul'])->exists()) {
                $dilewati++;
                continue;
            }
            Anime::create([
                'mal_id' => $item['mal_id'] ?? null,
                'judul' => $item['judul'],
                'judul_alternatif' => $item['judul_alternatif'] ?? null,
                'tahun' => $item['tahun'] ?? null,
                'status' => 'Belum ditonton',
                'genre' => $item['genre'] ?? null,
                'skor' => $item['skor'] ?? null,
                'episode' => $item['episode'] ?? null,
                'sinopsis' => $item['sinopsis'] ?? null,
                'poster_url' => $item['poster_url'] ?? null,
                'trailer_youtube_id' => $item['trailer_youtube_id'] ?? null,
                'user_id' => $request->user()?->id,
            ]);
            $tersimpan++;
        }

        return response()->json(['tersimpan' => $tersimpan, 'dilewati' => $dilewati]);
    }

    public function cariJikan(Request $request, AnimeApiService $api): JsonResponse
    {
        $q = $request->string('q')->trim()->toString();

        if ($q === '') {
            return response()->json(['results' => []]);
        }

        $results = $api->cari($q);

        if ($results === null) {
            return response()->json(['error' => 'Jikan dan AniList sedang tidak bisa dihubungi. Coba lagi nanti.'], 502);
        }

        return response()->json(['results' => $results]);
    }

    private function validatedData(Request $request): array
    {
        $data = $request->validate([
            'judul' => ['required', 'string', 'max:200'],
            'judul_alternatif' => ['nullable', 'string', 'max:200'],
            'tahun' => ['nullable', 'integer', 'min:1917', 'max:2100'],
            'status' => ['required', 'in:Belum ditonton,Sedang ditonton,Selesai,Ditunda,Dibatalkan'],
            'genre' => ['nullable', 'string', 'max:200'],
            'rak_id' => ['nullable', 'integer', 'exists:rak,id'],
            'favorit' => ['nullable', 'boolean'],
            'skor' => ['nullable', 'numeric', 'min:0', 'max:10'],
            'episode' => ['nullable', 'integer', 'min:1', 'max:10000'],
            'episode_ditonton' => ['nullable', 'integer', 'min:0', 'max:10000'],
            'sinopsis' => ['nullable', 'string'],
            'catatan' => ['nullable', 'string'],
            'poster_url' => ['nullable', 'url', 'max:500'],
            'poster_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'trailer_youtube_id' => ['nullable', 'string', 'max:32', 'regex:/^[A-Za-z0-9_-]*$/'],
        ], [
            'poster_file.image' => 'File poster harus berupa gambar.',
            'poster_file.mimes' => 'Format poster harus jpg, jpeg, png, atau webp.',
            'poster_file.max' => 'Ukuran poster maksimal 2 MB.',
            'judul.required' => 'Judul wajib diisi.',
            'judul.max' => 'Judul maksimal 200 karakter.',
            'tahun.integer' => 'Tahun harus berupa angka.',
            'tahun.min' => 'Tahun tidak valid.',
            'status.required' => 'Status wajib dipilih.',
            'status.in' => 'Status tidak dikenal.',
            'skor.numeric' => 'Skor harus berupa angka.',
            'skor.min' => 'Skor minimal 0.',
            'skor.max' => 'Skor maksimal 10.',
            'episode.integer' => 'Episode harus berupa angka.',
            'poster_url.url' => 'URL poster tidak valid.',
            'rak_id.exists' => 'Rak yang dipilih tidak ditemukan.',
        ]);

        $data['favorit'] = $request->boolean('favorit');

        return $data;
    }
}
