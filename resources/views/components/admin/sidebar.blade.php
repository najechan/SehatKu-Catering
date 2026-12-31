@php
    // Tautan hanya tampil jika rutenya sudah ada, supaya setiap commit tetap bisa dijalankan.
    $tautan = [
        ['rute' => 'admin.dashboard', 'pola' => 'admin.dashboard', 'label' => 'Dashboard'],
        ['rute' => 'admin.kategori.index', 'pola' => 'admin.kategori.*', 'label' => 'Kategori'],
        ['rute' => 'admin.menu.index', 'pola' => 'admin.menu.*', 'label' => 'Menu'],
        ['rute' => 'admin.pesanan.index', 'pola' => 'admin.pesanan.*', 'label' => 'Pesanan'],
    ];
@endphp
<nav aria-label="Navigasi admin" class="flex flex-1 flex-col px-3 py-4">
    <ul class="space-y-1">
        @foreach ($tautan as $item)
            @if (Route::has($item['rute']))
                @php $aktif = request()->routeIs($item['pola']); @endphp
                <li>
                    <a href="{{ route($item['rute']) }}"
                       @if ($aktif) aria-current="page" @endif
                       @class([
                           'block rounded-md px-3 py-2 text-sm',
                           'bg-brand-700 font-semibold text-white' => $aktif,
                           'text-white/90 hover:bg-brand-700/60 hover:text-white' => ! $aktif,
                       ])>{{ $item['label'] }}</a>
                </li>
            @endif
        @endforeach
    </ul>

    <div class="mt-auto border-t border-white/20 pt-4">
        <p class="px-3 text-xs text-white/70">Masuk sebagai</p>
        <p class="truncate px-3 text-sm font-medium text-white">{{ auth()->user()?->name }}</p>

        <form method="POST" action="{{ route('admin.logout') }}" class="mt-3">
            @csrf
            <button type="submit"
                    class="block w-full rounded-md px-3 py-2 text-left text-sm text-white/90 hover:bg-brand-700/60 hover:text-white">
                Keluar
            </button>
        </form>
    </div>
</nav>