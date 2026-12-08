<?php

namespace App\Http\Controllers;

use App\Models\LokasiKurir;
use App\Models\User;
use App\Support\FirebaseToken;
use Illuminate\Http\Request;

class LokasiKurirController extends Controller
{
    // Kurir mengirim posisinya (dipanggil berkala dari dashboard kurir).
    public function update(Request $request)
    {
        $data = $request->validate([
            'latitude'  => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
        ]);

        LokasiKurir::updateOrCreate(['user_id' => $request->user()->id], $data);

        return response()->noContent();
    }

    // Kurir berhenti berbagi lokasi: posisi terakhir dihapus.
    public function destroy(Request $request)
    {
        LokasiKurir::where('user_id', $request->user()->id)->delete();

        return response()->noContent();
    }

    // Kurir mobile: sama seperti update(), tapi identitasnya dari token Firebase.
    public function updateMobile(Request $request)
    {
        $kurir = $this->kurirDariToken($request);
        $data = $request->validate([
            'latitude'  => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
        ]);

        LokasiKurir::updateOrCreate(['user_id' => $kurir->id], $data);

        return response()->noContent();
    }

    // Kurir mobile menonaktifkan status kerja: hilang dari peta.
    public function destroyMobile(Request $request)
    {
        LokasiKurir::where('user_id', $this->kurirDariToken($request)->id)->delete();

        return response()->noContent();
    }

    // Token ID Firebase diverifikasi oleh Google, lalu kurir dicocokkan lewat email.
    public static function kurirDariToken(Request $request): User
    {
        return User::where('email', FirebaseToken::email($request))->where('role', User::ROLE_KURIR)
            ->firstOr(fn () => abort(403, 'Bukan akun kurir'));
    }

    // Pengelola: halaman peta.
    public function peta()
    {
        return view('kurir.peta');
    }

    // Pengelola: posisi semua kurir yang sedang berbagi lokasi (di-poll halaman peta).
    public function data()
    {
        return response()->json(
            LokasiKurir::with('user:id,name')->get()->map(fn ($l) => [
                'id'    => $l->user_id,
                'nama'  => $l->user->name,
                'lat'   => $l->latitude,
                'lng'   => $l->longitude,
                'detik' => max(0, now()->timestamp - $l->updated_at->timestamp),
            ])->values()
        );
    }
}
