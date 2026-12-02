<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->string('external_id')->nullable()->unique();
            $table->date('transaction_date')->nullable()->index();
            $table->string('channel')->nullable()->index();
            $table->string('sub_channel')->nullable()->index();
            $table->string('payment_method')->nullable()->index();
            $table->string('customer_name')->nullable()->index();
            $table->string('product_name')->nullable()->index();
            $table->unsignedInteger('quantity')->default(0);
            $table->decimal('gross_amount', 18, 2)->default(0);
            $table->decimal('discount_amount', 18, 2)->default(0);
            $table->decimal('net_amount', 18, 2)->default(0)->index();
            $table->json('source_row')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void { Schema::dropIfExists('transactions'); }
};
