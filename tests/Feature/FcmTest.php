<?php

namespace Tests\Feature;

use App\Models\LokasiKurir;
use App\Models\Pesanan;
use App\Models\User;
use App\Support\Fcm;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class FcmTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role, string $nama = null): User
    {
        return User::create(['name' => $nama ?? ucfirst($role), 'email' => ($nama ? strtolower($nama) : $role).'@rumahgas.test', 'password' => 'password123', 'role' => $role]);
    }

    private function pesanan(array $over = []): Pesanan
    {
        return Pesanan::create($over + [
            'nama_pembeli' => 'Budi', 'no_hp' => '-', 'alamat' => 'Jl. Mawar 1', 'metode' => 'antar', 'pembayaran' => 'cod',
            'tanggal' => today(), 'total_harga' => 46000, 'status' => 'pending', 'menunggu_persetujuan' => true,
            'firestore_id' => 7, 'ringkasan_item' => 'Gas LPG 3kg x2', 'fcm_token_pembeli' => 'token-pembeli',
        ]);
    }

    /** Akun layanan palsu dengan kunci RSA sungguhan, dan Google dipalsukan. */
    private function kredensial(): void
    {
        openssl_pkey_export(openssl_pkey_new(['private_key_bits' => 2048]), $kunci);
        $path = tempnam(sys_get_temp_dir(), 'fcm');
        file_put_contents($path, json_encode(['project_id' => 'proyek-uji', 'client_email' => 'uji@proyek-uji.iam.gserviceaccount.com', 'private_key' => $kunci]));
        config(['services.firebase.credentials' => $path]);

        Cache::forget('fcm_access_token');
        app()->forgetInstance(\Illuminate\Http\Client\Factory::class);
        Http::clearResolvedInstances();
        Http::fake([
            'oauth2.googleapis.com/*' => Http::response(['access_token' => 'tok-akses']),
            'fcm.googleapis.com/*'    => Http::response(['name' => 'ok']),
        ]);
    }

    private function dikirimKe(string $token): ?array
    {
        $kirim = Http::recorded()->filter(fn ($p) => str_contains($p[0]->url(), 'fcm.googleapis.com') && $p[0]["message"]["token"] === $token)->last();

        return $kirim ? $kirim[0]['message'] : null;
    }

    public function test_push_is_signed_with_service_account_and_data_only(): void
    {
        $this->kredensial();

        Fcm::kirim('token-x', 'Judul', 'Isi');

        $auth = Http::recorded()->first(fn ($p) => str_contains($p[0]->url(), 'oauth2.googleapis.com'))[0];
        [$h, $isi, $tanda] = explode('.', $auth['assertion']);
        $this->assertSame('RS256', json_decode(base64_decode(strtr($h, '-_', '+/')), true)['alg']);
        $this->assertSame('uji@proyek-uji.iam.gserviceaccount.com', json_decode(base64_decode(strtr($isi, '-_', '+/')), true)['iss']);

        $pesan = $this->dikirimKe('token-x');
        $this->assertSame(['title' => 'Judul', 'body' => 'Isi'], $pesan['data']);
        $this->assertArrayNotHasKey('notification', $pesan);
        Http::assertSent(fn ($r) => str_contains($r->url(), '/projects/proyek-uji/messages:send') && $r->hasHeader('Authorization', 'Bearer tok-akses'));
    }

    public function test_push_is_silently_skipped_without_credentials_or_token_and_never_throws_on_failure(): void
    {
        Http::fake();
        config(['services.firebase.credentials' => null]);
        Fcm::kirim('token-x', 'a', 'b');
        Http::assertNothingSent();

        $this->kredensial();
        Fcm::kirim(null, 'a', 'b');
        Http::assertNothingSent();

        Http::fake(['*' => Http::response('gagal', 500)]);
        Cache::forget('fcm_access_token');
        Fcm::kirim('token-x', 'a', 'b'); // tidak melempar
        $this->assertTrue(true);
    }

    public function test_assigning_kurir_pushes_to_kurir_and_buyer(): void
    {
        $this->kredensial();
        $kurir = $this->user(User::ROLE_KURIR, 'Andi');
        $kurir->forceFill(['fcm_token' => 'token-kurir'])->save();
        LokasiKurir::create(['user_id' => $kurir->id, 'latitude' => -7.8, 'longitude' => 112.0]);
        $p = $this->pesanan();

        $this->actingAs($this->user(User::ROLE_PENGELOLA))->post(route('pesanan.kurir', $p), ['kurir_id' => $kurir->id])->assertSessionHas('success');

        $this->assertSame('Tugas baru', $this->dikirimKe('token-kurir')['data']['title']);
        $this->assertStringContainsString('Andi', $this->dikirimKe('token-pembeli')['data']['body']);
    }

    public function test_approving_and_courier_progress_push_to_buyer(): void
    {
        $this->kredensial();
        $p = $this->pesanan();
        $this->actingAs($this->user(User::ROLE_KASIR))->post(route('pesanan.setujui', $p))->assertSessionHas('success');
        $this->assertSame('Pesanan disetujui', $this->dikirimKe('token-pembeli')['data']['title']);

        $kurir = $this->user(User::ROLE_KURIR, 'Andi');
        $p->update(['kurir_id' => $kurir->id]);
        $this->fakeLogin($kurir->email);
        $this->postJson(route('pesanan.mobile.status', 7), ['status' => 'Dikirim'], ['Authorization' => 'Bearer x'])->assertOk();
        $this->assertSame('Pesanan sedang diantar', $this->dikirimKe('token-pembeli')['data']['title']);

        $this->postJson(route('pesanan.mobile.status', 7), ['status' => 'Selesai'], ['Authorization' => 'Bearer x'])->assertOk();
        $this->assertSame('Pesanan selesai', $this->dikirimKe('token-pembeli')['data']['title']);
    }

    private function fakeLogin(string $email): void
    {
        Http::fake(array_merge(['identitytoolkit.googleapis.com/*' => Http::response(['users' => [['email' => $email]]])], [
            'oauth2.googleapis.com/*' => Http::response(['access_token' => 'tok-akses']),
            'fcm.googleapis.com/*'    => Http::response(['name' => 'ok']),
        ]));
    }

    public function test_tokens_are_captured_from_x_fcm_token_header(): void
    {
        $kurir = $this->user(User::ROLE_KURIR, 'Andi');
        $this->fakeLogin($kurir->email);
        $this->getJson(route('kurir.penugasan.mobile'), ['Authorization' => 'Bearer x', 'X-FCM-Token' => 'token-kurir-baru'])->assertOk();
        $this->assertSame('token-kurir-baru', $kurir->fresh()->fcm_token);

        $this->fakeLogin('budi@gmail.test');
        $this->postJson(route('pesanan.mobile'), [
            'firestore_id' => 8, 'pembeli' => 'budi', 'alamat' => 'Jl. Mawar 1', 'metode_pembayaran' => 'COD',
            'total_harga' => 1000, 'ringkasan_item' => 'Gas x1',
        ], ['Authorization' => 'Bearer x', 'X-FCM-Token' => 'token-pembeli-baru'])->assertCreated();
        $this->assertSame('token-pembeli-baru', Pesanan::where('firestore_id', 8)->value('fcm_token_pembeli'));
    }
}
