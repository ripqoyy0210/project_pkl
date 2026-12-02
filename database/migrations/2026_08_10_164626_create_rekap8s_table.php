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
        Schema::create('rekap8s', function (Blueprint $table) {
            $table->id();
            $table->integer('no')->nullable();
            $table->string('sub_chanel')->nullable()->index();
            $table->string('nama_mitra_loket')->nullable()->index();
            $table->decimal('realisasi_2025', 18, 2)->default(0);
            $table->decimal('realisasi_2026', 18, 2)->default(0);
            $table->decimal('gap', 18, 2)->nullable();
            $table->decimal('target', 18, 2)->nullable();
            $table->decimal('growth', 8, 2)->nullable();
            $table->decimal('achievement', 8, 2)->nullable();
            $table->text('keterangan')->nullable();
            $table->string('kantor')->nullable()->index();
            $table->enum('status', ['AKTIF', 'NON AKTIF', 'TIDAK AKTIF'])->default('AKTIF');
            $table->timestamps();
            $table->unique(['sub_chanel', 'nama_mitra_loket']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('rekap8s');
    }
};
