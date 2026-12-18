<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserAnime extends Model
{
    protected $table = 'user_anime';

    public const STATUSES = ['Belum ditonton', 'Sedang ditonton', 'Selesai', 'Ditunda', 'Dibatalkan'];

    public const STATUS_LABELS = [
        'Belum ditonton' => 'Belum ditonton',
        'Sedang ditonton' => 'Sedang ditonton',
        'Selesai' => 'Selesai',
        'Ditunda' => 'Ditunda',
        'Dibatalkan' => 'Dibatalkan',
    ];

    public static function labelUntuk(string $status): string
    {
        return self::STATUS_LABELS[$status] ?? $status;
    }

    public function getStatusLabelAttribute(): string
    {
        return self::labelUntuk((string) $this->status);
    }

    protected $fillable = [
        'user_id',
        'anime_id',
        'status',
        'episode_ditonton',
        'skor',
        'favorit',
        'catatan',
    ];

    protected $casts = [
        'favorit' => 'boolean',
        'skor' => 'float',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function anime()
    {
        return $this->belongsTo(Anime::class);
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

    public function getProgresPersenAttribute(): int
    {
        $total = (int) ($this->anime?->episode ?? 0);
        if ($total <= 0) {
            return 0;
        }

        return (int) max(0, min(100, round((($this->episode_ditonton ?? 0) / $total) * 100)));
    }
}
