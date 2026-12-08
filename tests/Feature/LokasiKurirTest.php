<?php

namespace Tests\Feature;

use App\Models\LokasiKurir;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class LokasiKurirTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role): User
    {
        return User::create(['name' => ucfirst($role), 'email' => "$role@rumahgas.test", 'password' => 'password123', 'role' => $role]);
    }

    public function test_kurir_location_is_stored_once_and_updated(): void
    {
        $kurir = $this->user(User::ROLE_KURIR);

        $this->actingAs($kurir)->postJson(route('kurir.lokasi'), ['latitude' => -7.25, 'longitude' => 112.75])->assertNoContent();
        $this->actingAs($kurir)->postJson(route('kurir.lokasi'), ['latitude' => -7.30, 'longitude' => 112.80])->assertNoContent();

        $this->assertSame(1, LokasiKurir::count());
        $this->assertSame(-7.30, LokasiKurir::first()->latitude);
    }

    public function test_location_is_validated_and_only_kurir_can_send_it(): void
    {
        $this->actingAs($this->user(User::ROLE_KURIR))
            ->postJson(route('kurir.lokasi'), ['latitude' => 200, 'longitude' => 112])->assertJsonValidationErrors('latitude');

        $this->actingAs($this->user(User::ROLE_KASIR))
            ->postJson(route('kurir.lokasi'), ['latitude' => -7.25, 'longitude' => 112.75])->assertForbidden();
    }

    public function test_kurir_can_stop_sharing_location(): void
    {
        $kurir = $this->user(User::ROLE_KURIR);
        LokasiKurir::create(['user_id' => $kurir->id, 'latitude' => -7.25, 'longitude' => 112.75]);

        $this->actingAs($kurir)->deleteJson(route('kurir.lokasi.hapus'))->assertNoContent();

        $this->assertSame(0, LokasiKurir::count());
    }

    public function test_pengelola_sees_map_and_kurir_positions_but_kurir_cannot(): void
    {
        $kurir = $this->user(User::ROLE_KURIR);
        LokasiKurir::create(['user_id' => $kurir->id, 'latitude' => -7.25, 'longitude' => 112.75]);
        $pengelola = $this->user(User::ROLE_PENGELOLA);

        $this->actingAs($pengelola)->get(route('kurir.peta'))->assertOk()->assertSee('leaflet');
        $this->actingAs($pengelola)->getJson(route('kurir.peta.data'))
            ->assertOk()
            ->assertJsonPath('0.nama', 'Kurir')
            ->assertJsonPath('0.lat', -7.25);

        $this->actingAs($kurir)->get(route('kurir.peta'))->assertForbidden();
    }

    private function fakeFirebase(?string $email): void
    {
        // Http::fake() menumpuk: fake pertama selalu menang, jadi mulai dari klien HTTP yang bersih.
        app()->forgetInstance(\Illuminate\Http\Client\Factory::class);
        Http::clearResolvedInstances();
        Http::fake(['identitytoolkit.googleapis.com/*' => $email
            ? Http::response(['users' => [['email' => $email]]])
            : Http::response(['error' => 'INVALID_ID_TOKEN'], 400)]);
    }

    public function test_mobile_kurir_with_valid_firebase_token_shares_and_stops_location(): void
    {
        $kurir = $this->user(User::ROLE_KURIR);
        $this->fakeFirebase($kurir->email);
        $h = ['Authorization' => 'Bearer token-valid'];

        $this->postJson(route('kurir.lokasi.mobile'), ['latitude' => -7.25, 'longitude' => 112.75], $h)->assertNoContent();
        $this->assertSame(-7.25, LokasiKurir::find($kurir->id)->latitude);

        $this->deleteJson(route('kurir.lokasi.mobile.hapus'), [], $h)->assertNoContent();
        $this->assertSame(0, LokasiKurir::count());
    }

    public function test_mobile_location_rejects_bad_token_and_non_kurir(): void
    {
        $body = ['latitude' => -7.25, 'longitude' => 112.75];

        $this->fakeFirebase(null);
        $this->postJson(route('kurir.lokasi.mobile'), $body)->assertUnauthorized();

        $this->fakeFirebase($this->user(User::ROLE_KASIR)->email);
        $this->postJson(route('kurir.lokasi.mobile'), $body, ['Authorization' => 'Bearer x'])->assertForbidden();
        $this->assertSame(0, LokasiKurir::count());
    }
}
