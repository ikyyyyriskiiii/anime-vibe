<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\AnimeResource;
use App\Models\Anime;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class AnimeApiController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = Anime::with(['ulasan.user']);

        if ($q = trim((string) $request->query('q', ''))) {
            $query->where(function ($w) use ($q) {
                $w->where('judul', 'like', "%{$q}%")
                    ->orWhere('judul_alternatif', 'like', "%{$q}%");
            });
        }

        if ($genre = (string) $request->query('genre', '')) {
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

        $perPage = max(1, min(100, (int) $request->query('per_page', 20)));

        return AnimeResource::collection(
            $query->orderBy('judul')->paginate($perPage)->withQueryString()
        );
    }

    public function show(Anime $anime): AnimeResource
    {
        $anime->load(['ulasan.user']);

        return new AnimeResource($anime);
    }
}
