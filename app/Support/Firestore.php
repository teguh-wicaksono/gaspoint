<?php

namespace App\Support;

use App\Models\Barang;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Klien Firestore (REST) memakai akun layanan Firebase, untuk koleksi produk milik aplikasi mobile.
 * Firestore adalah sumber kebenaran stok; web menulis perubahannya ke sana dan menariknya kembali lewat
 * `php artisan produk:sinkron-mobile`. Tanpa FIREBASE_CREDENTIALS semua penulisan dilewati, web tetap jalan sendiri.
 *
 * shortcut: tanpa antrean ulang; penulisan yang gagal hanya dicatat di log, lalu perintah sinkron menyamakan lagi.
 */
class Firestore
{
    public static function aktif(): bool
    {
        return is_file((string) config('services.firebase.credentials'));
    }

    /** Tambah/kurangi stok produk mobile secara atomik (increment), bukan menimpa angkanya. */
    public static function tambahStok(int $produkId, int $selisih): void
    {
        self::aman(fn () => self::kirim('POST', ':commit', ['writes' => [[
            'transform' => [
                'document' => self::dok("produk/$produkId"),
                'fieldTransforms' => [['fieldPath' => 'stok', 'increment' => ['integerValue' => (string) $selisih]]],
            ],
            'currentDocument' => ['exists' => true],
        ]]]));
    }

    /**
     * Nama, harga, dan kategori barang dikirim ke produk mobile (stok lewat tambahStok).
     * Barang yang belum tertaut dibuatkan produk baru dengan ID berikutnya dari counters/produk, sama seperti aplikasi mobile.
     * Mengembalikan ID produk mobile, atau null bila gagal.
     */
    public static function simpanProduk(Barang $b): ?int
    {
        return self::aman(function () use ($b) {
            $isi = [
                'nama'     => ['stringValue' => $b->nama_barang],
                'harga'    => ['doubleValue' => (float) $b->harga],
                'kategori' => ['stringValue' => ucfirst($b->jenis)],
            ];

            if ($b->firestore_produk_id) {
                $id = (int) $b->firestore_produk_id;
                self::kirim('PATCH', "/produk/$id?currentDocument.exists=true&updateMask.fieldPaths=nama&updateMask.fieldPaths=harga&updateMask.fieldPaths=kategori", ['fields' => $isi]);

                return $id;
            }

            $tx = self::kirim('POST', ':beginTransaction', ['options' => ['readWrite' => new \stdClass]])['transaction'];
            $counter = self::minta('GET', '/counters/produk?transaction='.urlencode($tx));
            $id = ($counter->status() === 404 ? 0 : (int) $counter->throw()->json('fields.value.integerValue')) + 1;

            self::kirim('POST', ':commit', ['transaction' => $tx, 'writes' => [
                ['update' => ['name' => self::dok('counters/produk'), 'fields' => ['value' => ['integerValue' => (string) $id]]]],
                [
                    'update' => ['name' => self::dok("produk/$id"), 'fields' => $isi + [
                        'id'        => ['integerValue' => (string) $id],
                        'stok'      => ['integerValue' => (string) $b->stok],
                        'deskripsi' => ['stringValue' => ''],
                        'gambar'    => ['stringValue' => ''],
                    ]],
                    'currentDocument' => ['exists' => false],
                ],
            ]]);

            return $id;
        });
    }

    public static function hapusProduk(int $produkId): void
    {
        self::aman(fn () => self::kirim('DELETE', "/produk/$produkId"));
    }

    /**
     * Seluruh produk mobile. Kegagalan sengaja dilempar supaya perintah sinkron melaporkannya.
     *
     * @return list<array{id:int,nama:string,harga:float,stok:int,kategori:string}>
     */
    public static function semuaProduk(): array
    {
        $hasil = [];
        $halaman = null;

        do {
            $res = self::kirim('GET', '/produk?pageSize=300'.($halaman ? '&pageToken='.urlencode($halaman) : ''));

            foreach ($res['documents'] ?? [] as $d) {
                $f = $d['fields'] ?? [];
                $hasil[] = [
                    'id'       => (int) basename($d['name']),
                    'nama'     => (string) ($f['nama']['stringValue'] ?? ''),
                    'harga'    => (float) ($f['harga']['doubleValue'] ?? $f['harga']['integerValue'] ?? 0),
                    'stok'     => (int) ($f['stok']['integerValue'] ?? $f['stok']['doubleValue'] ?? 0),
                    'kategori' => (string) ($f['kategori']['stringValue'] ?? ''),
                ];
            }

            $halaman = $res['nextPageToken'] ?? null;
        } while ($halaman);

        return $hasil;
    }

    private static function aman(callable $aksi): mixed
    {
        if (! self::aktif()) {
            return null;
        }

        try {
            return $aksi();
        } catch (Throwable $e) {
            Log::warning('Sinkron Firestore gagal: '.$e->getMessage());

            return null;
        }
    }

    private static function kirim(string $method, string $path, ?array $body = null): array
    {
        return self::minta($method, $path, $body)->throw()->json() ?? [];
    }

    private static function minta(string $method, string $path, ?array $body = null): Response
    {
        $url = 'https://firestore.googleapis.com/v1/projects/'.self::kunci()['project_id'].'/databases/(default)/documents'.$path;

        return Http::withToken(self::token())->timeout(8)->acceptJson()
            ->send($method, $url, $body === null ? [] : ['json' => $body]);
    }

    private static function dok(string $path): string
    {
        return 'projects/'.self::kunci()['project_id'].'/databases/(default)/documents/'.$path;
    }

    private static function kunci(): array
    {
        return json_decode(file_get_contents(config('services.firebase.credentials')), true);
    }

    /** Token OAuth akun layanan (JWT RS256 ditukar ke Google), dipakai ulang sampai hampir kedaluwarsa. */
    private static function token(): string
    {
        return Cache::remember('firestore_token', 3000, function () {
            $k = self::kunci();
            $b64 = fn (string $s) => rtrim(strtr(base64_encode($s), '+/', '-_'), '=');
            $isi = $b64('{"alg":"RS256","typ":"JWT"}').'.'.$b64(json_encode([
                'iss'   => $k['client_email'],
                'scope' => 'https://www.googleapis.com/auth/datastore',
                'aud'   => 'https://oauth2.googleapis.com/token',
                'iat'   => time(),
                'exp'   => time() + 3600,
            ]));
            openssl_sign($isi, $tanda, $k['private_key'], 'sha256');

            return Http::asForm()->timeout(8)->post('https://oauth2.googleapis.com/token', [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion'  => $isi.'.'.$b64($tanda),
            ])->throw()->json('access_token');
        });
    }
}
