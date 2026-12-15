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
        $query = Anime::with(['rak', 'ulasan.user']);

        if ($q = trim((string) $request->query('q', ''))) {
            $query->where(function ($w) use ($q) {
                $w->where('judul', 'like', "%{$q}%")
                    ->orWhere('judul_alternatif', 'like', "%{$q}%");
            });
        }

        if ($status = (string) $request->query('status', '')) {
            $query->where('status', $status);
        }

        if ($genre = (string) $request->query('genre', '')) {
            $query->where('genre', 'like', "%{$genre}%");
        }

        $perPage = max(1, min(100, (int) $request->query('per_page', 20)));

        return AnimeResource::collection(
            $query->orderBy('judul')->paginate($perPage)->withQueryString()
        );
    }

    public function show(Anime $anime): AnimeResource
    {
        $anime->load(['rak', 'ulasan.user']);

        return new AnimeResource($anime);
    }
}
