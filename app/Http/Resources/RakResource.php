<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RakResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nama_rak' => $this->nama_rak,
            'deskripsi' => $this->deskripsi,
            'pemilik' => $this->whenLoaded('user', fn () => $this->user->name),
            'jumlah_anime' => $this->whenCounted('anime'),
            'anime' => AnimeResource::collection($this->whenLoaded('anime')),
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
