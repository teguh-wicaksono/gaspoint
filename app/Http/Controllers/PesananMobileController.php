<?php

namespace App\Http\Controllers;

use App\Models\Notifikasi;
use App\Models\Pesanan;
use App\Support\FirebaseToken;
use Illuminate\Http\Request;

/**
 * Jembatan ke aplikasi mobile. Tanpa sesi: identitas dari token Firebase (header Authorization).
 */
class PesananMobileController extends Controller
{
    // Pesanan pembeli dari mobile masuk ke daftar pesanan web, menunggu persetujuan/penugasan kurir.
    // shortcut: total dipercaya dari mobile (sudah divalidasi terhadap harga Firestore saat checkout).
    public function store(Request $request)
    {
        FirebaseToken::email($request); // pembeli tidak punya akun web: cukup token Firebase yang sah

        $data = $request->validate([
            'firestore_id'      => 'required|integer|min:1',
            'pembeli'           => 'required|string|max:100',
            'no_hp'             => 'nullable|string|max:20',
            'alamat'            => 'required|string|max:500',
            'metode_pembayaran' => 'required|in:COD,QRIS',
            'total_harga'       => 'required|numeric|min:0',
            'ringkasan_item'    => 'required|string|max:1000',
        ]);

        // Kirim ulang dari mobile (jaringan putus lalu coba lagi) tidak membuat pesanan ganda.
        $pesanan = Pesanan::firstOrCreate(['firestore_id' => $data['firestore_id']], [
            'nama_pembeli'         => $data['pembeli'],
            'no_hp'                => $data['no_hp'] ?? '-',
            'alamat'               => $data['alamat'],
            'metode'               => 'antar',
            'pembayaran'           => strtolower($data['metode_pembayaran']),
            'tanggal'              => today()->toDateString(),
            'total_harga'          => (int) round($data['total_harga']),
            'status'               => 'pending',
            'menunggu_persetujuan' => true,
            'ringkasan_item'       => $data['ringkasan_item'],
        ]);

        if ($pesanan->wasRecentlyCreated) {
            Notifikasi::create([
                'id_user'    => null,
                'id_pesanan' => $pesanan->id_pesanan,
                'pesan'      => "Pesanan mobile #{$pesanan->kode} dari {$pesanan->nama_pembeli} menunggu persetujuan",
                'status'     => 'belum_dibaca',
                'tanggal'    => now(),
            ]);
        }

        return response()->json(['id_pesanan' => $pesanan->id_pesanan, 'kode' => $pesanan->kode], $pesanan->wasRecentlyCreated ? 201 : 200);
    }

    // Kurir mobile menanyakan tugas dari pengelola; dipanggil berkala selagi kurir online.
    public function penugasan(Request $request)
    {
        $kurir = LokasiKurirController::kurirDariToken($request);

        return response()->json([
            'penugasan' => Pesanan::where('kurir_id', $kurir->id)
                ->whereNotNull('firestore_id')
                ->where('status', '!=', 'selesai')
                ->pluck('firestore_id')->values(),
        ]);
    }
}
