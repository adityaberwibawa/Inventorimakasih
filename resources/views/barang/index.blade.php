@extends('layouts.app')

@section('title', 'Daftar Barang')

@section('content')
    @php
        $hasFilter = $filters['q'] !== ''
            || $filters['kategori'] !== null
            || $filters['status'] !== ''
            || $filters['sort'] !== 'created_at'
            || $filters['dir'] !== 'DESC';

        $exportUrl = route('barang.export', array_filter($filters, fn ($value) => $value !== '' && $value !== null));
        $restockUrl = route('barang.index', ['status' => 'restock']);
        $startNumber = ($barang->currentPage() - 1) * $barang->perPage() + 1;
        $endNumber = $startNumber + $barang->count() - 1;
    @endphp

    <div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Daftar Barang</h1>
            <p class="mt-1 text-sm text-slate-600">Pantau stok, nilai inventaris, dan barang yang perlu di-restock.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ $exportUrl }}"
               class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50">
                Export CSV
            </a>
            <a href="{{ route('barang.create') }}"
               class="inline-flex items-center justify-center rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">
                + Tambah Barang
            </a>
        </div>
    </div>

    <div class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Total Barang</p>
            <p class="mt-2 text-2xl font-bold text-slate-900">{{ $stats['total_barang'] }}</p>
            <p class="mt-1 text-xs text-slate-500">Item terdaftar</p>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Total Kategori</p>
            <p class="mt-2 text-2xl font-bold text-slate-900">{{ $stats['total_kategori'] }}</p>
            <p class="mt-1 text-xs text-slate-500">Kategori aktif</p>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Nilai Stok</p>
            <p class="mt-2 text-2xl font-bold text-slate-900">{{ rupiah($stats['nilai_stok']) }}</p>
            <p class="mt-1 text-xs text-slate-500">Stok &times; harga</p>
        </div>
        <a href="{{ $restockUrl }}"
           class="rounded-xl border border-amber-200 bg-amber-50 p-5 shadow-sm transition hover:border-amber-300 hover:bg-amber-100">
            <p class="text-xs font-semibold uppercase tracking-wide text-amber-700">Perlu Restock</p>
            <p class="mt-2 text-2xl font-bold text-amber-900">{{ $stats['perlu_restock'] }}</p>
            <p class="mt-1 text-xs text-amber-700">Stok &le; {{ $lowStockThreshold }}</p>
        </a>
    </div>

    @if ($stats['perlu_restock'] > 0)
        <div class="mb-6 flex flex-col gap-3 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800 sm:flex-row sm:items-center sm:justify-between">
            <p>
                <span class="font-semibold">{{ $stats['perlu_restock'] }} barang</span>
                memiliki stok menipis atau habis.
            </p>
            <a href="{{ $restockUrl }}" class="font-semibold underline underline-offset-2">Lihat barang</a>
        </div>
    @endif

    <form action="{{ route('barang.index') }}" method="get" class="mb-5 rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
        <div class="grid gap-3 lg:grid-cols-12">
            <div class="lg:col-span-4">
                <label for="q" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">Cari barang</label>
                <input
                    type="search"
                    id="q"
                    name="q"
                    value="{{ $filters['q'] }}"
                    placeholder="Nama, deskripsi, atau kategori..."
                    class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm shadow-sm outline-none transition placeholder:text-slate-500 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100"
                >
            </div>

            <div class="lg:col-span-3">
                <label for="kategori" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">Kategori</label>
                <select
                    id="kategori"
                    name="kategori"
                    data-auto-submit
                    class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm shadow-sm outline-none transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100"
                >
                    <option value="">Semua kategori</option>
                    @foreach ($kategori as $item)
                        <option value="{{ $item->id }}" @selected($filters['kategori'] === $item->id)>
                            {{ $item->nama }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="lg:col-span-2">
                <label for="status" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">Status stok</label>
                <select
                    id="status"
                    name="status"
                    data-auto-submit
                    class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm shadow-sm outline-none transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100"
                >
                    <option value="">Semua status</option>
                    <option value="habis" @selected($filters['status'] === 'habis')>Habis (0)</option>
                    <option value="menipis" @selected($filters['status'] === 'menipis')>Menipis (1&ndash;{{ $lowStockThreshold }})</option>
                    <option value="aman" @selected($filters['status'] === 'aman')>Aman (&gt; {{ $lowStockThreshold }})</option>
                    <option value="restock" @selected($filters['status'] === 'restock')>Perlu restock (&le; {{ $lowStockThreshold }})</option>
                </select>
            </div>

            <div class="lg:col-span-2">
                <label for="sort" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">Urutkan</label>
                <select
                    id="sort"
                    name="sort"
                    data-auto-submit
                    class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm shadow-sm outline-none transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100"
                >
                    <option value="created_at" @selected($filters['sort'] === 'created_at')>Terbaru</option>
                    <option value="nama" @selected($filters['sort'] === 'nama')>Nama</option>
                    <option value="stok" @selected($filters['sort'] === 'stok')>Stok</option>
                    <option value="harga" @selected($filters['sort'] === 'harga')>Harga</option>
                </select>
            </div>

            <div class="lg:col-span-1">
                <label for="dir" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">Arah</label>
                <select
                    id="dir"
                    name="dir"
                    data-auto-submit
                    class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm shadow-sm outline-none transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100"
                >
                    <option value="DESC" @selected($filters['dir'] === 'DESC')>Turun</option>
                    <option value="ASC" @selected($filters['dir'] === 'ASC')>Naik</option>
                </select>
            </div>
        </div>

        <div class="mt-3 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <p class="text-xs text-slate-500">
                @if ($barang->total() === 0)
                    Tidak ada barang yang cocok.
                @else
                    Menampilkan {{ $startNumber }}&ndash;{{ $endNumber }} dari {{ $barang->total() }} barang.
                @endif
            </p>
            <div class="flex gap-2">
                @if ($hasFilter)
                    <a href="{{ route('barang.index') }}"
                       class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                        Reset
                    </a>
                @endif
                <button type="submit"
                        class="inline-flex items-center justify-center rounded-lg bg-slate-800 px-4 py-2 text-sm font-semibold text-white transition hover:bg-slate-900">
                    Terapkan
                </button>
            </div>
        </div>
    </form>

    @if ($barang->isEmpty())
        <div class="rounded-xl border border-dashed border-slate-300 bg-white px-6 py-14 text-center shadow-sm">
            <p class="text-base font-semibold text-slate-800">
                {{ $hasFilter ? 'Tidak ada barang yang cocok.' : 'Belum ada barang.' }}
            </p>
            <p class="mt-1 text-sm text-slate-500">
                {{ $hasFilter
                    ? 'Coba ubah kata kunci atau reset filter untuk melihat semua barang.'
                    : 'Tambahkan barang pertama untuk mulai mengelola inventaris.' }}
            </p>
            <div class="mt-5 flex justify-center gap-2">
                @if ($hasFilter)
                    <a href="{{ route('barang.index') }}"
                       class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                        Reset filter
                    </a>
                @else
                    <a href="{{ route('barang.create') }}"
                       class="inline-flex items-center justify-center rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-indigo-700">
                        + Tambah Barang
                    </a>
                @endif
            </div>
        </div>
    @else
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="hidden overflow-x-auto md:block">
                <table class="w-full min-w-[900px] divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                        <tr>
                            <th scope="col" class="px-4 py-3">No</th>
                            <th scope="col" class="px-4 py-3">Kode</th>
                            <th scope="col" class="px-4 py-3">Foto</th>
                            <th scope="col" class="px-4 py-3">Barang</th>
                            <th scope="col" class="px-4 py-3">Kategori</th>
                            <th scope="col" class="px-4 py-3">Stok</th>
                            <th scope="col" class="px-4 py-3">Harga</th>
                            <th scope="col" class="px-4 py-3">Nilai</th>
                            <th scope="col" class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($barang as $index => $item)
                            <tr class="align-top transition hover:bg-slate-50">
                                <td class="px-4 py-4 text-slate-500">{{ $startNumber + $index }}</td>
                                <td class="px-4 py-4">
                                    <span class="rounded-md bg-slate-100 px-2 py-1 font-mono text-xs font-semibold text-slate-600">
                                        {{ $item->kode }}
                                    </span>
                                </td>
                                <td class="px-4 py-4">
                                    <x-barang-photo :barang="$item" />
                                </td>
                                <td class="px-4 py-4">
                                    <p class="font-semibold text-slate-900">{{ $item->nama }}</p>
                                    @if (filled($item->deskripsi))
                                        <p class="mt-1 max-w-xs truncate text-xs text-slate-500" title="{{ $item->deskripsi }}">
                                            {{ $item->deskripsi }}
                                        </p>
                                    @endif
                                </td>
                                <td class="px-4 py-4 text-slate-600">{{ $item->kategori->nama }}</td>
                                <td class="px-4 py-4">
                                    <x-stock-badge :stok="$item->stok" :threshold="$lowStockThreshold" />
                                </td>
                                <td class="whitespace-nowrap px-4 py-4 text-slate-600">{{ rupiah($item->harga) }}</td>
                                <td class="whitespace-nowrap px-4 py-4 font-semibold text-slate-800">
                                    {{ rupiah($item->stok * (float) $item->harga) }}
                                </td>
                                <td class="px-4 py-4">
                                    <div class="flex items-center justify-end gap-2">
                                        <a href="{{ route('barang.edit', $item) }}"
                                           class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-700 transition hover:border-indigo-200 hover:bg-indigo-50 hover:text-indigo-700">
                                            Edit
                                        </a>
                                        <form action="{{ route('barang.destroy', $item) }}" method="post"
                                              onsubmit="return confirm('Hapus barang ini? Tindakan ini tidak dapat dibatalkan.');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                    class="rounded-lg border border-rose-200 px-3 py-1.5 text-xs font-semibold text-rose-600 transition hover:bg-rose-50">
                                                Hapus
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="divide-y divide-slate-100 md:hidden">
                @foreach ($barang as $item)
                    <article class="space-y-3 p-4">
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex min-w-0 items-start gap-3">
                                <x-barang-photo :barang="$item" />
                                <div class="min-w-0">
                                    <p class="font-mono text-[11px] font-semibold text-slate-500">
                                        {{ $item->kode }}
                                    </p>
                                    <h2 class="mt-0.5 truncate font-semibold text-slate-900">{{ $item->nama }}</h2>
                                    <p class="mt-0.5 text-xs text-slate-500">{{ $item->kategori->nama }}</p>
                                </div>
                            </div>
                            <x-stock-badge :stok="$item->stok" :threshold="$lowStockThreshold" class="shrink-0" />
                        </div>

                        @if (filled($item->deskripsi))
                            <p class="line-clamp-2 text-xs text-slate-500">{{ $item->deskripsi }}</p>
                        @endif

                        <dl class="grid grid-cols-2 gap-2 rounded-lg bg-slate-50 px-3 py-2 text-xs">
                            <div>
                                <dt class="text-slate-500">Harga</dt>
                                <dd class="mt-0.5 font-semibold text-slate-700">{{ rupiah($item->harga) }}</dd>
                            </div>
                            <div>
                                <dt class="text-slate-500">Nilai stok</dt>
                                <dd class="mt-0.5 font-semibold text-slate-700">{{ rupiah($item->stok * (float) $item->harga) }}</dd>
                            </div>
                        </dl>

                        <div class="flex gap-2">
                            <a href="{{ route('barang.edit', $item) }}"
                               class="inline-flex flex-1 items-center justify-center rounded-lg border border-slate-200 px-3 py-2 text-xs font-semibold text-slate-700 transition hover:border-indigo-200 hover:bg-indigo-50 hover:text-indigo-700">
                                Edit
                            </a>
                            <form action="{{ route('barang.destroy', $item) }}" method="post" class="flex-1"
                                  onsubmit="return confirm('Hapus barang ini? Tindakan ini tidak dapat dibatalkan.');">
                                @csrf
                                @method('DELETE')
                                <button type="submit"
                                        class="w-full rounded-lg border border-rose-200 px-3 py-2 text-xs font-semibold text-rose-600 transition hover:bg-rose-50">
                                    Hapus
                                </button>
                            </form>
                        </div>
                    </article>
                @endforeach
            </div>
        </div>

        @if ($barang->lastPage() > 1)
            <nav class="mt-4 flex flex-col items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm shadow-sm sm:flex-row"
                 aria-label="Navigasi halaman">
                <p class="text-slate-500">
                    Halaman <span class="font-semibold text-slate-800">{{ $barang->currentPage() }}</span>
                    dari {{ $barang->lastPage() }}
                </p>

                <div class="flex flex-wrap items-center gap-1">
                    @if ($barang->currentPage() > 1)
                        <a href="{{ $barang->previousPageUrl() }}"
                           class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-600 transition hover:bg-slate-50">
                            Sebelumnya
                        </a>
                    @endif

                    @php
                        $startPage = max(1, $barang->currentPage() - 2);
                        $endPage = min($barang->lastPage(), $barang->currentPage() + 2);
                    @endphp

                    @for ($page = $startPage; $page <= $endPage; $page++)
                        <a href="{{ $barang->url($page) }}"
                           class="inline-flex h-8 min-w-8 items-center justify-center rounded-lg border px-2 text-xs font-semibold transition {{ $page === $barang->currentPage() ? 'border-indigo-600 bg-indigo-600 text-white' : 'border-slate-200 text-slate-600 hover:bg-slate-50' }}"
                           @if ($page === $barang->currentPage()) aria-current="page" @endif>
                            {{ $page }}
                        </a>
                    @endfor

                    @if ($barang->currentPage() < $barang->lastPage())
                        <a href="{{ $barang->nextPageUrl() }}"
                           class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-600 transition hover:bg-slate-50">
                            Berikutnya
                        </a>
                    @endif
                </div>
            </nav>
        @endif
    @endif
@endsection
