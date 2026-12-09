@extends('layouts.app')

@section('title', 'Edit Barang')
@section('breadcrumb', 'Edit Barang')

@section('content')
<div class="row">
    <div class="col-12 col-lg-8 mx-auto">
        <div class="card shadow-sm">
            <div class="card-header py-3">
                <h1 class="h5 fw-bold mb-0"><i class="fas fa-edit me-2 text-primary"></i>Edit Barang</h1>
            </div>
            <div class="card-body p-4">
                <form action="{{ route('barang.update', $barang->id_barang) }}" method="POST">
                    @csrf
                    @method('PUT')

                    <div class="mb-4">
                        <label class="form-label">Nama Barang *</label>
                        <input type="text" name="nama_barang"
                               class="form-control"
                               value="{{ $barang->nama_barang }}" required>
                    </div>

                    <div class="mb-4">
                        <label class="form-label">Jenis *</label>
                        <select name="jenis" class="form-select" required>
                            <option value="gas" {{ $barang->jenis == 'gas' ? 'selected' : '' }}>Gas</option>
                            <option value="galon" {{ $barang->jenis == 'galon' ? 'selected' : '' }}>Galon</option>
                        </select>
                    </div>

                    <div class="mb-4">
                        <label class="form-label">Harga *</label>
                        <input type="number" name="harga"
                               class="form-control"
                               value="{{ $barang->harga }}" required>
                    </div>

                    <!-- 🔒 STOK READ ONLY -->
                    <div class="mb-4">
                        <label class="form-label">Stok Saat Ini</label>
                        <input type="number" class="form-control bg-light"
                               value="{{ $barang->stok }}" readonly>
                        <small class="text-muted d-block mt-1">
                            Stok diubah melalui menu Stok Masuk / Keluar
                        </small>
                    </div>

                    <div class="d-flex flex-wrap justify-content-between gap-2 pt-2">
                        <a href="{{ route('barang.index') }}" class="btn btn-outline-secondary">
                            <i class="fas fa-arrow-left me-1"></i> Kembali
                        </a>
                        <button class="btn btn-primary px-4">
                            <i class="fas fa-save me-1"></i> Update
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
