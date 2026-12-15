<?php

namespace App\Console\Commands;

use App\Services\AnimeApiService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class SyncJikanCommand extends Command
{
    protected $signature = 'anime:sync-jikan
        {--halaman=3 : Jumlah halaman musim berjalan yang diambil}';

    protected $description = 'Sinkronkan data Jikan (cadangan: AniList): perbarui anime lama dan tambahkan anime musim berjalan';

    public function handle(AnimeApiService $api): int
    {
        $maksHalaman = max(1, (int) $this->option('halaman'));

        $byMal = DB::table('anime')->whereNotNull('mal_id')->pluck('id', 'mal_id')->all();
        $titles = DB::table('anime')->pluck('judul')
            ->map(fn ($t) => mb_strtolower(trim((string) $t), 'UTF-8'))
            ->flip()->all();

        $diperbarui = 0;
        $baru = 0;
        $diproses = 0;

        for ($page = 1; $page <= $maksHalaman; $page++) {
            $media = $api->halamanBerjalan($page, 25);
            if ($media === null) {
                $this->warn("Gagal mengambil halaman {$page} dari Jikan maupun AniList.");
                break;
            }
            if ($media === []) {
                break;
            }

            foreach ($media as $row) {
                $diproses++;
                $malId = $row['mal_id'];
                unset($row['mal_id']);

                if ($malId !== null && isset($byMal[$malId])) {
                    $row['updated_at'] = now();
                    DB::table('anime')->where('id', $byMal[$malId])->update($row);
                    $diperbarui++;
                    continue;
                }

                $key = mb_strtolower($row['judul'], 'UTF-8');
                if (isset($titles[$key])) {
                    continue;
                }

                if ($malId !== null) {
                    $row['mal_id'] = $malId;
                }
                $row['status'] = 'Belum ditonton';
                $row['favorit'] = false;
                $row['created_at'] = now();
                $row['updated_at'] = now();

                $id = DB::table('anime')->insertGetId($row);
                if ($malId !== null) {
                    $byMal[$malId] = $id;
                }
                $titles[$key] = true;
                $baru++;
            }

            if (count($media) < 25) {
                break;
            }
            sleep(1);
        }

        Cache::forever('anime.sync.last', now()->toDateTimeString());
        Cache::forever('anime.sync.summary', [
            'diproses' => $diproses,
            'diperbarui' => $diperbarui,
            'baru' => $baru,
        ]);
        if ($baru > 0) {
            Cache::forget('anime.genres');
        }

        $this->info("Sinkron selesai: {$diproses} diproses, {$diperbarui} diperbarui, {$baru} baru.");

        return self::SUCCESS;
    }
}
