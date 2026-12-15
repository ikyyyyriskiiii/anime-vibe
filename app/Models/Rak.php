<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Rak extends Model
{
    protected $table = 'rak';

    protected $fillable = ['user_id', 'nama_rak', 'deskripsi'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function anime()
    {
        return $this->hasMany(Anime::class);
    }
}
