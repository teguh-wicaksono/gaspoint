<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Kapan kurir (aplikasi mobile) menerima tugas dari pengelola; null = belum diterima. Status pesanan tampil "Bertugas". */
    public function up(): void
    {
        Schema::table('pesanan', function (Blueprint $table) {
            $table->timestamp('diterima_kurir_at')->nullable()->after('kurir_id');
        });
    }

    public function down(): void
    {
        Schema::table('pesanan', function (Blueprint $table) {
            $table->dropColumn('diterima_kurir_at');
        });
    }
};
