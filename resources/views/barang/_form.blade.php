@php
    $tanpaKategori = $kategori->isEmpty();
@endphp

@if ($tanpaKategori)
    <div class="mb-5 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
        Belum ada kategori.
        <a href="{{ route('kategori.create') }}" class="font-semibold underline underline-offset-2">Tambahkan kategori</a>
        terlebih dahulu sebelum membuat barang.
    </div>
@endif

<form action="{{ $action }}" method="post" enctype="multipart/form-data" class="space-y-5" novalidate data-submit-loading>
    @csrf
    @if ($method !== 'POST')
        @method($method)
    @endif

    <div>
        <label for="nama" class="mb-1.5 block text-sm font-semibold text-slate-700">
            Nama Barang <span class="text-rose-500" aria-hidden="true">*</span>
        </label>
        <input
            type="text"
            id="nama"
            name="nama"
            value="{{ old('nama', $barang->nama) }}"
            maxlength="150"
            required
            autofocus
            class="w-full rounded-lg border px-3.5 py-2.5 text-sm shadow-sm outline-none transition focus:ring-2 {{ $errors->has('nama') ? 'border-rose-400 focus:border-rose-500 focus:ring-rose-100' : 'border-slate-300 focus:border-indigo-500 focus:ring-indigo-100' }}"
            @if ($errors->has('nama')) aria-invalid="true" aria-describedby="nama-error" @endif
        >
        @error('nama')
            <p id="nama-error" class="mt-1.5 text-sm text-rose-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="kategori_id" class="mb-1.5 block text-sm font-semibold text-slate-700">
            Kategori <span class="text-rose-500" aria-hidden="true">*</span>
        </label>
        <select
            id="kategori_id"
            name="kategori_id"
            required
            class="w-full rounded-lg border bg-white px-3.5 py-2.5 text-sm shadow-sm outline-none transition focus:ring-2 {{ $errors->has('kategori_id') ? 'border-rose-400 focus:border-rose-500 focus:ring-rose-100' : 'border-slate-300 focus:border-indigo-500 focus:ring-indigo-100' }}"
            @if ($tanpaKategori) disabled @endif
            @if ($errors->has('kategori_id')) aria-invalid="true" aria-describedby="kategori-error" @endif
        >
            <option value="">Pilih kategori</option>
            @foreach ($kategori as $item)
                <option value="{{ $item->id }}" @selected((string) old('kategori_id', $barang->kategori_id) === (string) $item->id)>
                    {{ $item->nama }}
                </option>
            @endforeach
        </select>
        @error('kategori_id')
            <p id="kategori-error" class="mt-1.5 text-sm text-rose-600">{{ $message }}</p>
        @enderror
    </div>

    <div class="grid gap-5 sm:grid-cols-2">
        <div>
            <label for="stok" class="mb-1.5 block text-sm font-semibold text-slate-700">
                Stok <span class="text-rose-500" aria-hidden="true">*</span>
            </label>
            <div class="flex items-center gap-2">
                <button type="button"
                        data-stok-minus
                        class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-lg border border-slate-300 bg-white text-lg font-semibold text-slate-600 transition hover:bg-slate-50"
                        aria-label="Kurangi stok">
                    &minus;
                </button>
                <input
                    type="number"
                    id="stok"
                    name="stok"
                    value="{{ old('stok', $barang->stok ?? 0) }}"
                    min="0"
                    max="1000000"
                    step="1"
                    required
                    class="h-11 min-w-0 flex-1 rounded-lg border px-3.5 text-center text-sm shadow-sm outline-none transition focus:ring-2 {{ $errors->has('stok') ? 'border-rose-400 focus:border-rose-500 focus:ring-rose-100' : 'border-slate-300 focus:border-indigo-500 focus:ring-indigo-100' }}"
                    @if ($errors->has('stok')) aria-invalid="true" aria-describedby="stok-error" @endif
                >
                <button type="button"
                        data-stok-plus
                        class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-lg border border-slate-300 bg-white text-lg font-semibold text-slate-600 transition hover:bg-slate-50"
                        aria-label="Tambah stok">
                    +
                </button>
            </div>
            @error('stok')
                <p id="stok-error" class="mt-1.5 text-sm text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="harga" class="mb-1.5 block text-sm font-semibold text-slate-700">
                Harga <span class="text-rose-500" aria-hidden="true">*</span>
            </label>
            <div class="relative">
                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-sm text-slate-500">Rp</span>
                <input
                    type="number"
                    id="harga"
                    name="harga"
                    value="{{ old('harga', $barang->harga ?? 0) }}"
                    min="0"
                    max="9999999999.99"
                    step="0.01"
                    required
                    class="w-full rounded-lg border px-3.5 py-2.5 pl-10 text-sm shadow-sm outline-none transition focus:ring-2 {{ $errors->has('harga') ? 'border-rose-400 focus:border-rose-500 focus:ring-rose-100' : 'border-slate-300 focus:border-indigo-500 focus:ring-indigo-100' }}"
                    @if ($errors->has('harga')) aria-invalid="true" aria-describedby="harga-error" @endif
                >
            </div>
            @error('harga')
                <p id="harga-error" class="mt-1.5 text-sm text-rose-600">{{ $message }}</p>
            @enderror
        </div>
    </div>

    <div>
        <label for="deskripsi" class="mb-1.5 block text-sm font-semibold text-slate-700">
            Deskripsi <span class="font-normal text-slate-500">(opsional)</span>
        </label>
        <textarea
            id="deskripsi"
            name="deskripsi"
            rows="4"
            maxlength="5000"
            data-char-count
            class="w-full rounded-lg border px-3.5 py-2.5 text-sm shadow-sm outline-none transition focus:ring-2 {{ $errors->has('deskripsi') ? 'border-rose-400 focus:border-rose-500 focus:ring-rose-100' : 'border-slate-300 focus:border-indigo-500 focus:ring-indigo-100' }}"
            @if ($errors->has('deskripsi')) aria-invalid="true" aria-describedby="deskripsi-error" @endif
        >{{ old('deskripsi', $barang->deskripsi) }}</textarea>
        <div class="mt-1.5 flex items-center justify-between gap-3">
            @error('deskripsi')
                <p id="deskripsi-error" class="text-sm text-rose-600">{{ $message }}</p>
            @else
                <span></span>
            @enderror
            <p class="text-xs text-slate-500"><span data-char-output>{{ mb_strlen((string) old('deskripsi', $barang->deskripsi)) }}</span>/5000</p>
        </div>
    </div>

    <div>
        <label for="gambar" class="mb-1.5 block text-sm font-semibold text-slate-700">
            Foto <span class="font-normal text-slate-500">(opsional)</span>
        </label>

        @if ($barang->exists && filled($barang->gambar))
            <div class="mb-3 flex items-center gap-3">
                <img src="{{ $barang->gambar_url }}" alt="Foto {{ $barang->nama }}" width="80" height="80"
                     class="h-20 w-20 rounded-lg object-cover">
                <label class="flex items-center gap-2 text-sm text-slate-600">
                    <input type="checkbox" name="hapus_gambar" value="1"
                           class="rounded border-slate-300 text-rose-600 focus:ring-rose-500">
                    Hapus foto saat ini
                </label>
            </div>
        @endif

        <input
            type="file"
            id="gambar"
            name="gambar"
            accept="image/jpeg,image/png,image/webp"
            class="block w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm shadow-sm outline-none transition file:mr-3 file:rounded-md file:border-0 file:bg-slate-100 file:px-3 file:py-1.5 file:text-sm file:font-semibold file:text-slate-700 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100"
            @if ($errors->has('gambar')) aria-invalid="true" aria-describedby="gambar-error" @endif
        >
        <p class="mt-1.5 text-xs text-slate-500">JPG, PNG, atau WEBP. Maksimal 2 MB.</p>
        @error('gambar')
            <p id="gambar-error" class="mt-1.5 text-sm text-rose-600">{{ $message }}</p>
        @enderror
    </div>

    <div class="flex flex-col-reverse gap-3 border-t border-slate-100 pt-5 sm:flex-row sm:justify-end">
        <a href="{{ route('barang.index') }}"
           class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
            Batal
        </a>
        <button type="submit"
                class="inline-flex items-center justify-center rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50"
                @if ($tanpaKategori) disabled @endif>
            {{ $submitLabel }}
        </button>
    </div>
</form>
