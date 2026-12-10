@extends('layouts.app')

@section('title', 'Edit Barang')

@section('content')
    <div class="mb-6">
        <a href="{{ route('barang.index') }}" class="text-sm font-medium text-indigo-600 transition hover:text-indigo-800">
            &larr; Kembali ke daftar barang
        </a>
        <h1 class="mt-2 text-2xl font-bold text-slate-900">Edit Barang</h1>
        <p class="mt-1 text-sm text-slate-600">Perbarui data barang atau stok.</p>
    </div>

    <div class="max-w-3xl rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
        <p class="mb-5 rounded-lg bg-slate-50 px-4 py-3 text-sm text-slate-600">
            Kode
            <span class="font-mono font-semibold text-slate-800">{{ $barang->kode }}</span>
            &middot; Dibuat pada {{ $barang->created_at?->format('d/m/Y H:i') }}
        </p>

        @include('barang._form', [
            'action' => route('barang.update', $barang),
            'method' => 'PUT',
            'submitLabel' => 'Simpan Perubahan',
        ])
    </div>
@endsection
