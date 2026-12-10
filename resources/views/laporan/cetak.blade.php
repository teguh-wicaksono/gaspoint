<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Laporan Penjualan {{ $dari->format('d-m-Y') }} s.d. {{ $sampai->format('d-m-Y') }}</title>
    <style>
        @page { size: A4 landscape; margin: 12mm; }
        * { box-sizing: border-box; }
        body { font-family: Arial, Helvetica, sans-serif; font-size: 12px; color: #111; margin: 0; padding: 16px; }
        h1 { font-size: 18px; margin: 0 0 2px; }
        .meta { color: #444; margin-bottom: 12px; }
        .toolbar { margin-bottom: 14px; }
        .toolbar button { padding: 6px 14px; font-size: 13px; cursor: pointer; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #999; padding: 4px 6px; text-align: left; vertical-align: top; }
        th { background: #eee; }
        thead { display: table-header-group; }
        tr { page-break-inside: avoid; }
        .r { text-align: right; white-space: nowrap; }
        .ringkasan { margin: 0 0 12px; border: 0; width: auto; }
        .ringkasan td { border: 0; padding: 1px 16px 1px 0; }
        .ttd { margin-top: 28px; width: 220px; margin-left: auto; text-align: center; }
        @media print { .toolbar { display: none; } body { padding: 0; } }
    </style>
</head>
@php $rp = fn ($n) => 'Rp ' . number_format($n, 0, ',', '.'); @endphp
<body onload="window.print()">
    <div class="toolbar">
        <button type="button" onclick="window.print()">Cetak / Simpan sebagai PDF</button>
        <button type="button" onclick="window.close()">Tutup</button>
        <small>Di dialog cetak, pilih tujuan "Simpan sebagai PDF".</small>
    </div>

    <h1>Laporan Penjualan - Rumah Gas &amp; Galon</h1>
    <div class="meta">
        Periode {{ $dari->format('d/m/Y') }} s/d {{ $sampai->format('d/m/Y') }} &middot; Status: {{ $statusLabel }}
        &middot; Dicetak {{ now()->format('d/m/Y H:i') }} oleh {{ auth()->user()->name }}
    </div>

    <table class="ringkasan">
        <tr><td>Jumlah pesanan</td><td><strong>{{ $ringkasan['jumlah'] }}</strong></td></tr>
        <tr><td>Total penjualan</td><td><strong>{{ $rp($ringkasan['total']) }}</strong></td></tr>
        @foreach ($ringkasan['perPembayaran'] as $b)
            <tr><td>&nbsp;&nbsp;{{ $b['label'] }} ({{ $b['jumlah'] }})</td><td>{{ $rp($b['total']) }}</td></tr>
        @endforeach
    </table>

    <table>
        <thead>
            <tr>
                <th>No. Pesanan</th><th>Tanggal</th><th>Pembeli</th><th>Metode</th><th>Pembayaran</th>
                <th>Item</th><th>Kurir</th><th>Status</th><th class="r">Total</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($pesanan as $p)
                <tr>
                    <td>#{{ $p->kode }}</td>
                    <td>{{ $p->tanggal->format('d/m/Y') }}</td>
                    <td>{{ $p->nama_pembeli }}</td>
                    <td>{{ $p->metode === 'antar' ? 'Antar' : 'Langsung' }}</td>
                    <td>{{ $p->pembayaran_label }}</td>
                    <td>{{ $p->ringkasan_barang }}</td>
                    <td>{{ $p->kurir->name ?? '-' }}</td>
                    <td>{{ ucfirst($p->status) }}</td>
                    <td class="r">{{ $rp($p->total_harga) }}</td>
                </tr>
            @empty
                <tr><td colspan="9" style="text-align:center">Tidak ada pesanan pada periode ini.</td></tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr><th colspan="8" class="r">Total</th><th class="r">{{ $rp($ringkasan['total']) }}</th></tr>
        </tfoot>
    </table>

    <div class="ttd">Pengelola<br><br><br><br>{{ auth()->user()->name }}</div>
</body>
</html>
