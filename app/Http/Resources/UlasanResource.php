<?php

namespace App\Http\Resources;

use App\Support\BerkasPublik;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UlasanResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'rating' => $this->rating,
            'tanggal_tonton' => $this->tanggal_tonton?->toDateString(),
            'komentar' => $this->komentar,
            'foto_hasil_url' => $this->foto_hasil ? BerkasPublik::url($this->foto_hasil) : null,
            'pengguna' => $this->whenLoaded('user', fn () => $this->user?->name),
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
