@extends('layouts.app')

@section('title','Tambah Stok Masuk')

@section('content')
<div class="row">
    <div class="col-12 col-lg-8 mx-auto">
        <div class="card shadow-sm">
            <div class="card-header py-3">
                <h1 class="h5 fw-bold mb-0"><i class="fas fa-arrow-down me-2 text-success"></i>Tambah Stok Masuk</h1>
            </div>
            <div class="card-body p-4">
                <form method="POST" action="{{ route('stok.masuk.store') }}">
                    @csrf
                    <div class="mb-4">
                        <label class="form-label">Barang</label>
                        <select name="id_barang" class="form-select" required>
                            @foreach($barangs as $barang)
                            <option value="{{ $barang->id_barang }}">
                                {{ $barang->nama_barang }} ({{ ucfirst($barang->jenis) }})
                            </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-4">
                        <label class="form-label">Jumlah</label>
                        <input type="number" name="jumlah" class="form-control" required>
                    </div>

                    <div class="mb-4">
                        <label class="form-label">Tanggal</label>
                        <input type="date" name="tanggal" class="form-control" required>
                    </div>

                    <div class="d-flex flex-wrap justify-content-between gap-2 pt-2">
                        <a href="{{ route('stok.masuk.index') }}" class="btn btn-outline-secondary">
                            <i class="fas fa-arrow-left me-1"></i> Batal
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
