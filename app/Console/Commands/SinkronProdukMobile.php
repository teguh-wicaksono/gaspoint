<?php

namespace App\Console\Commands;

use App\Models\Barang;
use App\Support\Firestore;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class SinkronProdukMobile extends Command
{
    protected $signature = 'produk:sinkron-mobile {--hapus-lama : Hapus barang web yang tidak ada di Firestore dan belum pernah dipakai di pesanan}';

    protected $description = 'Samakan barang web dengan produk mobile (Firestore): nama, harga, jenis, dan stok mengikuti Firestore';

    public function handle(): int
    {
        if (! Firestore::aktif()) {
            $this->error('FIREBASE_CREDENTIALS belum diisi atau file tidak ditemukan.');

            return self::FAILURE;
        }

        $baru = $diperbarui = 0;

        foreach (Firestore::semuaProduk() as $p) {
            if ($p['id'] < 1 || $p['nama'] === '') {
                continue;
            }

            // Tertaut lewat ID; barang web lama yang belum tertaut dicocokkan lewat nama, lalu ditautkan.
            $barang = Barang::where('firestore_produk_id', $p['id'])->first()
                ?? Barang::whereNull('firestore_produk_id')->where('nama_barang', $p['nama'])->first();

            $data = [
                'nama_barang'         => Str::limit($p['nama'], 50, ''),
                'jenis'               => stripos($p['kategori'], 'galon') !== false ? 'galon' : 'gas',
                'harga'               => (int) round($p['harga']),
                'stok'                => max(0, $p['stok']),
                'firestore_produk_id' => $p['id'],
            ];

            $bentrok = Barang::where('nama_barang', $data['nama_barang'])
                ->where('id_barang', '!=', $barang->id_barang ?? 0)->exists();

            if ($barang) {
                if ($bentrok) {
                    unset($data['nama_barang']); // nama dipakai barang lain; yang lain tetap disamakan
                }
                $barang->update($data);
                $diperbarui++;
            } elseif ($bentrok) {
                $this->warn("Dilewati: nama \"{$p['nama']}\" sudah dipakai barang web lain yang tertaut ke produk mobile berbeda.");
            } else {
                Barang::create($data);
                $baru++;
            }
        }

        if ($this->option('hapus-lama')) {
            $this->hapusBarangLama();
        }

        Cache::forget('barang_stats');

        $this->info("Selesai: $diperbarui diperbarui, $baru ditambahkan.");
        $belum = Barang::whereNull('firestore_produk_id')->count();
        if ($belum > 0) {
            $this->line("$belum barang web belum tertaut ke produk mobile (tidak ada produk bernama sama).");
        }

        return self::SUCCESS;
    }

    /**
     * Setelah sinkron, barang yang masih belum tertaut berarti tidak ada di Firestore. Yang pernah dipakai di pesanan
     * dibiarkan (database menolak menghapusnya dan laporan penjualan butuh riwayatnya). Riwayat stok masuk/keluar
     * barang yang dihapus ikut terhapus (cascade).
     */
    private function hapusBarangLama(): void
    {
        $lama = Barang::whereNull('firestore_produk_id')
            ->whereNotExists(fn ($q) => $q->selectRaw('1')->from('pesanan_detail')->whereColumn('pesanan_detail.id_barang', 'barang.id_barang'))
            ->get();

        if ($lama->isEmpty()) {
            $this->line('Tidak ada barang lama yang bisa dihapus.');

            return;
        }

        $this->line('Barang lama yang akan dihapus: '.$lama->pluck('nama_barang')->implode(', '));

        if ($this->input->isInteractive() && ! $this->confirm("Hapus {$lama->count()} barang ini beserta riwayat stok masuk/keluarnya?")) {
            return;
        }

        $lama->each->delete();
        $this->info("{$lama->count()} barang lama dihapus.");
    }
}
