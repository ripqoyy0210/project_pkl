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
        Schema::create('rekaps', function (Blueprint $table) {
            $table->id();
            $table->string('chanel')->nullable()->index();
            $table->string('sub_chanel')->nullable()->index();
            $table->string('nama_mitra_loket')->nullable()->index();
            $table->decimal('weekly', 18, 2)->nullable();
            $table->decimal('year_to_date', 18, 2)->nullable();
            $table->decimal('target', 18, 2)->nullable();
            $table->decimal('growth', 8, 2)->nullable();
            $table->decimal('achievement', 8, 2)->nullable();
            $table->decimal('target_2026', 18, 2)->nullable();
            $table->string('rekap_file')->nullable();
            $table->string('kantor')->nullable()->index();
            $table->timestamps();
            $table->index(['sub_chanel', 'nama_mitra_loket']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('rekaps');
    }
};
