@props(['barang'])

@if (filled($barang->gambar))
    <a href="{{ $barang->gambar_url }}" target="_blank" rel="noopener" class="shrink-0">
        <img src="{{ $barang->gambar_url }}" alt="Foto {{ $barang->nama }}" width="40" height="40"
             class="h-10 w-10 rounded-lg object-cover" loading="lazy">
    </a>
@else
    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-slate-400" aria-hidden="true">-</span>
@endif
