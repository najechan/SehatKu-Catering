@use('App\Support\Angka')

<x-layouts.guest :title="$menu->nama">
    <nav class="text-sm text-slate-500" aria-label="Breadcrumb">
        <a href="{{ route('menu.index') }}" class="hover:underline">Menu</a>
        <span aria-hidden="true">/</span>
        <span class="text-slate-700">{{ $menu->nama }}</span>
    </nav>

    <div class="mt-4 grid gap-8 md:grid-cols-2">
        {{-- Foto --}}
        <div>
            <img id="foto-utama" src="{{ $menu->foto_url }}" alt="{{ $menu->nama }}"
                 class="aspect-[4/3] w-full rounded-lg border border-slate-200 object-cover">

            @if ($menu->foto->isNotEmpty())
                <ul class="mt-3 grid grid-cols-4 gap-2">
                    <li>
                        <button type="button" data-galeri-thumb
                                data-src="{{ $menu->foto_url }}" data-alt="{{ $menu->nama }}"
                                class="block w-full overflow-hidden rounded-md border border-slate-200 hover:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-600">
                            <img src="{{ $menu->foto_url }}" alt="Foto utama {{ $menu->nama }}"
                                 class="aspect-square w-full object-cover">
                        </button>
                    </li>
                    @foreach ($menu->foto as $foto)
                        <li>
                            <button type="button" data-galeri-thumb
                                    data-src="{{ $foto->url }}" data-alt="{{ $menu->nama }} (foto {{ $loop->iteration }})"
                                    class="block w-full overflow-hidden rounded-md border border-slate-200 hover:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-600">
                                <img src="{{ $foto->url }}" alt="Foto {{ $loop->iteration }} {{ $menu->nama }}"
                                     class="aspect-square w-full object-cover">
                            </button>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>

        {{-- Informasi --}}
        <div>
            <div class="flex flex-wrap items-center gap-2">
                <span class="rounded-full bg-amber-100 px-3 py-1 text-xs font-medium text-amber-800">
                    {{ $menu->kalori }} kkal
                </span>
                @if ($menu->kategori)
                    <span class="rounded-full bg-brand-600 px-3 py-1 text-xs font-medium text-white">
                        {{ $menu->kategori->nama }}
                    </span>
                @endif
            </div>

            <h1 class="mt-3 text-3xl font-bold text-slate-900">{{ $menu->nama }}</h1>
            <p class="mt-2 text-2xl font-semibold text-brand-700">{{ $menu->harga_rupiah }}</p>

            @if ($menu->deskripsi)
                <p class="mt-4 text-slate-600">{{ $menu->deskripsi }}</p>
            @endif

            <dl class="mt-6 grid grid-cols-3 gap-3 text-center">
                <div class="rounded-lg border border-slate-200 p-3">
                    <dt class="text-xs text-slate-500">Protein</dt>
                    <dd class="mt-1 text-lg font-semibold">{{ Angka::ringkas($menu->protein) }} g</dd>
                </div>
                <div class="rounded-lg border border-slate-200 p-3">
                    <dt class="text-xs text-slate-500">Karbohidrat</dt>
                    <dd class="mt-1 text-lg font-semibold">{{ Angka::ringkas($menu->karbohidrat) }} g</dd>
                </div>
                <div class="rounded-lg border border-slate-200 p-3">
                    <dt class="text-xs text-slate-500">Lemak</dt>
                    <dd class="mt-1 text-lg font-semibold">{{ Angka::ringkas($menu->lemak) }} g</dd>
                </div>
            </dl>

            @if (Route::has('keranjang.tambah'))
                <form method="POST" action="{{ route('keranjang.tambah') }}" class="mt-6">
                    @csrf
                    <input type="hidden" name="menu_id" value="{{ $menu->id }}">

                    <label for="jumlah" class="block text-sm font-medium text-slate-700">Jumlah</label>
                    <div data-stepper-group class="mt-1 inline-flex items-center rounded-md border border-slate-300">
                        <button type="button" data-stepper="-1" aria-label="Kurangi jumlah"
                                class="px-3 py-2 hover:bg-slate-50">&minus;</button>
                        <input id="jumlah" type="number" name="jumlah" value="1" min="1"
                               max="{{ config('sehatku.maks_porsi_per_menu') }}"
                               class="w-14 border-x border-slate-300 py-2 text-center focus:outline-none">
                        <button type="button" data-stepper="1" aria-label="Tambah jumlah"
                                class="px-3 py-2 hover:bg-slate-50">+</button>
                    </div>

                    <div class="mt-4 flex flex-wrap gap-3">
                        <button type="submit"
                                class="rounded-md bg-aksen-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-aksen-700">
                            + Keranjang
                        </button>
                        <a href="{{ route('menu.index') }}"
                           class="rounded-md border border-slate-300 px-5 py-2.5 text-sm font-semibold hover:bg-slate-50">
                            Kembali ke menu
                        </a>
                    </div>
                </form>
            @else
                <a href="{{ route('menu.index') }}"
                   class="mt-6 inline-block rounded-md border border-slate-300 px-5 py-2.5 text-sm font-semibold hover:bg-slate-50">
                    Kembali ke menu
                </a>
            @endif
        </div>
    </div>
</x-layouts.guest>