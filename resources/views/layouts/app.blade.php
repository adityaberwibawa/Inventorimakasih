<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Inventorimakasih') &middot; Inventorimakasih</title>
    <link rel="stylesheet" href="{{ asset('assets/css/tailwind.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/style.css') }}">
</head>
<body class="min-h-screen bg-slate-100 text-slate-800 antialiased">
    <header class="border-b border-slate-200 bg-white shadow-sm">
        <div class="mx-auto flex max-w-6xl flex-col gap-3 px-4 py-4 sm:flex-row sm:items-center sm:justify-between">
            <a href="{{ route('barang.index') }}" class="flex items-center gap-3">
                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-indigo-600 text-lg font-bold text-white shadow-sm">
                    I
                </span>
                <span>
                    <span class="block text-base font-bold leading-tight text-slate-900">Inventorimakasih</span>
                    <span class="block text-xs text-slate-500">Sistem Manajemen Inventaris</span>
                </span>
            </a>

            <nav class="flex flex-wrap items-center gap-1 text-sm font-medium" aria-label="Navigasi utama">
                <a href="{{ route('barang.index') }}"
                   class="rounded-lg px-3 py-2 transition {{ request()->routeIs('barang.*') ? 'bg-indigo-50 text-indigo-700' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                    Barang
                </a>
                <a href="{{ route('kategori.index') }}"
                   class="rounded-lg px-3 py-2 transition {{ request()->routeIs('kategori.*') ? 'bg-indigo-50 text-indigo-700' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                    Kategori
                </a>
            </nav>

            <div class="flex items-center gap-3 text-sm">
                <span class="hidden text-slate-500 sm:inline">{{ auth()->user()?->email }}</span>
                <form action="{{ route('logout') }}" method="post">
                    @csrf
                    <button type="submit"
                            class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">
                        Keluar
                    </button>
                </form>
            </div>
        </div>
    </header>

    <main class="mx-auto w-full max-w-6xl px-4 py-8">
        @include('partials.flash')

        @yield('content')
    </main>

    <footer class="border-t border-slate-200 bg-white">
        <div class="mx-auto flex max-w-6xl flex-col gap-1 px-4 py-5 text-sm text-slate-500 sm:flex-row sm:items-center sm:justify-between">
            <p>&copy; {{ date('Y') }} Inventorimakasih</p>
            <p>Pemrograman Web &middot; Laravel + JWT</p>
        </div>
    </footer>

    <script src="{{ asset('assets/js/script.js') }}"></script>
</body>
</html>
