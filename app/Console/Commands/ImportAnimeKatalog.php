<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ImportAnimeKatalog extends Command
{
    protected $signature = 'anime:import-katalog
        {--file=database/data/anime_katalog.sql : Path dump SQL katalog}
        {--force : Impor ulang walau katalog sudah ada}';

    protected $description = 'Impor katalog anime dari dump SQL ke database aktif bila belum ada';

    public function handle(): int
    {
        // Baris dump tidak punya mal_id; kalau sudah ada, anggap katalog sudah diimpor.
        if (! $this->option('force') && DB::table('anime')->whereNull('mal_id')->exists()) {
            $this->info('Katalog sudah ada, impor dilewati.');

            return self::SUCCESS;
        }

        $file = $this->option('file');
        if (! is_file($file)) {
            $file = base_path($file);
        }
        if (! is_file($file)) {
            $this->error("File dump tidak ditemukan: {$file}");

            return self::FAILURE;
        }

        $pdo = DB::connection()->getPdo();
        $pdo->beginTransaction();
        $total = 0;

        foreach (new \SplFileObject($file) as $line) {
            if (str_starts_with($line, 'INSERT')) {
                $pdo->exec($line);
                $total++;
            }
        }

        $pdo->commit();

        $this->info("Selesai: {$total} baris katalog diproses.");

        return self::SUCCESS;
    }
}
