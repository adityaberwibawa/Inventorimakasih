@extends('layouts.app')

@section('title', 'Edit Kategori')

@section('content')
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-slate-900">Edit Kategori</h1>
        <p class="mt-1 text-sm text-slate-500">Perbarui nama atau deskripsi kategori.</p>
    </div>

    <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
        @include('kategori._form', [
            'action' => route('kategori.update', $kategori),
            'method' => 'PUT',
            'submitLabel' => 'Simpan Perubahan',
        ])
    </div>
@endsection
