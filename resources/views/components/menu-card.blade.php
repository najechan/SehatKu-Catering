@props(['menu', 'keranjang' => false])

<article class="flex flex-col overflow-hidden rounded-lg border border-slate-200 bg-white">
    <img src="{{ $menu->foto_url }}" alt="{{ $menu->nama }}" loading="lazy"
         class="aspect-[4/3] w-full object-cover">

    <div class="flex flex-1 flex-col gap-3 p-4">
        <div>
            <p class="text-xs uppercase tracking-wide text-slate-500">{{ $menu->kategori?->nama }}</p>
            <h3 class="font-semibold text-slate-900">{{ $menu->nama }}</h3>
        </div>

        <div class="flex items-center justify-between text-sm">
            <span class="rounded-full bg-amber-100 px-2 py-0.5 text-xs font-medium text-amber-800">
                {{ $menu->kalori }} kkal
            </span>
            <span class="font-semibold text-brand-700">{{ $menu->harga_rupiah }}</span>
        </div>

        <div class="mt-auto flex flex-col gap-2">
            @if (Route::has('menu.show'))
                <a href="{{ route('menu.show', $menu) }}"
                   class="block rounded-md border border-slate-300 px-3 py-2 text-center text-sm font-medium hover:bg-slate-50">
                    Lihat detail
                </a>
            @endif

            @if ($keranjang && Route::has('keranjang.tambah'))
                <form method="POST" action="{{ route('keranjang.tambah') }}">
                    @csrf
                    <input type="hidden" name="menu_id" value="{{ $menu->id }}">
                    <input type="hidden" name="jumlah" value="1">
                    <button type="submit"
                            class="w-full rounded-md bg-aksen-600 px-3 py-2 text-sm font-semibold text-white hover:bg-aksen-700">
                        + Keranjang
                    </button>
                </form>
            @endif
        </div>
    </div>
</article>