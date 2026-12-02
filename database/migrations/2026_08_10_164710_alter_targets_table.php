<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('targets', function (Blueprint $table) {
            $table->string('chanel')->nullable();
            $table->string('sub_chanel')->nullable();
            $table->string('nama_mitra_loket')->nullable();
            $table->decimal('realisasi_2025', 15, 2)->nullable();
            $table->decimal('kenaikan_target', 15, 2)->nullable();
            $table->decimal('target_2026', 15, 2)->nullable();
            $table->decimal('daily', 15, 2)->default(0);
            $table->decimal('weekly', 15, 2)->default(0);
            $table->decimal('monthly', 15, 2)->default(0);
            $table->decimal('yearly', 15, 2)->default(0);
            $table->text('keterangan')->nullable();
            $table->string('kantor')->nullable();
            $table->unique(['sub_chanel', 'nama_mitra_loket']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('targets', function (Blueprint $table) {
            $table->dropColumn(['chanel', 'sub_chanel', 'nama_mitra_loket', 'realisasi_2025', 'kenaikan_target', 'target_2026', 'daily', 'weekly', 'monthly', 'yearly', 'keterangan', 'kantor']);
        });
    }
};
