<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Token FCM tiap perangkat, dikirim aplikasi mobile lewat header X-FCM-Token:
     * users.fcm_token = perangkat kurir, pesanan.fcm_token_pembeli = perangkat pembeli saat memesan.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->text('fcm_token')->nullable();
        });

        Schema::table('pesanan', function (Blueprint $table) {
            $table->text('fcm_token_pembeli')->nullable()->after('email_pembeli');
        });
    }

    public function down(): void
    {
        Schema::table('pesanan', fn (Blueprint $table) => $table->dropColumn('fcm_token_pembeli'));
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('fcm_token'));
    }
};
