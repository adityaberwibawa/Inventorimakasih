@extends('layouts.guest')

@section('title', 'Masuk')

@section('content')
    <div class="mb-6 flex items-center justify-center gap-3">
        <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-indigo-600 text-lg font-bold text-white shadow-sm">I</span>
        <div>
            <p class="text-lg font-bold leading-tight text-slate-900">Inventorimakasih</p>
            <p class="text-xs text-slate-600">Sistem Manajemen Inventaris</p>
        </div>
    </div>

    <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
        <h1 class="text-xl font-bold text-slate-900">Masuk ke akun Anda</h1>
        <p class="mt-1 text-sm text-slate-500">Gunakan email dan password yang terdaftar.</p>

        @if ($errors->any())
            <div class="mt-4 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800" role="alert">
                {{ $errors->first() }}
            </div>
        @endif

        <form action="{{ route('login.store') }}" method="post" class="mt-6 space-y-5">
            @csrf

            <div>
                <label for="email" class="mb-1.5 block text-sm font-semibold text-slate-700">Email</label>
                <input
                    type="email"
                    id="email"
                    name="email"
                    value="{{ old('email') }}"
                    required
                    autofocus
                    autocomplete="email"
                    class="w-full rounded-lg border px-3.5 py-2.5 text-sm shadow-sm outline-none transition focus:ring-2 {{ $errors->has('email') ? 'border-rose-400 focus:border-rose-500 focus:ring-rose-100' : 'border-slate-300 focus:border-indigo-500 focus:ring-indigo-100' }}"
                    @if ($errors->has('email')) aria-invalid="true" aria-describedby="email-error" @endif
                >
                @error('email')
                    <p id="email-error" class="mt-1.5 text-sm text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password" class="mb-1.5 block text-sm font-semibold text-slate-700">Password</label>
                <input
                    type="password"
                    id="password"
                    name="password"
                    required
                    autocomplete="current-password"
                    class="w-full rounded-lg border px-3.5 py-2.5 text-sm shadow-sm outline-none transition focus:ring-2 {{ $errors->has('password') ? 'border-rose-400 focus:border-rose-500 focus:ring-rose-100' : 'border-slate-300 focus:border-indigo-500 focus:ring-indigo-100' }}"
                    @if ($errors->has('password')) aria-invalid="true" aria-describedby="password-error" @endif
                >
                @error('password')
                    <p id="password-error" class="mt-1.5 text-sm text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <button type="submit"
                    class="inline-flex w-full items-center justify-center rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">
                Masuk
            </button>
        </form>
    </div>
@endsection
