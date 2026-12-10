<?php

namespace Tests\Feature;

use App\Models\Pesanan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LaporanTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role): User
    {
        return User::create(['name' => ucfirst($role), 'email' => $role.'@rumahgas.test', 'password' => 'password123', 'role' => $role]);
    }

    private function pesanan(array $over = []): Pesanan
    {
        return Pesanan::create($over + [
            'nama_pembeli' => 'Budi', 'no_hp' => '0812', 'alamat' => '-', 'metode' => 'langsung', 'pembayaran' => 'cash',
            'tanggal' => '2026-12-05', 'total_harga' => 46000, 'status' => 'selesai', 'menunggu_persetujuan' => false,
            'ringkasan_item' => 'Gas LPG 3kg x2',
        ]);
    }

    private function seedData(): void
    {
        $this->pesanan();
        $this->pesanan(['nama_pembeli' => 'Sari', 'pembayaran' => 'qris', 'tanggal' => '2026-12-06', 'total_harga' => 25000, 'ringkasan_item' => 'Galon x1']);
        $this->pesanan(['nama_pembeli' => 'LuarPeriode', 'tanggal' => '2026-11-01']);
        $this->pesanan(['nama_pembeli' => 'MasihPending', 'status' => 'pending', 'total_harga' => 99000]);
    }

    private function q(array $over = []): array
    {
        return $over + ['dari' => '2026-12-01', 'sampai' => '2026-12-31'];
    }

    public function test_only_pengelola_can_open_report(): void
    {
        $this->get(route('laporan.index'))->assertRedirect(route('login'));

        foreach ([User::ROLE_KASIR, User::ROLE_KURIR] as $role) {
            $this->actingAs($this->user($role));
            $this->get(route('laporan.index'))->assertForbidden();
            $this->get(route('laporan.excel'))->assertForbidden();
            $this->get(route('laporan.cetak'))->assertForbidden();
            auth()->logout();
        }
    }

    public function test_report_filters_by_period_and_status_and_sums_total(): void
    {
        $this->seedData();
        $this->actingAs($this->user(User::ROLE_PENGELOLA));

        $this->get(route('laporan.index', $this->q()))->assertOk()
            ->assertSee('Budi')->assertSee('Sari')
            ->assertDontSee('LuarPeriode')->assertDontSee('MasihPending')
            ->assertSee('Rp 71.000');

        $this->get(route('laporan.index', $this->q(['status' => 'semua'])))->assertSee('MasihPending')->assertSee('Rp 170.000');
        $this->get(route('laporan.index', $this->q(['status' => 'pending'])))->assertSee('MasihPending')->assertDontSee('Sari');
    }

    public function test_invalid_period_is_rejected(): void
    {
        $this->actingAs($this->user(User::ROLE_PENGELOLA));

        $this->get(route('laporan.index', ['dari' => '2026-12-10', 'sampai' => '2026-12-01']))->assertSessionHasErrors('sampai');
        $this->get(route('laporan.excel', ['status' => 'aneh']))->assertSessionHasErrors('status');
    }

    public function test_excel_export_is_a_real_xlsx_with_the_filtered_rows(): void
    {
        $this->seedData();
        $this->actingAs($this->user(User::ROLE_PENGELOLA));

        $res = $this->get(route('laporan.excel', $this->q()))->assertOk();

        $res->assertHeader('Content-Disposition', 'attachment; filename="laporan-penjualan-20261201-20261231.xlsx"');
        $this->assertStringContainsString('spreadsheetml.sheet', $res->headers->get('Content-Type'));

        $isi = $res->getContent();
        $this->assertStringStartsWith('PK', $isi);
        foreach (['xl/worksheets/sheet1.xml', 'Laporan Penjualan', 'Budi', 'Sari', 'Gas LPG 3kg x2', '<v>46000</v>', '<v>71000</v>'] as $ada) {
            $this->assertStringContainsString($ada, $isi);
        }
        $this->assertStringNotContainsString('LuarPeriode', $isi);
        $this->assertStringNotContainsString('MasihPending', $isi);
    }

    public function test_print_page_lists_rows_and_total(): void
    {
        $this->seedData();
        $this->actingAs($this->user(User::ROLE_PENGELOLA));

        $this->get(route('laporan.cetak', $this->q()))->assertOk()
            ->assertSee('window.print()', false)
            ->assertSee('Budi')->assertSee('Sari')->assertDontSee('LuarPeriode')
            ->assertSee('Rp 71.000');
    }
}
