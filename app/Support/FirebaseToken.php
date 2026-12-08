<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class FirebaseToken
{
    /**
     * Token ID Firebase dari header Authorization diverifikasi oleh Google; hasilnya email akun.
     * shortcut: satu panggilan ke Google per request, cukup untuk beban kecil; cache jika ramai.
     */
    public static function email(Request $request): string
    {
        $res = Http::timeout(5)->post(
            'https://identitytoolkit.googleapis.com/v1/accounts:lookup?key='.config('services.firebase.api_key'),
            ['idToken' => (string) $request->bearerToken()]
        );
        $email = $res->json('users.0.email');

        abort_unless($res->ok() && $email, 401, 'Token tidak valid');

        return $email;
    }
}
