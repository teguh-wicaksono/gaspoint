@extends('layouts.app')

@section('title', 'Detail Pesanan')

@section('content')
@php
    $kode = str_pad($pesanan->id_pesanan, 4, '0', STR_PAD_LEFT);
    $badge = $pesanan->menunggu_persetujuan ? 'bg-danger' : ($pesanan->status === 'selesai' ? 'bg-success' : ($pesanan->status === 'diproses' ? 'bg-warning text-dark' : 'bg-secondary'));
@endphp

<div class="card shadow-sm">
    <div class="card-header py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <h1 class="h5 fw-bold mb-0"><i class="fas fa-receipt me-2 text-success"></i>Pesanan #{{ $kode }}</h1>
        <span class="badge {{ $badge }}">{{ $pesanan->menunggu_persetujuan ? 'Menunggu persetujuan' : ucfirst($pesanan->status) }}</span>
    </div>

    <div class="card-body p-4">
        <div class="row g-3 bg-light rounded-3 p-3 mb-4">
            <div class="col-md-6">
                <dl class="row mb-0">
                    <dt class="col-sm-4">Pembeli</dt><dd class="col-sm-8">{{ $pesanan->nama_pembeli }}</dd>
                    <dt class="col-sm-4">No. HP</dt><dd class="col-sm-8">{{ $pesanan->no_hp }}</dd>
                    <dt class="col-sm-4">Tanggal</dt><dd class="col-sm-8">{{ $pesanan->tanggal->format('d/m/Y') }}</dd>
                </dl>
            </div>
            <div class="col-md-6">
                <dl class="row mb-0">
                    <dt class="col-sm-4">Alamat</dt><dd class="col-sm-8">{{ $pesanan->alamat }}</dd>
                    <dt class="col-sm-4">Metode</dt><dd class="col-sm-8">{{ $pesanan->metode === 'antar' ? 'Diantar kurir' : 'Beli langsung' }}</dd>
                    <dt class="col-sm-4">Pembayaran</dt><dd class="col-sm-8">{{ $pesanan->pembayaran_label }}</dd>
                    @if ($pesanan->metode === 'antar')
                        <dt class="col-sm-4">Kurir</dt><dd class="col-sm-8">{{ $pesanan->kurir->name ?? 'Belum ditugaskan' }}</dd>
                    @endif
                </dl>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-bordered align-middle">
                <thead class="table-light">
                    <tr>
                        <th>No</th>
                        <th>Barang</th>
                        <th>Jenis</th>
                        <th class="text-end">Harga</th>
                        <th class="text-center">Jumlah</th>
                        <th class="text-end">Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($pesanan->detail as $i => $d)
                        <tr>
                            <td>{{ $i + 1 }}</td>
                            <td>{{ $d->barang->nama_barang }}</td>
                            <td>{{ ucfirst($d->barang->jenis) }}</td>
                            <td class="text-end">Rp {{ number_format($d->harga, 0, ',', '.') }}</td>
                            <td class="text-center">{{ $d->jumlah }}</td>
                            <td class="text-end">Rp {{ number_format($d->subtotal, 0, ',', '.') }}</td>
                        </tr>
                    @endforeach
                    @if ($pesanan->ringkasan_item)
                        <tr>
                            <td>1</td>
                            <td colspan="5">{{ $pesanan->ringkasan_item }} <span class="badge bg-info text-dark ms-1">Pesanan mobile</span></td>
                        </tr>
                        @foreach ($pesanan->item_mobile ?? [] as $i)
                            <tr class="small text-body-secondary">
                                <td></td>
                                <td colspan="5">
                                    {{ $i['nama'] ?: 'Produk' }} x{{ $i['jumlah'] }} (ID mobile {{ $i['produk_id'] }}):
                                    @if ($i['id_barang'])
                                        stok web dikurangi {{ $i['dikurangi'] }}
                                    @else
                                        belum ditautkan ke barang web, stok web tidak berubah
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    @endif
                </tbody>
                <tfoot>
                    <tr>
                        <th colspan="5" class="text-end">Total</th>
                        <th class="text-end">Rp {{ number_format($pesanan->total_harga, 0, ',', '.') }}</th>
                    </tr>
                </tfoot>
            </table>
        </div>

        @if ($pesanan->metode === 'antar' && $pesanan->status !== 'selesai' && auth()->user()->hasRole('kasir', 'pengelola'))
            <form method="POST" action="{{ route('pesanan.kurir', $pesanan) }}" class="row g-2 align-items-end mb-4">
                @csrf
                <div class="col-md-5">
                    <label for="kurir_id" class="form-label fw-semibold">Tugaskan kurir (yang sedang online)</label>
                    <select name="kurir_id" id="kurir_id" class="form-select" @disabled($kurirOnline->isEmpty()) required>
                        <option value="">{{ $kurirOnline->isEmpty() ? 'Tidak ada kurir online' : 'Pilih kurir...' }}</option>
                        @foreach ($kurirOnline as $k)
                            <option value="{{ $k->id }}" @selected($pesanan->kurir_id === $k->id)>{{ $k->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-auto">
                    <button class="btn btn-primary" @disabled($kurirOnline->isEmpty())>
                        {{ $pesanan->kurir_id ? 'Ganti kurir' : 'Tugaskan' }}{{ $pesanan->menunggu_persetujuan ? ' & setujui' : '' }}
                    </button>
                </div>
            </form>
        @endif

        <div class="d-flex flex-wrap gap-2 pt-2">
            <a href="{{ route('pesanan.index') }}" class="btn btn-outline-secondary">
                <i class="fas fa-arrow-left me-1"></i> Kembali
            </a>

            @if ($pesanan->menunggu_persetujuan)
                @if (auth()->user()->hasRole('kasir', 'pengelola'))
                    <form method="POST" action="{{ route('pesanan.setujui', $pesanan) }}">
                        @csrf
                        <button class="btn btn-success">Setujui &amp; teruskan ke kurir</button>
                    </form>
                @endif
            @elseif ($pesanan->firestore_id)
                @if ($pesanan->status !== 'selesai')
                    <span class="align-self-center small text-body-secondary">Status mengikuti kurir di aplikasi mobile.</span>
                @endif
            @elseif ($nextStatus)
                <form method="POST" action="{{ route('pesanan.status', $pesanan) }}">
                    @csrf
                    <button class="btn btn-success">
                        {{ $nextStatus === 'diproses' ? 'Proses pesanan' : 'Tandai selesai' }}
                    </button>
                </form>
            @endif

            @if ($pesanan->status !== 'selesai')
                <form method="POST" action="{{ route('pesanan.destroy', $pesanan) }}"
                      onsubmit="return confirm('Batalkan pesanan #{{ $kode }}? Stok barang akan dikembalikan.')">
                    @csrf
                    @method('DELETE')
                    <button class="btn btn-outline-danger">{{ $pesanan->menunggu_persetujuan ? 'Tolak pesanan' : 'Batalkan pesanan' }}</button>
                </form>
            @endif
        </div>
    </div>
</div>
@endsection
