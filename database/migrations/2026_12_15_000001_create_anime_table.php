<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('anime', function (Blueprint $table) {
            $table->id();
            $table->string('judul', 200);
            $table->string('judul_alternatif', 200)->nullable();
            $table->unsignedSmallInteger('tahun')->nullable();
            $table->string('status', 50)->default('Belum ditonton');
            $table->decimal('skor', 4, 2)->nullable();
            $table->unsignedSmallInteger('episode')->nullable();
            $table->text('sinopsis')->nullable();
            $table->string('poster_url', 500)->nullable();
            $table->string('trailer_youtube_id', 32)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('anime');
    }
};
