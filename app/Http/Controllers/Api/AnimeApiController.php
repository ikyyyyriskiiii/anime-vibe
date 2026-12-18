<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\AnimeResource;
use App\Models\Anime;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class AnimeApiController extends Controller
{
    /**
     * Daftar anime master (paginasi).
     *
     * Query: q, genre, per_page (1-100, default 20), page.
     * Relasi ulasan tidak dimuat di daftar agar payload ringan.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = Anime::query();

        if ($q = trim((string) $request->query('q', ''))) {
            $query->where(function ($w) use ($q) {
                $w->where('judul', 'like', "%{$q}%")
                    ->orWhere('judul_alternatif', 'like', "%{$q}%");
            });
        }

        if ($genre = trim((string) $request->query('genre', ''))) {
            $query->where('genre', 'like', "%{$genre}%");
        }

        if ($tipe = trim((string) $request->query('tipe', ''))) {
            $query->where('tipe', $tipe);
        }

        if ($tahun = (int) $request->query('tahun', 0)) {
            $query->where('tahun', $tahun);
        }

        if ($statusTayang = trim((string) $request->query('status_tayang', ''))) {
            $query->where('status_tayang', $statusTayang);
        }

        $perPage = $request->query('per_page', 20);
        $perPage = is_numeric($perPage) ? (int) $perPage : 20;
        $perPage = max(1, min(100, $perPage));

        return AnimeResource::collection(
            $query->orderBy('judul')->paginate($perPage)->withQueryString()
        );
    }

    /**
     * Detail satu anime beserta daftar ulasan (nama pengguna + URL foto).
     */
    public function show(int|string $anime): AnimeResource|JsonResponse
    {
        $model = Anime::with(['ulasan.user'])->find($anime);

        if ($model === null) {
            return response()->json(['message' => 'Anime tidak ditemukan.'], 404);
        }

        return new AnimeResource($model);
    }
}
