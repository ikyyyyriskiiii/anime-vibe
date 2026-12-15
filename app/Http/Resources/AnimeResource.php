<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AnimeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'mal_id' => $this->mal_id,
            'judul' => $this->judul,
            'judul_alternatif' => $this->judul_alternatif,
            'tahun' => $this->tahun,
            'status' => $this->status,
            'genre' => $this->genre,
            'favorit' => (bool) $this->favorit,
            'skor' => $this->skor !== null ? (float) $this->skor : null,
            'episode' => $this->episode,
            'episode_ditonton' => $this->episode_ditonton,
            'sinopsis' => $this->sinopsis,
            'poster_url' => $this->poster_url,
            'rak' => $this->whenLoaded('rak', fn () => $this->rak ? [
                'id' => $this->rak->id,
                'nama_rak' => $this->rak->nama_rak,
            ] : null),
            'ulasan' => UlasanResource::collection($this->whenLoaded('ulasan')),
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
