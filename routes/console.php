<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Stok dan produk dari aplikasi mobile (kasir/admin mobile, pesanan) ditarik ke web.
// shortcut: tiap 5 menit cukup untuk beberapa puluh produk dan menjaga bacaan Firestore tetap kecil.
Schedule::command('produk:sinkron-mobile')->everyFiveMinutes()->withoutOverlapping();
