<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('anime', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id')->nullable()->after('id');
            $table->unsignedBigInteger('rak_id')->nullable()->after('user_id');
        });

        if (DB::getDriverName() === 'sqlite') {
            return;
        }

        Schema::table('anime', function (Blueprint $table) {
            $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
            $table->foreign('rak_id')->references('id')->on('rak')->nullOnDelete();
        });
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            Schema::table('anime', function (Blueprint $table) {
                $table->dropForeign(['user_id']);
                $table->dropForeign(['rak_id']);
            });
        }

        Schema::table('anime', function (Blueprint $table) {
            $table->dropColumn(['user_id', 'rak_id']);
        });
    }
};
