<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class GabungDuplikatAnime extends Command
{
    protected $signature = 'anime:gabung-duplikat
        {--dry-run : Tampilkan rencana penggabungan tanpa mengubah database}';

    protected $description = 'Gabungkan baris anime kembar (judul/alternatif sama, satu punya mal_id) ke baris ber-mal_id';

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $rows = DB::table('anime')->orderBy('id')->get()->keyBy('id');

        $grup = $this->cariGrupKembar($rows);
        $digabung = 0;

        foreach ($grup as $ids) {
            $list = collect($ids)->map(fn ($id) => $rows[$id])->values();
            $berMal = $list->filter(fn ($r) => $r->mal_id !== null);

            if ($berMal->pluck('mal_id')->unique()->count() !== 1) {
                $this->line('Lewati (mal_id bentrok/tidak ada): #' . $list->pluck('id')->implode(', #'));
                continue;
            }

            $tahunUnik = $list->pluck('tahun')->filter(fn ($v) => $v !== null)->unique();
            if ($tahunUnik->count() !== 1) {
                $this->line('Lewati (tahun beda/kosong): #' . $list->pluck('id')->implode(', #'));
                continue;
            }

            $episodeUnik = $list->pluck('episode')->filter(fn ($v) => $v !== null)->unique();
            if ($episodeUnik->count() > 1) {
                $this->line('Lewati (episode beda): #' . $list->pluck('id')->implode(', #'));
                continue;
            }

            $keeper = $berMal->sortBy('id')->first();
            $duplikat = $list->reject(fn ($r) => $r->id === $keeper->id);

            $this->line("Gabung #{$duplikat->pluck('id')->implode(', #')} -> #{$keeper->id} ({$keeper->judul})");
            $digabung++;

            if ($dryRun) {
                continue;
            }

            DB::transaction(function () use ($keeper, $duplikat) {
                $dataKeeper = (array) $keeper;
                foreach ($duplikat as $dup) {
                    foreach ((array) $dup as $kolom => $nilai) {
                        if (in_array($kolom, ['id', 'mal_id', 'judul', 'created_at', 'updated_at'], true)) {
                            continue;
                        }
                        if (($dataKeeper[$kolom] ?? null) === null && $nilai !== null) {
                            $dataKeeper[$kolom] = $nilai;
                        }
                    }

                    $this->pindahkanUserAnime($dup->id, $keeper->id);
                    DB::table('ulasan')->where('anime_id', $dup->id)->update(['anime_id' => $keeper->id]);
                    DB::table('anime')->where('id', $dup->id)->delete();
                }
                DB::table('anime')->where('id', $keeper->id)->update(
                    collect($dataKeeper)->except(['id'])->all()
                );
            });

        }

        $this->info(($dryRun ? 'Rencana: ' : 'Selesai: ') . $digabung . ' grup digabung.');

        return self::SUCCESS;
    }

    /**
     * @return array<int, array<int, int>>
     */
    private function cariGrupKembar($rows): array
    {
        $parent = [];
        $find = function ($x) use (&$parent, &$find) {
            if (! isset($parent[$x])) {
                $parent[$x] = $x;
            }

            return $parent[$x] === $x ? $x : $parent[$x] = $find($parent[$x]);
        };

        $induk = [];
        foreach ($rows as $r) {
            foreach (array_unique([$this->normal($r->judul), $this->normal($r->judul_alternatif)]) as $k) {
                if ($k === '') {
                    continue;
                }
                if (isset($induk[$k])) {
                    $a = $find($induk[$k]);
                    $b = $find($r->id);
                    if ($a !== $b) {
                        $parent[$a] = $b;
                    }
                } else {
                    $induk[$k] = $r->id;
                }
            }
        }

        $komponen = [];
        foreach (array_keys($parent) as $id) {
            $komponen[$find($id)][] = $id;
        }

        return array_values(array_filter($komponen, fn ($ids) => count($ids) > 1));
    }

    private function normal(?string $teks): string
    {
        return trim(preg_replace('/[^a-z0-9]+/', ' ', mb_strtolower((string) $teks)));
    }

    private function pindahkanUserAnime(int $dari, int $ke): void
    {
        foreach (DB::table('user_anime')->where('anime_id', $dari)->get() as $entri) {
            $lama = DB::table('user_anime')
                ->where('user_id', $entri->user_id)
                ->where('anime_id', $ke)
                ->first();

            if (! $lama) {
                DB::table('user_anime')->where('id', $entri->id)->update(['anime_id' => $ke]);
                continue;
            }

            if (strtotime((string) $entri->updated_at) > strtotime((string) $lama->updated_at)) {
                DB::table('user_anime')->where('id', $lama->id)->update([
                    'status' => $entri->status,
                    'episode_ditonton' => $entri->episode_ditonton,
                    'skor' => $entri->skor,
                    'favorit' => $entri->favorit,
                    'catatan' => $entri->catatan,
                    'updated_at' => $entri->updated_at,
                ]);
            }
            DB::table('user_anime')->where('id', $entri->id)->delete();
        }
    }
}
