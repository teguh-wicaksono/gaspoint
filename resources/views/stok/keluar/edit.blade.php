@extends('layouts.app')

@section('title', 'Edit Stok Keluar')

@section('content')
<div class="row">
    <div class="col-12 col-lg-8 mx-auto">
        <div class="card shadow-sm">
            <div class="card-header py-3">
                <h1 class="h5 fw-bold mb-0"><i class="fas fa-edit me-2 text-warning"></i>Edit Stok Keluar</h1>
            </div>

            <div class="card-body p-4">
                <form method="POST" action="{{ route('stok.keluar.update', $stokKeluar->id_keluar) }}">
                    @csrf
                    @method('PUT')

                    <div class="mb-4">
                        <label class="form-label">Barang</label>
                        <select name="id_barang" class="form-select" required>
                            @foreach($barangs as $barang)
                                <option value="{{ $barang->id_barang }}"
                                    {{ $barang->id_barang == $stokKeluar->id_barang ? 'selected' : '' }}>
                                    {{ $barang->nama_barang }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-4">
                        <label class="form-label">Jumlah Keluar</label>
                        <input type="number" name="jumlah"
                               value="{{ $stokKeluar->jumlah }}"
                               class="form-control" min="1" required>
                    </div>

                    <div class="mb-4">
                        <label class="form-label">Tanggal</label>
                        <input type="date" name="tanggal"
                               value="{{ $stokKeluar->tanggal }}"
                               class="form-control" required>
                    </div>

                    <div class="d-flex flex-wrap justify-content-between gap-2 pt-2">
                        <a href="{{ route('stok.keluar.index') }}" class="btn btn-outline-secondary">
                            <i class="fas fa-arrow-left me-1"></i> Kembali
                        </a>
                        <button class="btn btn-warning px-4">
                            <i class="fas fa-save me-1"></i> Update
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
