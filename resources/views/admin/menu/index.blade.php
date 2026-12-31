@use('App\Support\Rupiah')

@php
    $kelasInput = 'rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-brand-600 focus:outline-none focus:ring-1 focus:ring-brand-600';
@endphp

<x-layouts.admin title="Menu">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Menu</h1>
            <p class="mt-1 text-slate-600">Kelola menu catering: foto, harga, kalori, dan status tampil di katalog.</p>
        </div>

        <a href="{{ route('admin.menu.create') }}"
           class="rounded-md bg-brand-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-brand-700">
            + Tambah menu
        </a>
    </div>

    {{-- Pencarian dan filter --}}
    <form method="GET" action="{{ route('admin.menu.index') }}" class="mt-6 flex flex-wrap items-center gap-2">
        <label for="q" class="sr-only">Cari nama menu</label>
        <input id="q" type="search" name="q" value="{{ $kata }}" maxlength="100" placeholder="Cari nama menu"
               class="w-full max-w-xs {{ $kelasInput }}">

        <label for="kategori" class="sr-only">Kategori</label>
        <select id="kategori" name="kategori" class="{{ $kelasInput }}">
            <option value="">Semua kategori</option>
            @foreach ($daftarKategori as $kategori)
                <option value="{{ $kategori->slug }}" @selected($slug === $kategori->slug)>{{ $kategori->nama }}</option>
            @endforeach
        </select>

        <button type="submit" class="rounded-md bg-brand-600 px-4 py-2 text-sm font-medium text-white hover:bg-brand-700">
            Cari
        </button>

        @if ($kata !== '' || $slug !== '')
            <a href="{{ route('admin.menu.index') }}" class="text-sm text-brand-700 hover:underline">Atur ulang</a>
        @endif
    </form>

    {{-- Daftar menu --}}
    <div class="mt-4 overflow-x-auto rounded-lg border border-slate-200 bg-white">
        <table class="w-full min-w-[48rem] text-sm">
            <thead class="bg-slate-50 text-left text-slate-600">
                <tr>
                    <th class="px-4 py-3 font-medium">Foto</th>
                    <th class="px-4 py-3 font-medium">Nama</th>
                    <th class="px-4 py-3 font-medium">Kategori</th>
                    <th class="px-4 py-3 text-right font-medium">Harga</th>
                    <th class="px-4 py-3 text-right font-medium">Kalori</th>
                    <th class="px-4 py-3 font-medium">Status</th>
                    <th class="px-4 py-3 font-medium">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($daftarMenu as $menu)
                    <tr>
                        <td class="px-4 py-3">
                            <img src="{{ $menu->foto_url }}" alt="" loading="lazy"
                                 class="h-12 w-12 rounded-md object-cover">
                        </td>

                        <td class="px-4 py-3">
                            <span class="font-medium text-slate-900">{{ $menu->nama }}</span>
                            @if ($menu->is_unggulan)
                                <span class="ml-2 rounded-full bg-amber-100 px-2 py-0.5 text-xs font-medium text-amber-800">Unggulan</span>
                            @endif
                        </td>

                        <td class="px-4 py-3 text-slate-600">{{ $menu->kategori?->nama }}</td>
                        <td class="px-4 py-3 text-right">{{ Rupiah::format($menu->harga) }}</td>
                        <td class="px-4 py-3 text-right">{{ $menu->kalori }} kkal</td>

                        <td class="px-4 py-3">
                            <span @class([
                                'rounded-full px-2.5 py-0.5 text-xs font-medium',
                                'bg-brand-100 text-brand-700' => $menu->is_active,
                                'bg-slate-100 text-slate-600' => ! $menu->is_active,
                            ])>{{ $menu->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                        </td>

                        <td class="px-4 py-3">
                            <div class="flex flex-wrap items-center gap-x-4 gap-y-1">
                                <a href="{{ route('admin.menu.edit', $menu) }}"
                                   class="font-medium text-brand-700 hover:underline">Ubah</a>

                                <form method="POST" action="{{ route('admin.menu.status', $menu) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="font-medium text-slate-700 hover:underline">
                                        {{ $menu->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                    </button>
                                </form>

                                @if ($menu->detail_pesanan_count > 0)
                                    <span class="cursor-not-allowed text-slate-400"
                                          title="Pernah dipesan {{ $menu->detail_pesanan_count }} kali, nonaktifkan saja">Hapus</span>
                                @else
                                    <form method="POST" action="{{ route('admin.menu.destroy', $menu) }}"
                                          data-konfirmasi="Hapus menu {{ $menu->nama }} beserta seluruh fotonya?">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="font-medium text-aksen-600 hover:underline">Hapus</button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-4 py-8 text-center text-slate-500">Menu tidak ditemukan.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-6">
        {{ $daftarMenu->links() }}
    </div>
</x-layouts.admin>