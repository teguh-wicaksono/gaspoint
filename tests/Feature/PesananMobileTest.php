<?php

namespace Tests\Feature;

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
        $this->pesananMobile(['firestore_id' => 1, 'kurir_id' => $andi->id, 'nama_pembeli' => 'MilikAndi', 'menunggu_persetujuan' => false]);
        $this->pesananMobile(['firestore_id' => 2, 'kurir_id' => $budi->id, 'nama_pembeli' => 'MilikBudi', 'menunggu_persetujuan' => false]);
        $this->pesananMobile(['firestore_id' => 3, 'nama_pembeli' => 'BelumDitugaskan', 'menunggu_persetujuan' => false]);

        $this->actingAs($andi)->get(route('dashboard'))->assertSee('MilikAndi')->assertSee('BelumDitugaskan')->assertDontSee('MilikBudi');
    }

    public function test_mobile_order_saves_phone_number_or_dash_when_missing(): void
    {
        $h = $this->fakeFirebase('budi@gmail.test');

        $this->postJson(route('pesanan.mobile'), $this->body(['no_hp' => '081234567890']), $h)->assertCreated();
        $this->postJson(route('pesanan.mobile'), $this->body(['firestore_id' => 8]), $h)->assertCreated();

        $this->assertSame('081234567890', Pesanan::where('firestore_id', 7)->value('no_hp'));
        $this->assertSame('-', Pesanan::where('firestore_id', 8)->value('no_hp'));
    }
}
