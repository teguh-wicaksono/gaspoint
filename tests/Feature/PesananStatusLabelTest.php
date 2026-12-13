<?php

namespace Tests\Feature;

use App\Models\Pesanan;
use Tests\TestCase;

class PesananStatusLabelTest extends TestCase
{
    public function test_pending_order_is_labelled_bertugas_only_after_kurir_accepts(): void
    {
        $this->assertSame('Bertugas', (new Pesanan(['status' => 'pending', 'kurir_id' => 3, 'diterima_kurir_at' => now()]))->status_label);
        $this->assertSame('Pending', (new Pesanan(['status' => 'pending', 'kurir_id' => 3]))->status_label); // ditugaskan, belum diterima
        $this->assertSame('Pending', (new Pesanan(['status' => 'pending']))->status_label);
        $this->assertSame('Diproses', (new Pesanan(['status' => 'diproses', 'kurir_id' => 3]))->status_label);
        $this->assertSame('Selesai', (new Pesanan(['status' => 'selesai', 'kurir_id' => 3]))->status_label);
    }
}
