<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('targets', function (Blueprint $table) {
            $table->id();
            $table->date('period')->index();
            $table->string('channel')->nullable()->index();
            $table->decimal('amount', 18, 2);
            $table->timestamps();
            $table->unique(['period', 'channel']);
        });
    }

    public function down(): void { Schema::dropIfExists('targets'); }
};
