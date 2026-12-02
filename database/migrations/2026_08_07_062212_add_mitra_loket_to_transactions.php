<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->string('nama_mitra_loket')->nullable()->index()->after('partner_name');
            $table->string('status_loket')->nullable()->index()->after('nama_mitra_loket');
            $table->text('keterangan_mitra_loket')->nullable()->after('status_loket');
        });
    }

    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropColumn(['nama_mitra_loket', 'status_loket', 'keterangan_mitra_loket']);
        });
    }
};
