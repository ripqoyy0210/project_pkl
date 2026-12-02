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
        Schema::create('mitra_lokets', function (Blueprint $table) {
            $table->id();
            $table->string('nama_mitra_loket')->unique()->index();
            $table->string('status_loket')->nullable()->index();
            $table->text('keterangan_mitra_loket')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('mitra_lokets');
    }
};
