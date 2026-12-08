<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LokasiKurir extends Model
{
    const CREATED_AT = null;

    /** Kurir dianggap online bila posisinya diperbarui dalam batas ini (sama dengan titik abu-abu di peta). */
    public const BATAS_ONLINE_MENIT = 5;

    protected $table = 'lokasi_kurir';
    protected $primaryKey = 'user_id';
    public $incrementing = false;
    protected $fillable = ['user_id', 'latitude', 'longitude'];

    public function scopeOnline($query)
    {
        return $query->where('updated_at', '>=', now()->subMinutes(self::BATAS_ONLINE_MENIT));
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
