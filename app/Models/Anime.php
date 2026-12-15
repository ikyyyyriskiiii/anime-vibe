<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Anime extends Model
{
    protected $table = 'anime';

    protected $appends = ['genre_list'];

    protected $casts = [
        'favorit' => 'boolean',
    ];

    protected $fillable = [
        'mal_id',
        'user_id',
        'rak_id',
        'judul',
        'judul_alternatif',
        'tahun',
        'status',
        'genre',
        'favorit',
        'skor',
        'episode',
        'episode_ditonton',
        'sinopsis',
        'catatan',
        'poster_url',
        'trailer_youtube_id',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function rak()
    {
        return $this->belongsTo(Rak::class);
    }

    public function ulasan()
    {
        return $this->hasMany(Ulasan::class);
    }

    public function getGenreListAttribute(): array
    {
        return array_values(array_filter(array_map('trim', explode(',', (string) $this->genre))));
    }

    public function getStatusBadgeAttribute(): string
    {
        return match ($this->status) {
            'Sedang ditonton' => 'info',
            'Selesai' => 'success',
            'Ditunda' => 'warning',
            'Dibatalkan' => 'danger',
            default => 'muted',
        };
    }
}
