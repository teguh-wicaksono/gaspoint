<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * barang.firestore_produk_id: ID produk yang sama di aplikasi mobile (Firestore, koleksi produk). Dengan tautan ini,
     * pesanan mobile mengurangi stok barang web yang tepat, tanpa mencocokkan nama atau harga.
     * pesanan.item_mobile: isi pesanan mobile + berapa stok web yang dikurangi, agar pembatalan mengembalikan jumlah yang sama.
     * pesanan.email_pembeli: email akun Firebase pembeli, untuk mengizinkan pembeli membatalkan pesanannya sendiri.
     */
    public function up(): void
    {
        Schema::table('barang', function (Blueprint $table) {
            $table->unsignedInteger('firestore_produk_id')->nullable()->unique()->after('stok');
        });

        Schema::table('pesanan', function (Blueprint $table) {
            $table->string('email_pembeli')->nullable()->after('firestore_id');
            $table->json('item_mobile')->nullable()->after('ringkasan_item');
        });
    }

    public function down(): void
    {
        Schema::table('pesanan', function (Blueprint $table) {
            $table->dropColumn(['email_pembeli', 'item_mobile']);
        });

        Schema::table('barang', function (Blueprint $table) {
            $table->dropUnique(['firestore_produk_id']);
            $table->dropColumn('firestore_produk_id');
        });
    }
};
