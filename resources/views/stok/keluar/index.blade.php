@extends('layouts.app')

@section('title','Stok Keluar')

@section('content')
<div class="card shadow-sm">
    <div class="card-header py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <h1 class="h5 fw-bold mb-0">
            <i class="fas fa-arrow-up me-2 text-danger"></i>Data Stok Keluar
        </h1>
        <a href="{{ route('stok.keluar.create') }}" class="btn btn-danger">
            <i class="fas fa-plus me-1"></i> + Stok Keluar
        </a>
    </div>

    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-3">No</th>
                        <th>Barang</th>
                        <th>Jenis</th>
                        <th>Jumlah</th>
                        <th class="pe-3">Tanggal</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($stokKeluar as $i => $row)
                    <tr>
                        <td class="ps-3">{{ $i+1 }}</td>
                        <td class="fw-medium">{{ $row->barang->nama_barang }}</td>
                        <td>
                            <span class="badge {{ $row->barang->jenis === 'gas' ? 'bg-danger-subtle text-danger' : 'bg-primary-subtle text-primary' }}">
                                {{ ucfirst($row->barang->jenis) }}
                            </span>
                        </td>
                        <td class="fw-semibold text-danger">-{{ $row->jumlah }}</td>
                        <td class="pe-3">{{ date('d/m/Y', strtotime($row->tanggal)) }}</td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="text-center text-muted py-4">Belum ada data</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
