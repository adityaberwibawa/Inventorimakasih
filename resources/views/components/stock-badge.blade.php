@props(['stok', 'threshold' => \App\Models\Barang::STOK_MENIPIS])

@php
    if ($stok === 0) {
        $label = 'Habis';
        $class = 'bg-rose-50 text-rose-700 ring-rose-200';
    } elseif ($stok <= $threshold) {
        $label = 'Menipis';
        $class = 'bg-amber-50 text-amber-700 ring-amber-200';
    } else {
        $label = 'Aman';
        $class = 'bg-emerald-50 text-emerald-700 ring-emerald-200';
    }
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset '.$class]) }}>
    <span class="h-1.5 w-1.5 rounded-full bg-current"></span>
    {{ $stok }} &middot; {{ $label }}
</span>
