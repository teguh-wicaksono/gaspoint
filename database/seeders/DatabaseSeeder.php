<?php

namespace Database\Seeders;

use App\Models\Barang;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::create([
            'name' => 'Admin Rumah Gas',
            'email' => 'admin@rumahgas.test',
            'password' => 'password123',
            'role' => User::ROLE_PENGELOLA,
        ]);

        Barang::create(['nama_barang' => 'Gas LPG 3 kg', 'jenis' => 'gas', 'harga' => 22000, 'stok' => 50, 'gambar' => 'images/barang/gas-3kg.jpg']);
        Barang::create(['nama_barang' => 'Gas LPG 12 kg', 'jenis' => 'gas', 'harga' => 190000, 'stok' => 20, 'gambar' => 'images/barang/gas-12kg.jpg']);
        Barang::create(['nama_barang' => 'Galon Aqua 19 liter', 'jenis' => 'galon', 'harga' => 21000, 'stok' => 30, 'gambar' => 'images/barang/aqua-19l.jpg']);
        Barang::create(['nama_barang' => 'Galon Cleo 19 liter', 'jenis' => 'galon', 'harga' => 20000, 'stok' => 30, 'gambar' => 'images/barang/cleo-19l.jpg']);
        Barang::create(['nama_barang' => 'Galon Club 19 liter', 'jenis' => 'galon', 'harga' => 19000, 'stok' => 30, 'gambar' => 'images/barang/club-19l.jpg']);
        Barang::create(['nama_barang' => 'Galon Le Minerale 15 liter', 'jenis' => 'galon', 'harga' => 22000, 'stok' => 30, 'gambar' => 'images/barang/le-minerale-15l.jpg']);
    }
}