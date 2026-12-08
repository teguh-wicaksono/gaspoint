<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * kurir_id: kurir yang ditugaskan pengelola (null = belum ditugaskan, antrean bersama seperti sebelumnya).
     * firestore_id + ringkasan_item: pesanan dari aplikasi mobile. Katalog mobile (Firestore) berbeda dari tabel
     * barang, jadi isi pesanan disimpan sebagai teks ringkasan, bukan baris pesanan_detail, dan stok web tidak berubah.
     */
    public function up(): void
    {
        Schema::table('pesanan', function (Blueprint $table) {
            $table->foreignId('kurir_id')->nullable()->after('status')->constrained('users')->nullOnDelete();
            $table->unsignedInteger('firestore_id')->nullable()->unique()->after('kurir_id');
            $table->text('ringkasan_item')->nullable()->after('firestore_id');
        });
    }

    public function down(): void
    {
        Schema::table('pesanan', function (Blueprint $table) {
            $table->dropConstrainedForeignId('kurir_id');
            $table->dropUnique(['firestore_id']);
            $table->dropColumn(['firestore_id', 'ringkasan_item']);
        });
    }
};
