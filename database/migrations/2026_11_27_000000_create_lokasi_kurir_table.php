<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Satu baris per kurir: hanya posisi terakhir, tanpa riwayat perjalanan. */
    public function up(): void
    {
        Schema::create('lokasi_kurir', function (Blueprint $table) {
            $table->foreignId('user_id')->primary()->constrained('users')->cascadeOnDelete();
            $table->double('latitude');
            $table->double('longitude');
            $table->timestamp('updated_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lokasi_kurir');
    }
};
