@extends('layouts.app')

@section('title', 'Tambah Stok Keluar')

@section('content')
<div class="row">
    <div class="col-12 col-lg-8 mx-auto">
        <div class="card shadow-sm">
            <div class="card-header py-3">
                <h1 class="h5 fw-bold mb-0"><i class="fas fa-arrow-up me-2 text-danger"></i>Tambah Stok Keluar</h1>
            </div>

            <div class="card-body p-4">
                <form method="POST" action="{{ route('stok.keluar.store') }}">
                    @csrf

                    <div class="mb-4">
                        <label class="form-label">Barang</label>
                        <select name="id_barang" class="form-select" required>
                            @foreach($barangs as $barang)
                                <option value="{{ $barang->id_barang }}">
                                    {{ $barang->nama_barang }} (Stok: {{ $barang->stok }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-4">
                        <label class="form-label">Jumlah Keluar</label>
                        <input type="number" name="jumlah" class="form-control" min="1" required>
                    </div>

                    <div class="mb-4">
                        <label class="form-label">Tanggal</label>
                        <input type="date" name="tanggal" class="form-control" required>
                    </div>

                    <div class="d-flex flex-wrap justify-content-between gap-2 pt-2">
                        <a href="{{ route('stok.keluar.index') }}" class="btn btn-outline-secondary">
                            <i class="fas fa-arrow-left me-1"></i> Kembali
                        </a>
                        <button class="btn btn-danger px-4">
                            <i class="fas fa-save me-1"></i> Simpan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
