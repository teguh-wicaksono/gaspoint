@extends('layouts.app')

@section('title', 'Tambah Barang')
@section('breadcrumb', 'Tambah Barang')

@section('content')
<div class="row">
    <div class="col-12 col-lg-8 mx-auto">
        <div class="card shadow-sm">
            <div class="card-header py-3">
                <h1 class="h5 fw-bold mb-0"><i class="fas fa-plus-circle me-2 text-primary"></i>Tambah Barang Baru</h1>
            </div>
            <div class="card-body p-4">
                <form action="{{ route('barang.store') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    
                    <div class="mb-4">
                        <label class="form-label">Nama Barang *</label>
                        <input type="text" name="nama_barang"
                               class="form-control @error('nama_barang') is-invalid @enderror"
                               value="{{ old('nama_barang') }}" required>
                        @error('nama_barang')
                        <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-4">
                        <label class="form-label">Jenis Barang *</label>
                        <select name="jenis"
                                class="form-select @error('jenis') is-invalid @enderror" required>
                            <option value="">-- Pilih --</option>
                            <option value="gas">Gas</option>
                            <option value="galon">Galon</option>
                        </select>
                        @error('jenis')
                        <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-4">
                        <label class="form-label">Harga (Rp) *</label>
                        <input type="number" name="harga"
                               class="form-control @error('harga') is-invalid @enderror"
                               value="{{ old('harga') }}" min="0" required>
                        @error('harga')
                        <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-4">
                        <label class="form-label">ID Produk Mobile <small class="text-body-secondary">(opsional)</small></label>
                        <input type="number" name="firestore_produk_id"
                               class="form-control @error('firestore_produk_id') is-invalid @enderror"
                               value="{{ old('firestore_produk_id') }}" min="1">
                        <div class="form-text">ID produk yang sama di aplikasi mobile. Bila diisi, stok barang ini otomatis berkurang saat pesanan mobile masuk dan kembali saat pembeli membatalkan.</div>
                        @error('firestore_produk_id')
                        <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- 🔥 STOK AWAL -->
                    <div class="mb-4">
                        <label class="form-label">Stok Awal *</label>
                        <input type="number" name="stok"
                               class="form-control @error('stok') is-invalid @enderror"
                               value="{{ old('stok', 0) }}" min="0" required>
                        @error('stok')
                        <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        <small class="text-muted d-block mt-1">Stok awal sebelum transaksi</small>
                    </div>

                    <div class="mb-4">
                        <label class="form-label">Gambar Produk (Opsional)</label>
                        <input type="file" name="gambar" accept="image/*"
                               class="form-control @error('gambar') is-invalid @enderror">
                        @error('gambar')
                        <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        <small class="text-muted d-block mt-1">Format JPG, PNG, atau WebP. Maksimal 2 MB.</small>
                    </div>

                    <div class="d-flex flex-wrap justify-content-between gap-2 pt-2">
                        <a href="{{ route('barang.index') }}" class="btn btn-outline-secondary">
                            <i class="fas fa-arrow-left me-1"></i> Kembali
                        </a>
                        <button class="btn btn-primary px-4">
                            <i class="fas fa-save me-1"></i> Simpan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
