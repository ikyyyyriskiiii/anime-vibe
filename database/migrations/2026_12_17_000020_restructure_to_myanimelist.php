<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Daftar pribadi ala MyAnimeList: satu baris per (user, anime).
        Schema::create('user_anime', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('anime_id')->constrained('anime')->cascadeOnDelete();
            $table->string('status', 50)->default('Belum ditonton');
            $table->unsignedSmallInteger('episode_ditonton')->nullable();
            $table->decimal('skor', 4, 2)->nullable();
            $table->boolean('favorit')->default(false);
            $table->text('catatan')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'anime_id']);
        });

        // Pindahkan data pribadi lama (anime milik user) ke user_anime.
        $barisUser = DB::table('anime')->whereNotNull('user_id')->orderBy('id')->get();
        foreach ($barisUser as $row) {
            DB::table('user_anime')->updateOrInsert(
                ['user_id' => $row->user_id, 'anime_id' => $row->id],
                [
                    'status' => $row->status ?: 'Belum ditonton',
                    'episode_ditonton' => $row->episode_ditonton,
                    'skor' => $row->skor,
                    'favorit' => (bool) $row->favorit,
                    'catatan' => $row->catatan,
                    'created_at' => $row->created_at,
                    'updated_at' => $row->updated_at,
                ]
            );
        }

        // Gabungkan baris kembar (judul sama) menjadi satu entri katalog master.
        $this->gabungKembar();

        Schema::table('anime', function (Blueprint $table) {
            if (DB::getDriverName() !== 'sqlite') {
                $table->dropForeign(['user_id']);
                $table->dropForeign(['rak_id']);
            }
            $table->dropColumn(['user_id', 'rak_id', 'status', 'favorit', 'episode_ditonton', 'catatan']);
        });

        Schema::dropIfExists('rak');
    }

    private function gabungKembar(): void
    {
        $judulKembar = DB::table('anime')
            ->select('judul')
            ->groupBy('judul')
            ->havingRaw('COUNT(*) > 1')
            ->pluck('judul');

        foreach ($judulKembar as $judul) {
            $rows = DB::table('anime')->where('judul', $judul)->orderByDesc('mal_id')->orderBy('id')->get();
            $keeper = $rows->first();

            foreach ($rows->skip(1) as $dup) {
                $pemilik = DB::table('user_anime')->where('anime_id', $dup->id)->get();
                foreach ($pemilik as $entri) {
                    $sudah = DB::table('user_anime')
                        ->where('user_id', $entri->user_id)
                        ->where('anime_id', $keeper->id)
                        ->exists();
                    if ($sudah) {
                        DB::table('user_anime')->where('id', $entri->id)->delete();
                    } else {
                        DB::table('user_anime')->where('id', $entri->id)->update(['anime_id' => $keeper->id]);
                    }
                }
                DB::table('ulasan')->where('anime_id', $dup->id)->update(['anime_id' => $keeper->id]);
                DB::table('anime')->where('id', $dup->id)->delete();
            }
        }
    }

    public function down(): void
    {
        Schema::create('rak', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('nama_rak', 120);
            $table->text('deskripsi')->nullable();
            $table->timestamps();
        });

        Schema::table('anime', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id')->nullable();
            $table->unsignedBigInteger('rak_id')->nullable();
            $table->string('status', 50)->default('Belum ditonton');
            $table->boolean('favorit')->default(false);
            $table->unsignedSmallInteger('episode_ditonton')->nullable();
            $table->text('catatan')->nullable();
        });

        Schema::dropIfExists('user_anime');
    }
};
