<?php

namespace Tests\Feature;

use App\Models\Barang;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ProdukMobileSyncTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $file = tempnam(sys_get_temp_dir(), 'fb');
        file_put_contents($file, json_encode(['project_id' => 'demo']));
        config(['services.firebase.credentials' => $file]);
        Cache::put('firestore_token', 'token-uji', 60); // lewati penukaran JWT
    }

    private function produkMobile(): array
    {
        $dok = fn (int $id, string $nama, array $harga, string $stok, string $kategori) => [
            'name'   => "projects/demo/databases/(default)/documents/produk/$id",
            'fields' => [
                'nama'     => ['stringValue' => $nama],
                'harga'    => $harga,
                'stok'     => ['integerValue' => $stok],
                'kategori' => ['stringValue' => $kategori],
            ],
        ];

        return ['documents' => [
            $dok(7, 'Gas 3kg', ['doubleValue' => 23000.0], '50', 'Gas'),
            $dok(9, 'Galon Aqua', ['integerValue' => '22000'], '30', 'Galon'),
        ]];
    }

    public function test_web_stock_changes_are_pushed_to_firestore_as_increments(): void
    {
        Http::fake(['firestore.googleapis.com/*' => Http::response([])]);

        $tertaut = Barang::create(['nama_barang' => 'Gas 3kg', 'jenis' => 'gas', 'harga' => 20000, 'stok' => 10, 'firestore_produk_id' => 7]);
        $lepas = Barang::create(['nama_barang' => 'Gas 12kg', 'jenis' => 'gas', 'harga' => 200000, 'stok' => 5]);

        $tertaut->kurangiStok(3);
        $lepas->tambahStok(1);

        $this->assertSame(7, $tertaut->fresh()->stok);
        $this->assertSame(6, $lepas->fresh()->stok);
        Http::assertSentCount(1); // barang yang belum tertaut tidak dikirim
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), 'documents:commit')
            && str_ends_with($r['writes'][0]['transform']['document'], 'produk/7')
            && $r['writes'][0]['transform']['fieldTransforms'][0]['increment']['integerValue'] === '-3');
    }

    public function test_sync_command_follows_firestore_and_links_by_name(): void
    {
        Http::fake(['firestore.googleapis.com/*' => Http::response($this->produkMobile())]);
        Barang::create(['nama_barang' => 'Gas 3kg', 'jenis' => 'gas', 'harga' => 1, 'stok' => 1]);

        $this->artisan('produk:sinkron-mobile')->assertSuccessful();

        $gas = Barang::where('nama_barang', 'Gas 3kg')->first();
        $this->assertSame([7, 23000, 50], [$gas->firestore_produk_id, $gas->harga, $gas->stok]);

        $galon = Barang::where('firestore_produk_id', 9)->first();
        $this->assertSame(['Galon Aqua', 'galon', 22000, 30], [$galon->nama_barang, $galon->jenis, $galon->harga, $galon->stok]);
    }

    public function test_hapus_lama_removes_unlinked_barang_but_keeps_ones_used_in_orders(): void
    {
        Http::fake(['firestore.googleapis.com/*' => Http::response($this->produkMobile())]);
        $lama = Barang::create(['nama_barang' => 'Barang Lama', 'jenis' => 'gas', 'harga' => 1, 'stok' => 1]);
        $riwayat = Barang::create(['nama_barang' => 'Barang Riwayat', 'jenis' => 'gas', 'harga' => 1, 'stok' => 1]);
        $pesanan = DB::table('pesanan')->insertGetId([
            'nama_pembeli' => 'A', 'no_hp' => '1', 'alamat' => '-', 'tanggal' => today(), 'total_harga' => 1, 'status' => 'selesai',
        ]);
        DB::table('pesanan_detail')->insert([
            'id_pesanan' => $pesanan, 'id_barang' => $riwayat->id_barang, 'jumlah' => 1, 'harga' => 1, 'subtotal' => 1,
        ]);

        $this->artisan('produk:sinkron-mobile', ['--hapus-lama' => true, '--no-interaction' => true])->assertSuccessful();

        $this->assertNull(Barang::find($lama->id_barang));
        $this->assertNotNull(Barang::find($riwayat->id_barang));
        $this->assertSame(2, Barang::whereNotNull('firestore_produk_id')->count()); // produk dari Firestore tetap ada
    }

    public function test_sync_command_fails_clearly_without_credentials(): void
    {
        config(['services.firebase.credentials' => null]);

        $this->artisan('produk:sinkron-mobile')->assertFailed();
    }
}
