<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\Notifikasi;
use App\Models\Pesanan;
use App\Models\User;
use App\Support\Fcm;
use App\Support\FirebaseToken;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Jembatan ke aplikasi mobile. Tanpa sesi: identitas dari token Firebase (header Authorization).
 */
class PesananMobileController extends Controller
{
    // Pesanan pembeli dari mobile masuk ke daftar pesanan web, menunggu persetujuan/penugasan kurir.
    // Stok barang web yang tertaut ke produk mobile (barang.firestore_produk_id) ikut berkurang.
    // shortcut: total dipercaya dari mobile (sudah divalidasi terhadap harga Firestore saat checkout).
    public function store(Request $request)
    {
        $email = FirebaseToken::email($request); // pembeli tidak punya akun web: cukup token Firebase yang sah

        $data = $request->validate([
            'firestore_id'       => 'required|integer|min:1',
            'pembeli'            => 'required|string|max:100',
            'no_hp'              => 'nullable|string|max:20',
            'alamat'             => 'required|string|max:500',
            'metode_pembayaran'  => 'required|in:COD,QRIS',
            'total_harga'        => 'required|numeric|min:0',
            'ringkasan_item'     => 'required|string|max:1000',
            'items'              => 'nullable|array|max:50',
            'items.*.produk_id'  => 'required|integer|min:1',
            'items.*.nama'       => 'nullable|string|max:100',
            'items.*.jumlah'     => 'required|integer|min:1|max:10000',
        ]);

        // Kirim ulang dari mobile (jaringan putus lalu coba lagi) tidak membuat pesanan ganda dan tidak mengurangi stok dua kali.
        $fcm = substr((string) $request->header('X-FCM-Token'), 0, 1024) ?: null;
        $pesanan = DB::transaction(function () use ($data, $email, $fcm) {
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
                'email_pembeli'        => $email,
                'fcm_token_pembeli'    => $fcm,
                'ringkasan_item'       => $data['ringkasan_item'],
            ]);

            if ($pesanan->wasRecentlyCreated) {
                $this->kurangiStok($pesanan, $data['items'] ?? []);
            }

            return $pesanan;
        });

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

    // Status pesanan mobile mengikuti Firestore: kurir menerima tugas -> Bertugas; menekan Dikirim -> diproses, Selesai -> selesai;
    // pembeli (atau staf) membatalkan -> pesanan dihapus dan stok dikembalikan.
    // Status hanya maju (pending -> diproses -> selesai), jadi kiriman ulang atau datang terlambat tidak memundurkan status.
    public function status(Request $request, int $firestoreId)
    {
        $email = FirebaseToken::email($request);
        $status = $request->validate(['status' => 'required|in:Ditugaskan,Dikirim,Selesai,Dibatalkan'])['status'];
        $pesanan = Pesanan::where('firestore_id', $firestoreId)->firstOrFail();
        $user = User::where('email', $email)->first();

        if ($status === 'Dibatalkan') {
            return $this->batalkan($pesanan, $user, $email);
        }

        abort_unless($user && in_array($user->role, [User::ROLE_KURIR, User::ROLE_KASIR, User::ROLE_PENGELOLA], true), 403, 'Bukan akun staf');
        abort_if($user->role === User::ROLE_KURIR && $pesanan->kurir_id !== $user->id, 403, 'Pesanan ini bukan tugas Anda');

        // Kurir menerima tugas di aplikasi: status web tetap pending, tampil "Bertugas". Diulang tidak berbahaya.
        if ($status === 'Ditugaskan') {
            abort_unless($user->role === User::ROLE_KURIR, 403, 'Hanya kurir yang menerima tugas');

            if ($pesanan->status === 'pending' && ! $pesanan->diterima_kurir_at) {
                $pesanan->update(['diterima_kurir_at' => now()]);
            }

            return response()->json(['status' => $pesanan->status]);
        }

        $urutan = ['pending' => 0, 'diproses' => 1, 'selesai' => 2];
        $baru = $status === 'Selesai' ? 'selesai' : 'diproses';

        if ($urutan[$baru] > $urutan[$pesanan->status]) {
            $pesanan->update(['status' => $baru, 'menunggu_persetujuan' => false]);

            Fcm::nanti(
                $pesanan->fcm_token_pembeli,
                $baru === 'selesai' ? 'Pesanan selesai' : 'Pesanan sedang diantar',
                $baru === 'selesai' ? "Pesanan #{$pesanan->kode} sudah sampai. Terima kasih!" : "Kurir sedang mengantar pesanan #{$pesanan->kode}."
            );

            Notifikasi::create([
                'id_user'    => $user->id,
                'id_pesanan' => $pesanan->id_pesanan,
                'pesan'      => "Pesanan mobile #{$pesanan->kode} ".($baru === 'selesai' ? 'selesai diantar' : 'sedang diantar kurir'),
                'status'     => 'belum_dibaca',
                'tanggal'    => now(),
            ]);
        }

        return response()->json(['status' => $pesanan->status]);
    }

    /** Kurangi stok barang web yang tertaut ke produk mobile; yang belum tertaut hanya dicatat. Stok tidak pernah di bawah 0. */
    private function kurangiStok(Pesanan $pesanan, array $items): void
    {
        $baris = collect($items)->groupBy('produk_id')->map(fn ($r, $id) => [
            'produk_id' => (int) $id,
            'nama'      => (string) ($r->first()['nama'] ?? ''),
            'jumlah'    => (int) $r->sum('jumlah'),
        ])->values();

        if ($baris->isEmpty()) {
            return;
        }

        $barang = Barang::whereIn('firestore_produk_id', $baris->pluck('produk_id'))->lockForUpdate()->get()->keyBy('firestore_produk_id');

        $catatan = $baris->map(function ($b) use ($barang) {
            $item = $barang[$b['produk_id']] ?? null;
            $dikurangi = $item ? min($item->stok, $b['jumlah']) : 0;
            if ($dikurangi > 0) {
                $item->decrement('stok', $dikurangi);
            }

            return $b + ['id_barang' => $item?->id_barang, 'dikurangi' => $dikurangi];
        })->all();

        $pesanan->update(['item_mobile' => $catatan]);
        Cache::forget('barang_stats');
    }

    /** Pembeli pemilik pesanan atau kasir/pengelola. Stok yang dikurangi dikembalikan persis sejumlah itu. */
    private function batalkan(Pesanan $pesanan, ?User $user, string $email)
    {
        $staf = $user && in_array($user->role, [User::ROLE_KASIR, User::ROLE_PENGELOLA], true);
        $pemilik = $pesanan->email_pembeli && strcasecmp($pesanan->email_pembeli, $email) === 0;

        abort_unless($staf || $pemilik, 403, 'Tidak berhak membatalkan pesanan ini');
        abort_if($pesanan->status === 'selesai', 409, 'Pesanan sudah selesai');

        DB::transaction(function () use ($pesanan) {
            foreach ($pesanan->item_mobile ?? [] as $i) {
                if (($i['id_barang'] ?? null) && ($i['dikurangi'] ?? 0) > 0) {
                    Barang::lockForUpdate()->find($i['id_barang'])?->increment('stok', $i['dikurangi']);
                }
            }
            $pesanan->delete();
        });
        Cache::forget('barang_stats');

        Notifikasi::create([
            'id_user'    => $user?->id,
            'id_pesanan' => null,
            'pesan'      => "Pesanan mobile #{$pesanan->kode} dibatalkan, stok dikembalikan",
            'status'     => 'belum_dibaca',
            'tanggal'    => now(),
        ]);

        return response()->json(['status' => 'dibatalkan']);
    }

    // Kurir mobile menanyakan tugas dari pengelola; dipanggil berkala selagi kurir online.
    public function penugasan(Request $request)
    {
        $kurir = LokasiKurirController::kurirDariToken($request);

        // Kurir online mengirim token perangkatnya tiap kali; simpan hanya bila berubah.
        $token = substr((string) $request->header('X-FCM-Token'), 0, 1024);
        if ($token !== '' && $kurir->fcm_token !== $token) {
            User::whereKey($kurir->id)->update(['fcm_token' => $token]);
        }

        return response()->json([
            'penugasan' => Pesanan::where('kurir_id', $kurir->id)
                ->whereNotNull('firestore_id')
                ->where('status', '!=', 'selesai')
                ->pluck('firestore_id')->values(),
        ]);
    }
}
