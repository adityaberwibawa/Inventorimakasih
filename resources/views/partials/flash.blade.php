@php
    $styles = [
        'success' => 'border-emerald-200 bg-emerald-50 text-emerald-800',
        'error' => 'border-rose-200 bg-rose-50 text-rose-800',
        'warning' => 'border-amber-200 bg-amber-50 text-amber-800',
        'info' => 'border-sky-200 bg-sky-50 text-sky-800',
    ];
@endphp

@foreach ($styles as $type => $style)
    @if (session()->has($type))
        <div class="mb-4 flex items-start justify-between gap-4 rounded-xl border px-4 py-3 text-sm shadow-sm {{ $style }}" data-flash role="alert">
            <span>{{ session($type) }}</span>
            <button type="button" class="shrink-0 text-lg leading-none opacity-60 transition hover:opacity-100" data-flash-close aria-label="Tutup pesan">
                &times;
            </button>
        </div>
    @endif
@endforeach
