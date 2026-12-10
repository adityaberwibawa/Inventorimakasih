<form action="{{ $action }}" method="post" class="space-y-5" novalidate>
    @csrf
    @if ($method !== 'POST')
        @method($method)
    @endif

    <div>
        <label for="nama" class="mb-1.5 block text-sm font-semibold text-slate-700">
            Nama Kategori <span class="text-rose-500" aria-hidden="true">*</span>
        </label>
        <input
            type="text"
            id="nama"
            name="nama"
            value="{{ old('nama', $kategori->nama) }}"
            maxlength="100"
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
        <label for="deskripsi" class="mb-1.5 block text-sm font-semibold text-slate-700">
            Deskripsi <span class="font-normal text-slate-400">(opsional)</span>
        </label>
        <textarea
            id="deskripsi"
            name="deskripsi"
            rows="4"
            maxlength="5000"
            class="w-full rounded-lg border px-3.5 py-2.5 text-sm shadow-sm outline-none transition focus:ring-2 {{ $errors->has('deskripsi') ? 'border-rose-400 focus:border-rose-500 focus:ring-rose-100' : 'border-slate-300 focus:border-indigo-500 focus:ring-indigo-100' }}"
            @if ($errors->has('deskripsi')) aria-invalid="true" aria-describedby="deskripsi-error" @endif
        >{{ old('deskripsi', $kategori->deskripsi) }}</textarea>
        @error('deskripsi')
            <p id="deskripsi-error" class="mt-1.5 text-sm text-rose-600">{{ $message }}</p>
        @enderror
    </div>

    <div class="flex flex-col-reverse gap-3 border-t border-slate-100 pt-5 sm:flex-row sm:justify-end">
        <a href="{{ route('kategori.index') }}"
           class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
            Batal
        </a>
        <button type="submit"
                class="inline-flex items-center justify-center rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">
            {{ $submitLabel }}
        </button>
    </div>
</form>
