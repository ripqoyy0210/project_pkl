<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dashboard_daily_summaries', function (Blueprint $table) {
            $table->id();
            $table->date('transaction_date')->nullable();
            $table->string('channel')->nullable();
            $table->unsignedBigInteger('transactions');
            $table->decimal('revenue', 20, 2);
            $table->index(['channel', 'transaction_date']);
            $table->index('transaction_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dashboard_daily_summaries');
    }
};
