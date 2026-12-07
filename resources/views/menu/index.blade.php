<x-layouts.guest title="Menu">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">Menu catering sehat</h1>
        <p class="mt-1 text-slate-600">Pilih menu sesuai kebutuhan kalori harian Anda.</p>
    </div>

    {{-- Pencarian --}}
    <form method="GET" action="{{ route('menu.index') }}" class="mt-6 flex flex-wrap gap-2">
        @if ($slug !== '')
            <input type="hidden" name="kategori" value="{{ $slug }}">
        @endif

        <label for="q" class="sr-only">Cari nama menu</label>
        <input id="q" type="search" name="q" value="{{ $kata }}" maxlength="100" placeholder="Cari nama menu"
               class="w-full max-w-xs rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-brand-600 focus:outline-none focus:ring-1 focus:ring-brand-600">
        <button type="submit"
                class="rounded-md bg-brand-600 px-4 py-2 text-sm font-medium text-white hover:bg-brand-700">
            Cari
        </button>
    </form>

    {{-- Filter kategori --}}
    <nav class="mt-4 flex flex-wrap gap-2" aria-label="Filter kategori">
        <a href="{{ route('menu.index', array_filter(['q' => $kata])) }}"
           @class([
               'rounded-full px-4 py-1.5 text-sm',
               'bg-aksen-600 font-medium text-white' => $slug === '',
               'border border-slate-300 hover:bg-slate-50' => $slug !== '',
           ])>Semua</a>

        @foreach ($daftarKategori as $kategori)
            <a href="{{ route('menu.index', array_filter(['q' => $kata, 'kategori' => $kategori->slug])) }}"
               @class([
                   'rounded-full px-4 py-1.5 text-sm',
                   'bg-aksen-600 font-medium text-white' => $slug === $kategori->slug,
                   'border border-slate-300 hover:bg-slate-50' => $slug !== $kategori->slug,
               ])>{{ $kategori->nama }}</a>
        @endforeach
    </nav>

    {{-- Daftar menu --}}
    @if ($daftarMenu->isEmpty())
        <div class="mt-8 rounded-lg border border-dashed border-slate-300 p-8 text-center text-slate-500">
            <p>Menu tidak ditemukan.</p>
            <a href="{{ route('menu.index') }}" class="mt-2 inline-block text-brand-700 hover:underline">
                Tampilkan semua menu
            </a>
        </div>
    @else
        <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ($daftarMenu as $menu)
                <x-menu-card :menu="$menu" :keranjang="true" />
            @endforeach
        </div>

        <div class="mt-8">
            {{ $daftarMenu->links() }}
        </div>
    @endif
</x-layouts.guest>