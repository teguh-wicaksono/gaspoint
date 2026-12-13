<?php

namespace Tests\Feature;

use App\Models\Barang;
use App\Models\LokasiKurir;
use App\Models\Pesanan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PesananMobileTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role, string $nama = null): User
    {
        return User::create(['name' => $nama ?? ucfirst($role), 'email' => ($nama ? strtolower($nama) : $role).'@rumahgas.test', 'password' => 'password123', 'role' => $role]);
    }

    private function fakeFirebase(?string $email): array
    {
        // Http::fake() menumpuk: fake pertama selalu menang, jadi mulai dari klien HTTP yang bersih.
        app()->forgetInstance(\Illuminate\Http\Client\Factory::class);
        Http::clearResolvedInstances();
        Http::fake(['identitytoolkit.googleapis.com/*' => $email
            ? Http::response(['users' => [['email' => $email]]])
            : Http::response(['error' => 'INVALID_ID_TOKEN'], 400)]);

        return ['Authorization' => 'Bearer token'];
    }

    private function body(array $over = []): array
    {
        return $over + [
            'firestore_id' => 7, 'pembeli' => 'budi', 'alamat' => 'Jl. Mawar 1',
            'metode_pembayaran' => 'COD', 'total_harga' => 46000, 'ringkasan_item' => 'Gas LPG 3kg x2',
        ];
    }

    private function pesananMobile(array $over = []): Pesanan
    {
        return Pesanan::create($over + [
            'nama_pembeli' => 'budi', 'no_hp' => '-', 'alamat' => 'Jl. Mawar 1', 'metode' => 'antar', 'pembayaran' => 'cod',
            'tanggal' => today(), 'total_harga' => 46000, 'status' => 'pending', 'menunggu_persetujuan' => true,
            'firestore_id' => 7, 'ringkasan_item' => 'Gas LPG 3kg x2',
        ]);
    }

    private function online(User $kurir): void
    {
        LokasiKurir::create(['user_id' => $kurir->id, 'latitude' => -7.8, 'longitude' => 112.0]);
    }

    public function test_mobile_order_enters_web_waiting_for_approval_and_is_idempotent(): void
    {
        $h = $this->fakeFirebase('budi@gmail.test');

        $this->postJson(route('pesanan.mobile'), $this->body(), $h)->assertCreated();
        $this->postJson(route('pesanan.mobile'), $this->body(), $h)->assertOk();

        $this->assertSame(1, Pesanan::count());
        $p = Pesanan::first();
        $this->assertSame(7, $p->firestore_id);
        $this->assertSame('antar', $p->metode);
        $this->assertSame('cod', $p->pembayaran);
        $this->assertTrue($p->menunggu_persetujuan);
        $this->assertSame(46000, $p->total_harga);
        $this->assertSame(0, $p->detail()->count());
    }

    public function test_mobile_order_rejects_bad_token_and_invalid_data(): void
    {
        $this->postJson(route('pesanan.mobile'), $this->body(), $this->fakeFirebase(null))->assertUnauthorized();
        $this->postJson(route('pesanan.mobile'), $this->body(['metode_pembayaran' => 'X']), $this->fakeFirebase('a@b.test'))->assertUnprocessable();
        $this->assertSame(0, Pesanan::count());
    }

    public function test_pengelola_assigns_online_kurir_and_approves_order(): void
    {
        $kurir = $this->user(User::ROLE_KURIR, 'Andi');
        $this->online($kurir);
        $p = $this->pesananMobile();

        $this->actingAs($this->user(User::ROLE_PENGELOLA))->get(route('pesanan.show', $p))->assertOk()->assertSee('Andi')->assertSee('Gas LPG 3kg x2');
        $this->post(route('pesanan.kurir', $p), ['kurir_id' => $kurir->id])->assertSessionHas('success');

        $p->refresh();
        $this->assertSame($kurir->id, $p->kurir_id);
        $this->assertFalse($p->menunggu_persetujuan);
    }

    public function test_offline_kurir_cannot_be_assigned(): void
    {
        $kurir = $this->user(User::ROLE_KURIR, 'Andi');
        $p = $this->pesananMobile();

        $this->actingAs($this->user(User::ROLE_PENGELOLA))->post(route('pesanan.kurir', $p), ['kurir_id' => $kurir->id])->assertSessionHas('error');
        $this->assertNull($p->fresh()->kurir_id);

        LokasiKurir::create(['user_id' => $kurir->id, 'latitude' => -7.8, 'longitude' => 112.0]);
        LokasiKurir::query()->update(['updated_at' => now()->subMinutes(10)]);
        $this->post(route('pesanan.kurir', $p), ['kurir_id' => $kurir->id])->assertSessionHas('error');
        $this->assertNull($p->fresh()->kurir_id);
    }

    public function test_kurir_cannot_assign(): void
    {
        $kurir = $this->user(User::ROLE_KURIR, 'Andi');
        $this->online($kurir);
        $p = $this->pesananMobile();

        $this->actingAs($kurir)->post(route('pesanan.kurir', $p), ['kurir_id' => $kurir->id])->assertForbidden();
    }

    public function test_mobile_kurir_gets_only_own_open_assignments(): void
    {
        $andi = $this->user(User::ROLE_KURIR, 'Andi');
        $budi = $this->user(User::ROLE_KURIR, 'Budi');
        $this->pesananMobile(['firestore_id' => 1, 'kurir_id' => $andi->id]);
        $this->pesananMobile(['firestore_id' => 2, 'kurir_id' => $andi->id, 'status' => 'selesai']);
        $this->pesananMobile(['firestore_id' => 3, 'kurir_id' => $budi->id]);

        $this->getJson(route('kurir.penugasan.mobile'), $this->fakeFirebase($andi->email))
            ->assertOk()->assertExactJson(['penugasan' => [1]]);
        $this->getJson(route('kurir.penugasan.mobile'), $this->fakeFirebase($this->user(User::ROLE_KASIR)->email))->assertForbidden();
    }

    public function test_web_kurir_queue_hides_orders_assigned_to_other_kurir(): void
    {
        $andi = $this->user(User::ROLE_KURIR, 'Andi');
        $budi = $this->user(User::ROLE_KURIR, 'Budi');
        $this->pesananMobile(['firestore_id' => null, 'kurir_id' => $andi->id, 'nama_pembeli' => 'MilikAndi', 'menunggu_persetujuan' => false]);
        $this->pesananMobile(['firestore_id' => null, 'kurir_id' => $budi->id, 'nama_pembeli' => 'MilikBudi', 'menunggu_persetujuan' => false]);
        $this->pesananMobile(['firestore_id' => null, 'nama_pembeli' => 'BelumDitugaskan', 'menunggu_persetujuan' => false]);
        $this->pesananMobile(['firestore_id' => 9, 'kurir_id' => $andi->id, 'nama_pembeli' => 'LewatAplikasi', 'menunggu_persetujuan' => false]);

        $this->actingAs($andi)->get(route('dashboard'))->assertSee('MilikAndi')->assertSee('BelumDitugaskan')
            ->assertDontSee('MilikBudi')->assertDontSee('LewatAplikasi');
    }

    public function test_mobile_order_saves_phone_number_or_dash_when_missing(): void
    {
        $h = $this->fakeFirebase('budi@gmail.test');

        $this->postJson(route('pesanan.mobile'), $this->body(['no_hp' => '081234567890']), $h)->assertCreated();
        $this->postJson(route('pesanan.mobile'), $this->body(['firestore_id' => 8]), $h)->assertCreated();

        $this->assertSame('081234567890', Pesanan::where('firestore_id', 7)->value('no_hp'));
        $this->assertSame('-', Pesanan::where('firestore_id', 8)->value('no_hp'));
    }

    private function dikirim(string $status, ?string $email, int $firestoreId = 7)
    {
        return $this->postJson(route('pesanan.mobile.status', $firestoreId), ['status' => $status], $this->fakeFirebase($email));
    }

    public function test_assigned_kurir_moves_mobile_order_to_diproses_then_selesai(): void
    {
        $kurir = $this->user(User::ROLE_KURIR, 'Andi');
        $p = $this->pesananMobile(['kurir_id' => $kurir->id, 'menunggu_persetujuan' => false]);

        $this->dikirim('Dikirim', $kurir->email)->assertOk()->assertJson(['status' => 'diproses']);
        $this->assertSame('diproses', $p->fresh()->status);

        $this->dikirim('Selesai', $kurir->email)->assertOk()->assertJson(['status' => 'selesai']);
        $this->assertSame('selesai', $p->fresh()->status);
    }

    public function test_kurir_accepting_task_marks_order_bertugas_and_reassign_resets_it(): void
    {
        $andi = $this->user(User::ROLE_KURIR, 'Andi');
        $budi = $this->user(User::ROLE_KURIR, 'Budi');
        $p = $this->pesananMobile(['kurir_id' => $andi->id, 'menunggu_persetujuan' => false]);

        $this->assertSame('Pending', $p->status_label);

        $this->dikirim('Ditugaskan', $budi->email)->assertForbidden(); // bukan tugas Budi
        $this->dikirim('Ditugaskan', $andi->email)->assertOk()->assertJson(['status' => 'pending']);
        $this->dikirim('Ditugaskan', $andi->email)->assertOk(); // kirim ulang tidak berbahaya
        $this->assertSame('Bertugas', $p->fresh()->status_label);

        $this->dikirim('Dikirim', $andi->email)->assertOk()->assertJson(['status' => 'diproses']);
        $this->assertSame('Diproses', $p->fresh()->status_label);

        $this->dikirim('Ditugaskan', $this->user(User::ROLE_KASIR)->email)->assertForbidden(); // hanya kurir
    }

    public function test_status_only_moves_forward(): void
    {
        $kurir = $this->user(User::ROLE_KURIR, 'Andi');
        $p = $this->pesananMobile(['kurir_id' => $kurir->id, 'status' => 'selesai', 'menunggu_persetujuan' => false]);

        $this->dikirim('Dikirim', $kurir->email)->assertOk()->assertJson(['status' => 'selesai']);
        $this->assertSame('selesai', $p->fresh()->status);
    }

    public function test_status_is_rejected_for_other_kurir_non_staff_unknown_order_and_bad_status(): void
    {
        $andi = $this->user(User::ROLE_KURIR, 'Andi');
        $budi = $this->user(User::ROLE_KURIR, 'Budi');
        $p = $this->pesananMobile(['kurir_id' => $andi->id, 'menunggu_persetujuan' => false]);

        $this->dikirim('Selesai', $budi->email)->assertForbidden();
        $this->dikirim('Selesai', 'pembeli@gmail.test')->assertForbidden();
        $this->dikirim('Selesai', null)->assertUnauthorized();
        $this->dikirim('Selesai', $andi->email, 999)->assertNotFound();
        $this->dikirim('Diproses', $andi->email)->assertUnprocessable();
        $this->assertSame('pending', $p->fresh()->status);
    }

    public function test_pengelola_cannot_change_mobile_order_status_from_web(): void
    {
        $p = $this->pesananMobile(['menunggu_persetujuan' => false]);

        $this->actingAs($this->user(User::ROLE_PENGELOLA))->post(route('pesanan.status', $p))->assertSessionHas('error');
        $this->assertSame('pending', $p->fresh()->status);
        $this->get(route('pesanan.show', $p))->assertSee('Status mengikuti kurir di aplikasi mobile.')->assertDontSee('Proses pesanan');
    }

    private function barang(int $stok, ?int $produkMobile, string $nama = 'Gas LPG 3 kg'): Barang
    {
        return Barang::create(['nama_barang' => $nama, 'jenis' => 'gas', 'harga' => 22000, 'stok' => $stok, 'firestore_produk_id' => $produkMobile]);
    }

    private function items(): array
    {
        return ['items' => [['produk_id' => 3, 'nama' => 'Gas LPG 3kg', 'jumlah' => 2], ['produk_id' => 99, 'nama' => 'Produk Baru', 'jumlah' => 1]]];
    }

    public function test_mobile_order_reduces_stock_of_linked_barang_only_and_once(): void
    {
        $gas = $this->barang(10, 3);
        $lain = $this->barang(5, null, 'Galon');
        $h = $this->fakeFirebase('budi@gmail.test');

        $this->postJson(route('pesanan.mobile'), $this->body($this->items()), $h)->assertCreated();
        $this->postJson(route('pesanan.mobile'), $this->body($this->items()), $h)->assertOk(); // kirim ulang

        $this->assertSame(8, $gas->fresh()->stok);
        $this->assertSame(5, $lain->fresh()->stok);

        $catatan = Pesanan::first()->item_mobile;
        $this->assertSame([2, $gas->id_barang], [$catatan[0]['dikurangi'], $catatan[0]['id_barang']]);
        $this->assertSame([0, null], [$catatan[1]['dikurangi'], $catatan[1]['id_barang']]); // belum ditautkan

        $this->actingAs($this->user(User::ROLE_PENGELOLA))->get(route('pesanan.show', Pesanan::first()))
            ->assertSee('stok web dikurangi 2')->assertSee('belum ditautkan ke barang web');
    }

    public function test_stock_never_goes_below_zero_and_cancel_restores_only_what_was_taken(): void
    {
        $gas = $this->barang(1, 3); // diminta 2, hanya ada 1
        $h = $this->fakeFirebase('budi@gmail.test');
        $this->postJson(route('pesanan.mobile'), $this->body($this->items()), $h)->assertCreated();
        $this->assertSame(0, $gas->fresh()->stok);

        $this->dikirim('Dibatalkan', 'budi@gmail.test')->assertOk()->assertJson(['status' => 'dibatalkan']);
        $this->assertSame(1, $gas->fresh()->stok);
        $this->assertSame(0, Pesanan::count());

        $this->dikirim('Dibatalkan', 'budi@gmail.test')->assertNotFound(); // pembatalan ganda tidak menambah stok lagi
        $this->assertSame(1, $gas->fresh()->stok);
    }

    public function test_only_owner_or_staff_can_cancel_and_not_after_selesai(): void
    {
        $gas = $this->barang(10, 3);
        $this->postJson(route('pesanan.mobile'), $this->body($this->items()), $this->fakeFirebase('budi@gmail.test'))->assertCreated();

        $this->dikirim('Dibatalkan', 'orang.lain@gmail.test')->assertForbidden();
        $this->dikirim('Dibatalkan', $this->user(User::ROLE_KURIR)->email)->assertForbidden();
        $this->assertSame(8, $gas->fresh()->stok);

        Pesanan::first()->update(['status' => 'selesai']);
        $this->dikirim('Dibatalkan', 'budi@gmail.test')->assertStatus(409);
        $this->assertSame(1, Pesanan::count());

        Pesanan::first()->update(['status' => 'pending']);
        $this->dikirim('Dibatalkan', $this->user(User::ROLE_KASIR)->email)->assertOk();
        $this->assertSame(10, $gas->fresh()->stok);
    }

    public function test_web_cannot_cancel_mobile_order_but_can_cancel_web_order(): void
    {
        $gas = $this->barang(10, 3);
        $this->postJson(route('pesanan.mobile'), $this->body($this->items()), $this->fakeFirebase('budi@gmail.test'))->assertCreated();
        $p = Pesanan::first();

        $this->actingAs($this->user(User::ROLE_PENGELOLA))->delete(route('pesanan.destroy', $p))->assertSessionHas('error');
        $this->assertSame(1, Pesanan::count());
        $this->assertSame(8, $gas->fresh()->stok);
    }

    public function test_barang_form_links_mobile_product_id_and_rejects_duplicates(): void
    {
        $this->actingAs($this->user(User::ROLE_PENGELOLA));
        $isi = ['nama_barang' => 'Gas 3 kg', 'jenis' => 'gas', 'harga' => 22000, 'stok' => 5, 'firestore_produk_id' => 3];

        $this->post(route('barang.store'), $isi)->assertSessionHasNoErrors();
        $this->assertSame(3, Barang::first()->firestore_produk_id);

        $this->post(route('barang.store'), ['nama_barang' => 'Gas lain'] + $isi)->assertSessionHasErrors('firestore_produk_id');

        $barang = Barang::first();
        $this->put(route('barang.update', $barang), ['nama_barang' => 'Gas 3 kg', 'jenis' => 'gas', 'harga' => 23000, 'firestore_produk_id' => 7])->assertSessionHasNoErrors();
        $this->assertSame(7, $barang->fresh()->firestore_produk_id);
    }
}
