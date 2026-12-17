<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('anime', function (Blueprint $table) {
            $table->string('tipe', 20)->nullable()->after('tahun');
            $table->string('status_tayang', 20)->nullable()->after('tipe');
            $table->string('musim', 10)->nullable()->after('status_tayang');
            $table->string('studio', 120)->nullable()->after('musim');
        });
    }

    public function down(): void
    {
        Schema::table('anime', function (Blueprint $table) {
            $table->dropColumn(['tipe', 'status_tayang', 'musim', 'studio']);
        });
    }
};
