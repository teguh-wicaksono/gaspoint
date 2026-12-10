@extends('layouts.app')

@section('title', 'Laporan Penjualan')

@section('content')
@php
    $rp = fn ($n) => 'Rp ' . number_format($n, 0, ',', '.');
    $badge = fn ($s) => $s === 'selesai' ? 'bg-success' : ($s === 'diproses' ? 'bg-warning text-dark' : 'bg-secondary');
    $params = ['dari' => $dari->toDateString(), 'sampai' => $sampai->toDateString(), 'status' => $status];
@endphp

<div class="card shadow-sm mb-3">
    <div class="card-header py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <h1 class="h5 fw-bold mb-0"><i class="fas fa-file-invoice-dollar me-2 text-success"></i>Laporan Penjualan</h1>
        <div class="d-flex gap-2">
            <a href="{{ route('laporan.excel', $params) }}" class="btn btn-success">
                <i class="fas fa-file-excel me-1"></i> Export Excel
            </a>
            <a href="{{ route('laporan.cetak', $params) }}" target="_blank" rel="noopener" class="btn btn-danger">
                <i class="fas fa-file-pdf me-1"></i> Cetak PDF
            </a>
        </div>
    </div>
    <div class="card-body">
        <form method="GET" action="{{ route('laporan.index') }}" class="row g-2 align-items-end">
            <div class="col-6 col-md-3">
                <label for="dari" class="form-label mb-1">Dari tanggal</label>
                <input type="date" id="dari" name="dari" value="{{ $dari->toDateString() }}" class="form-control @error('dari') is-invalid @enderror">
            </div>
            <div class="col-6 col-md-3">
                <label for="sampai" class="form-label mb-1">Sampai tanggal</label>
                <input type="date" id="sampai" name="sampai" value="{{ $sampai->toDateString() }}" class="form-control @error('sampai') is-invalid @enderror">
                @error('sampai')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-12 col-md-3">
                <label for="status" class="form-label mb-1">Status</label>
                <select id="status" name="status" class="form-select">
                    @foreach ($statusOpsi as $val => $label)
                        <option value="{{ $val }}" @selected($status === $val)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-12 col-md-3 d-flex gap-2">
                <button class="btn btn-primary flex-fill">Tampilkan</button>
                <a href="{{ route('laporan.index') }}" class="btn btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-md-4">
        <div class="card shadow-sm h-100"><div class="card-body">
            <div class="text-body-secondary small">Jumlah pesanan</div>
            <div class="fs-3 fw-bold">{{ number_format($ringkasan['jumlah'], 0, ',', '.') }}</div>
        </div></div>
    </div>
    <div class="col-md-4">
        <div class="card shadow-sm h-100"><div class="card-body">
            <div class="text-body-secondary small">Total penjualan</div>
            <div class="fs-3 fw-bold text-success">{{ $rp($ringkasan['total']) }}</div>
        </div></div>
    </div>
    <div class="col-md-4">
        <div class="card shadow-sm h-100"><div class="card-body">
            <div class="text-body-secondary small">Rata-rata per pesanan</div>
            <div class="fs-3 fw-bold">{{ $rp($ringkasan['jumlah'] ? intdiv($ringkasan['total'], $ringkasan['jumlah']) : 0) }}</div>
        </div></div>
    </div>
</div>

<div class="row g-3 mb-3">
    @foreach (['Per pembayaran' => $ringkasan['perPembayaran'], 'Per metode' => $ringkasan['perMetode']] as $judul => $baris)
        <div class="col-md-6">
            <div class="card shadow-sm h-100">
                <div class="card-header fw-semibold">{{ $judul }}</div>
                <table class="table table-sm mb-0">
                    <tbody>
                        @forelse ($baris as $b)
                            <tr>
                                <td>{{ $b['label'] }}</td>
                                <td class="text-end text-body-secondary">{{ $b['jumlah'] }} pesanan</td>
                                <td class="text-end fw-semibold">{{ $rp($b['total']) }}</td>
                            </tr>
                        @empty
                            <tr><td class="text-center text-body-secondary py-3">Tidak ada data.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endforeach
</div>

<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>No. Pesanan</th><th>Tanggal</th><th>Pembeli</th><th>Metode</th><th>Pembayaran</th>
                    <th>Item</th><th>Status</th><th class="text-end">Total</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($pesanan as $p)
                    <tr>
                        <td class="fw-semibold"><a href="{{ route('pesanan.show', $p) }}" class="text-decoration-none">#{{ $p->kode }}</a></td>
                        <td>{{ $p->tanggal->format('d/m/Y') }}</td>
                        <td>{{ $p->nama_pembeli }}</td>
                        <td>{{ $p->metode === 'antar' ? 'Antar' : 'Langsung' }}</td>
                        <td>{{ $p->pembayaran_label }}</td>
                        <td>{{ $p->ringkasan_barang }}</td>
                        <td><span class="badge {{ $badge($p->status) }}">{{ ucfirst($p->status) }}</span></td>
                        <td class="text-end">{{ $rp($p->total_harga) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-center text-body-secondary py-4">Tidak ada pesanan pada periode ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer d-flex justify-content-end">
        {{ $pesanan->links('vendor.pagination.bootstrap-5') }}
    </div>
</div>
@endsection
