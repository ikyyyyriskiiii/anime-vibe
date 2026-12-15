<?php

namespace App\Console\Commands;

use App\Services\AnimeApiService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class ImportJikanCommand extends Command
{
    protected $signature = 'anime:import-jikan
        {--dari= : Tahun awal (default tahun lalu)}
        {--sampai= : Tahun akhir (default tahun ini)}';

    protected $description = 'Impor katalog anime per musim dari Jikan (cadangan: AniList) ke koleksi';

    private const MUSIM = ['winter', 'spring', 'summer', 'fall'];

    public function handle(AnimeApiService $api): int
    {
        $dari = (int) ($this->option('dari') ?: date('Y') - 1);
        $sampai = (int) ($this->option('sampai') ?: date('Y'));

        $existingMal = DB::table('anime')->whereNotNull('mal_id')->pluck('mal_id')->flip()->all();
        $existingTitles = DB::table('anime')->pluck('judul')
            ->map(fn ($t) => mb_strtolower(trim((string) $t), 'UTF-8'))
            ->flip()->all();

        $totalInserted = 0;
        $totalSeen = 0;

        for ($tahun = $dari; $tahun <= $sampai; $tahun++) {
            foreach (self::MUSIM as $musim) {
                $page = 1;
                $musimInserted = 0;
                $musimSeen = 0;

                while (true) {
                    $rows = $api->halamanMusim($tahun, $musim, $page, 25);
                    if ($rows === null) {
                        $this->error("Gagal mengambil {$tahun} {$musim} halaman {$page} dari Jikan maupun AniList, lanjut.");
                        break;
                    }
                    if ($rows === []) {
                        break;
                    }
                    $mediaCount = count($rows);
                    $musimSeen += $mediaCount;

                    $ready = [];
                    foreach ($rows as $row) {
                        if ($row['mal_id'] !== null && isset($existingMal[$row['mal_id']])) {
                            continue;
                        }
                        $key = mb_strtolower($row['judul'], 'UTF-8');
                        if (isset($existingTitles[$key])) {
                            continue;
                        }

                        $row['status'] = 'Belum ditonton';
                        $row['favorit'] = false;
                        $row['created_at'] = now();
                        $row['updated_at'] = now();
                        $ready[] = $row;
                    }

                    foreach (array_chunk($ready, 100) as $chunk) {
                        $inserted = DB::table('anime')->insertOrIgnore($chunk);
                        $musimInserted += $inserted;
                        $totalInserted += $inserted;
                    }
                    foreach ($ready as $row) {
                        if ($row['mal_id'] !== null) {
                            $existingMal[$row['mal_id']] = true;
                        }
                        $existingTitles[mb_strtolower($row['judul'], 'UTF-8')] = true;
                    }
                    $totalSeen += $mediaCount;

                    if ($mediaCount < 25 || $page >= 10) {
                        break;
                    }
                    $page++;
                    sleep(1);
                }

                if ($musimSeen > 0) {
                    $this->line("{$tahun} {$musim}: {$musimSeen} diproses, {$musimInserted} baru. Total baru: {$totalInserted}");
                }
                sleep(1);
            }
        }

        $this->info("Selesai. Total katalog diproses: {$totalSeen}, baru disimpan: {$totalInserted}");

        Cache::forget('anime.genres');

        return self::SUCCESS;
    }
}
