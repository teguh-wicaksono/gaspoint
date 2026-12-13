<?php

namespace Tests\Feature;

use App\Models\Pesanan;
use Tests\TestCase;

class PesananStatusLabelTest extends TestCase
{
    public function test_assigned_pending_order_is_labelled_bertugas(): void
    {
        $this->assertSame('Bertugas', (new Pesanan(['status' => 'pending', 'kurir_id' => 3]))->status_label);
        $this->assertSame('Pending', (new Pesanan(['status' => 'pending']))->status_label);
        $this->assertSame('Diproses', (new Pesanan(['status' => 'diproses', 'kurir_id' => 3]))->status_label);
        $this->assertSame('Selesai', (new Pesanan(['status' => 'selesai', 'kurir_id' => 3]))->status_label);
    }
}
