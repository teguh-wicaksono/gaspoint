<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Barang extends Model
{
    use HasFactory;

    protected $table = 'barang';
    protected $primaryKey = 'id_barang';
    protected $fillable = ['nama_barang', 'jenis', 'harga', 'stok', 'gambar', 'firestore_produk_id'];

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