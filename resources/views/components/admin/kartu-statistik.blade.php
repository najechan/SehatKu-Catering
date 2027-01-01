@props(['label', 'nilai', 'href', 'warna' => 'bg-slate-50', 'keterangan' => null])

<a href="{{ $href }}"
   {{ $attributes->class(['block rounded-lg p-4 transition hover:ring-2 hover:ring-brand-600/40', $warna]) }}>
    <p class="text-sm text-slate-600">{{ $label }}</p>
    <p class="mt-1 text-3xl font-bold text-slate-900">{{ $nilai }}</p>

    @if ($keterangan)
        <p class="mt-1 text-xs text-slate-500">{{ $keterangan }}</p>
    @endif
</a>