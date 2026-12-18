<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('anime', function (Blueprint $table) {
            $table->index('skor');
            $table->index('tahun');
            $table->index('tipe');
            $table->index('status_tayang');
            $table->index('musim');
        });

        if (! Schema::hasIndex('user_anime', ['user_id', 'status'])) {
            Schema::table('user_anime', function (Blueprint $table) {
                $table->index(['user_id', 'status']);
            });
        }

        // MySQL sudah membuat index otomatis untuk foreign key anime_id; SQLite belum.
        if (! Schema::hasIndex('ulasan', ['anime_id'])) {
            Schema::table('ulasan', function (Blueprint $table) {
                $table->index('anime_id');
            });
        }
    }

    public function down(): void
    {
        Schema::table('anime', function (Blueprint $table) {
            $table->dropIndex(['skor']);
            $table->dropIndex(['tahun']);
            $table->dropIndex(['tipe']);
            $table->dropIndex(['status_tayang']);
            $table->dropIndex(['musim']);
        });

        if (Schema::hasIndex('user_anime', 'user_anime_user_id_status_index')) {
            Schema::table('user_anime', function (Blueprint $table) {
                $table->dropIndex(['user_id', 'status']);
            });
        }

        if (Schema::hasIndex('ulasan', 'ulasan_anime_id_index')) {
            Schema::table('ulasan', function (Blueprint $table) {
                $table->dropIndex(['anime_id']);
            });
        }
    }
};
