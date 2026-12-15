<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Ulasan extends Model
{
    protected $table = 'ulasan';

    protected $fillable = [
        'anime_id',
        'user_id',
        'rating',
        'tanggal_tonton',
        'komentar',
        'foto_hasil',
    ];

    protected $casts = [
        'tanggal_tonton' => 'date',
    ];

    public function anime()
    {
        return $this->belongsTo(Anime::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
