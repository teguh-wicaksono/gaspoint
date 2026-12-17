<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Notifikasi push per perangkat lewat FCM HTTP v1 memakai akun layanan Firebase (FIREBASE_CREDENTIALS).
 * Pesan data-only supaya MessagingService di aplikasi selalu yang menampilkannya. Gagal kirim hanya dicatat di log:
 * notifikasi tidak boleh menggagalkan pesanan.
 */
class Fcm
{
    public static function kirim(?string $token, string $judul, string $isi): void
    {
        $cred = self::kredensial();
        if (! $token || ! $cred) {
            return;
        }

        try {
            $res = Http::timeout(5)->withToken(self::accessToken($cred))->post(
                "https://fcm.googleapis.com/v1/projects/{$cred['project_id']}/messages:send",
                ['message' => [
                    'token'   => $token,
                    'data'    => ['title' => $judul, 'body' => $isi],
                    'android' => ['priority' => 'HIGH'],
                ]]
            );

            if ($res->failed()) {
                Log::warning('FCM ditolak', ['status' => $res->status(), 'body' => $res->body()]);
            }
        } catch (Throwable $e) {
            Log::warning('FCM gagal dikirim: '.$e->getMessage());
        }
    }

    /** Kirim setelah respons ke browser terkirim, supaya klik admin tidak menunggu Google. */
    public static function nanti(?string $token, string $judul, string $isi): void
    {
        if ($token) {
            dispatch(fn () => self::kirim($token, $judul, $isi))->afterResponse();
        }
    }

    private static function kredensial(): ?array
    {
        $path = config('services.firebase.credentials');
        if (! $path) {
            return null;
        }
        $path = str_starts_with($path, '/') || preg_match('#^[A-Za-z]:[/\\\\]#', $path) ? $path : base_path($path);
        $json = is_file($path) ? json_decode(file_get_contents($path), true) : null;

        return isset($json['client_email'], $json['private_key'], $json['project_id']) ? $json : null;
    }

    // OAuth2 akun layanan: JWT RS256 ditukar dengan access token (berlaku 1 jam, disimpan 50 menit).
    private static function accessToken(array $cred): string
    {
        return Cache::remember('fcm_access_token', 3000, function () use ($cred) {
            $b64 = fn (string $s) => rtrim(strtr(base64_encode($s), '+/', '-_'), '=');
            $now = time();
            $isi = $b64(json_encode(['alg' => 'RS256', 'typ' => 'JWT'])).'.'.$b64(json_encode([
                'iss'   => $cred['client_email'],
                'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
                'aud'   => 'https://oauth2.googleapis.com/token',
                'iat'   => $now,
                'exp'   => $now + 3600,
            ]));
            openssl_sign($isi, $tanda, $cred['private_key'], OPENSSL_ALGO_SHA256);

            return Http::timeout(5)->asForm()->post('https://oauth2.googleapis.com/token', [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion'  => $isi.'.'.$b64($tanda),
            ])->throw()->json('access_token');
        });
    }
}
