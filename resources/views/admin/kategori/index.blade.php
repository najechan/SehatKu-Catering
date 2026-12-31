@php
    $kelasInput = 'w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-brand-600 focus:outline-none focus:ring-1 focus:ring-brand-600';
@endphp

<x-layouts.admin title="Kategori">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">Kategori menu</h1>
        <p class="mt-1 text-slate-600">Kelompokkan menu agar mudah difilter pelanggan.</p>
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-[1fr_20rem]">
        {{-- Daftar kategori --}}
        <div class="self-start overflow-x-auto rounded-lg border border-slate-200 bg-white">
            <table class="w-full min-w-[30rem] text-sm">
                <thead class="bg-slate-50 text-left text-slate-600">
                    <tr>
                        <th class="px-4 py-3 font-medium">Nama kategori</th>
                        <th class="px-4 py-3 font-medium">Slug</th>
                        <th class="px-4 py-3 font-medium">Jumlah menu</th>
                        <th class="px-4 py-3 font-medium">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($daftarKategori as $kategori)
                        <tr>
                            <td class="px-4 py-3 font-medium text-slate-900">{{ $kategori->nama }}</td>
                            <td class="px-4 py-3 text-slate-500">{{ $kategori->slug }}</td>
                            <td class="px-4 py-3">{{ $kategori->menu_count }}</td>
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-4">
                                    <a href="{{ route('admin.kategori.edit', $kategori) }}"
                                       class="font-medium text-brand-700 hover:underline">Ubah</a>

                                    @if ($kategori->menu_count > 0)
                                        <span class="cursor-not-allowed text-slate-400"
                                              title="Masih dipakai {{ $kategori->menu_count }} menu">Hapus</span>
                                    @else
                                        <form method="POST" action="{{ route('admin.kategori.destroy', $kategori) }}"
                                              data-konfirmasi="Hapus kategori {{ $kategori->nama }}?">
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
                            <td colspan="4" class="px-4 py-8 text-center text-slate-500">Belum ada kategori.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Tambah kategori --}}
        <form method="POST" action="{{ route('admin.kategori.store') }}" data-kirim-sekali
              class="space-y-4 self-start rounded-lg border border-slate-200 bg-white p-5">
            @csrf
            <h2 class="text-lg font-semibold text-slate-900">Tambah kategori</h2>

            <x-field name="nama" label="Nama kategori" hint="Slug dibuat otomatis dari nama.">
                <input id="nama" type="text" name="nama" value="{{ old('nama') }}" maxlength="100" required
                       placeholder="Contoh: Rendah karbohidrat" class="{{ $kelasInput }}">
            </x-field>

            <button type="submit"
                    class="w-full rounded-md bg-brand-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-brand-700">
                Simpan kategori
            </button>
        </form>
    </div>
</x-layouts.admin>