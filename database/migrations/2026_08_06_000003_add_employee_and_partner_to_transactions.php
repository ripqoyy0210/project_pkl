<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('transactions', function (Blueprint $table) {
            $table->string('employee_name')->nullable()->index()->after('customer_name');
            $table->string('partner_name')->nullable()->index()->after('employee_name');
        });
    }
    public function down(): void {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropColumn(['employee_name', 'partner_name']);
        });
    }
};