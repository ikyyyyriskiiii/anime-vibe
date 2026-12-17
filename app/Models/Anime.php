<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Anime extends Model
{
    protected $table = 'anime';

    protected $appends = ['genre_list'];

    protected $fillable = [
        'mal_id',
        'judul',
        'judul_alternatif',
        'tahun',
        'tipe',
        'status_tayang',
        'musim',
        'studio',
        'genre',
        'skor',
        'episode',
        'sinopsis',
        'poster_url',
        'trailer_youtube_id',
    ];

    public function ulasan()
    {
        return $this->hasMany(Ulasan::class);
    }

    public function daftar()
    {
        return $this->hasMany(UserAnime::class);
    }

    public function getGenreListAttribute(): array
    {
        return array_values(array_filter(array_map('trim', explode(',', (string) $this->genre))));
    }

    /** Huruf awal judul untuk placeholder poster. */
    public function getInitialAttribute(): string
    {
        $judul = trim((string) ($this->judul ?? 'A'));

        return $judul !== '' ? mb_strtoupper(mb_substr($judul, 0, 1)) : 'A';
    }

    /** Warna gradien deterministik (0-359) untuk placeholder poster tanpa gambar. */
    public function getPlaceholderHueAttribute(): int
    {
        return abs((int) crc32((string) ($this->judul ?? ''))) % 360;
    }
}
