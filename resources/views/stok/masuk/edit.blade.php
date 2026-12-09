@extends('layouts.app')

@section('title','Edit Stok Masuk')

@section('content')
<div class="row">
    <div class="col-12 col-lg-8 mx-auto">
        <div class="card shadow-sm">
            <div class="card-header py-3">
                <h1 class="h5 fw-bold mb-0"><i class="fas fa-edit me-2 text-primary"></i>Edit Stok Masuk</h1>
            </div>
            <div class="card-body p-4">
                <form>
                    <div class="mb-4">
                        <label class="form-label">Barang</label>
                        <select class="form-select">
                            @foreach($barangs as $barang)
                            <option {{ $stokMasuk->id_barang == $barang->id_barang ? 'selected' : '' }}>
                                {{ $barang->nama_barang }}
                            </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-4">
                        <label class="form-label">Jumlah</label>
                        <input type="number" class="form-control" value="{{ $stokMasuk->jumlah }}">
                    </div>
                    <div class="d-flex flex-wrap justify-content-between gap-2 pt-2">
                        <a href="{{ route('stok.masuk.index') }}" class="btn btn-outline-secondary">
                            <i class="fas fa-arrow-left me-1"></i> Kembali
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
