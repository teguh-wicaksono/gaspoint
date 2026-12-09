@extends('layouts.app')

@section('title', 'Edit Pengguna')
@section('breadcrumb', 'Edit Pengguna')

@section('content')
<div class="row">
    <div class="col-12 col-lg-8 mx-auto">
        <div class="card shadow-sm">
            <div class="card-header py-3">
                <h1 class="h5 fw-bold mb-0"><i class="fas fa-user-edit me-2 text-primary"></i>Edit Pengguna</h1>
            </div>
            <div class="card-body p-4">
                <form action="{{ route('pengguna.update', $user) }}" method="POST">
                    @csrf
                    @method('PUT')
                    @include('pengguna._form')

                    <div class="d-flex flex-wrap justify-content-between gap-2 pt-2">
                        <a href="{{ route('pengguna.index') }}" class="btn btn-outline-secondary">
                            <i class="fas fa-arrow-left me-1"></i> Kembali
                        </a>
                        <button type="submit" class="btn btn-primary px-4">
                            <i class="fas fa-save me-1"></i> Update
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
