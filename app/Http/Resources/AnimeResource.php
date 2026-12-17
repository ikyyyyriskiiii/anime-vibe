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
            'tipe' => $this->tipe,
            'status_tayang' => $this->status_tayang,
            'musim' => $this->musim,
            'studio' => $this->studio,
            'genre' => $this->genre,
            'genre_list' => $this->genre_list,
            'skor' => $this->skor !== null ? (float) $this->skor : null,
            'episode' => $this->episode,
            'sinopsis' => $this->sinopsis,
            'poster_url' => $this->poster_url,
            'trailer_youtube_id' => $this->trailer_youtube_id,
            'ulasan' => UlasanResource::collection($this->whenLoaded('ulasan')),
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
