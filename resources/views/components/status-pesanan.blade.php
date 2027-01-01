@use('App\Models\Pesanan')

@props(['status'])

@php
    $warna = match ($status) {
        Pesanan::MENUNGGU_PEMBAYARAN => 'bg-amber-100 text-amber-800',
        Pesanan::DIPROSES => 'bg-sky-100 text-sky-800',
        Pesanan::DIANTAR => 'bg-violet-100 text-violet-800',
        Pesanan::SELESAI => 'bg-brand-100 text-brand-700',
        Pesanan::DIBATALKAN => 'bg-aksen-50 text-aksen-700',
        default => 'bg-slate-100 text-slate-700',
    };
@endphp

<span {{ $attributes->class(['inline-block rounded-full px-2.5 py-0.5 text-xs font-medium', $warna]) }}>
    {{ Pesanan::DAFTAR_STATUS[$status] ?? $status }}
</span>