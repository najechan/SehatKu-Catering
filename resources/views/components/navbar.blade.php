@php
        $jumlahKeranjang = count(session(\App\Services\Keranjang::KUNCI, []));

    $tautan = [
        ['rute' => 'menu.index', 'pola' => 'menu.*', 'label' => 'Menu'],
        ['rute' => 'kalkulator.index', 'pola' => 'kalkulator.*', 'label' => 'Kalkulator kalori'],
        ['rute' => 'pesanan.cek', 'pola' => 'pesanan.*', 'label' => 'Cek pesanan'],
    ];
@endphp
<header class="border-b border-slate-200 bg-white">
    <nav class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-3 px-4 py-3">
        <a href="{{ route('beranda') }}" class="flex items-center gap-2 font-semibold text-brand-700">
            <span class="inline-block h-6 w-6 rounded-full bg-brand-600"></span>
            {{ config('app.name') }}
        </a>

        <ul class="flex flex-wrap items-center gap-1 text-sm">
            @foreach ($tautan as $item)
                @if (Route::has($item['rute']))
                    <li>
                        <a href="{{ route($item['rute']) }}"
                           @class([
                               'rounded-md px-3 py-2 hover:bg-slate-100',
                               'bg-brand-50 font-semibold text-brand-700' => request()->routeIs($item['pola']),
                           ])>{{ $item['label'] }}</a>
                    </li>
                @endif
            @endforeach

            @if (Route::has('keranjang.index'))
                <li>
                    <a href="{{ route('keranjang.index') }}"
                       class="inline-flex items-center gap-2 rounded-md bg-brand-600 px-3 py-2 font-medium text-white hover:bg-brand-700">
                        Keranjang
                        <span class="rounded-full bg-white px-2 text-xs font-semibold text-brand-700">{{ $jumlahKeranjang }}</span>
                    </a>
                </li>
            @endif
        </ul>
    </nav>
</header>