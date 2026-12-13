<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Support\Firestore;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Barang extends Model
{
    use HasFactory;

    protected $table = 'barang';
    protected $primaryKey = 'id_barang';
    protected $fillable = ['nama_barang', 'jenis', 'harga', 'stok', 'gambar', 'firestore_produk_id'];

    /**
     * Ubah stok lewat dua method ini (bukan increment/decrement langsung), supaya perubahan dari web
     * ikut menambah/mengurangi stok produk mobile yang tertaut. Pesanan dari mobile tidak lewat sini:
     * stok Firestore-nya sudah dikurangi oleh aplikasi mobile.
     */
    public function tambahStok(int $jumlah): void
    {
        $this->increment('stok', $jumlah);
        $this->dorongStok($jumlah);
    }

    public function kurangiStok(int $jumlah): void
    {
        $this->decrement('stok', $jumlah);
        $this->dorongStok(-$jumlah);
    }

    private function dorongStok(int $selisih): void
    {
        $id = $this->firestore_produk_id;

        if ($id && $selisih !== 0) {
            DB::afterCommit(fn () => Firestore::tambahStok((int) $id, $selisih));
        }
    }

    /** Kirim nama/harga/jenis ke produk mobile. $buat: barang baru dibuatkan produk mobile dan ditautkan. */
    public function sinkronProduk(bool $buat = false): void
    {
        if (! $buat && ! $this->firestore_produk_id) {
            return;
        }

        DB::afterCommit(function () {
            $id = Firestore::simpanProduk($this);

            if ($id && $id != $this->firestore_produk_id) {
                $this->update(['firestore_produk_id' => $id]);
            }
        });
    }

    public function getGambarUrlAttribute(): ?string
    {
        if (!$this->gambar) {
            return null;
        }
        if (str_starts_with($this->gambar, 'barang/') && file_exists(public_path('images/' . $this->gambar))) {
            return asset('images/' . $this->gambar);
        }
        if (file_exists(public_path($this->gambar))) {
            return asset($this->gambar);
        }

        return asset('storage/' . $this->gambar);
    }
}