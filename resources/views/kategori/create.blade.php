@extends('layouts.app')

@section('title', 'Tambah Kategori')

@section('content')
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-slate-900">Tambah Kategori</h1>
        <p class="mt-1 text-sm text-slate-600">Buat kelompok baru untuk barang inventaris.</p>
    </div>

    <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
        @include('kategori._form', [
            'action' => route('kategori.store'),
            'method' => 'POST',
            'submitLabel' => 'Simpan Kategori',
        ])
    </div>
@endsection
