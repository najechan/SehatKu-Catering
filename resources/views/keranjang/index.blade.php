@use('App\Support\Angka')
@use('App\Support\Rupiah')

<x-layouts.guest title="Keranjang">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">Keranjang</h1>
        <p class="mt-1 text-slate-600">Periksa pesanan Anda.</p>
    </div>

    @if ($rincian->kosong())
        <div class="mt-8 rounded-lg border border-dashed border-slate-300 p-8 text-center text-slate-500">
            <p>Keranjang Anda masih kosong.</p>
            <a href="{{ route('menu.index') }}" class="mt-2 inline-block text-brand-700 hover:underline">
                Lihat menu
            </a>
        </div>
    @else
        <div class="mt-6 overflow-x-auto rounded-lg border border-slate-200">
            <table class="w-full min-w-[40rem] text-sm">
                <thead class="bg-slate-50 text-left text-slate-600">
                    <tr>
                        <th class="px-4 py-3 font-medium">Menu</th>
                        <th class="px-4 py-3 font-medium">Jumlah</th>
                        <th class="px-4 py-3 text-right font-medium">Kalori</th>
                        <th class="px-4 py-3 text-right font-medium">Harga</th>
                        <th class="px-4 py-3"><span class="sr-only">Aksi</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($rincian->baris as $baris)
                        <tr>
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-3">
                                    <img src="{{ $baris->menu->foto_url }}" alt="" loading="lazy"
                                         class="h-12 w-12 rounded-md object-cover">
                                    <a href="{{ route('menu.show', $baris->menu) }}"
                                       class="font-medium text-slate-900 hover:underline">{{ $baris->menu->nama }}</a>
                                </div>
                            </td>

                            <td class="px-4 py-3">
                                <form method="POST" action="{{ route('keranjang.ubah', $baris->menu->id) }}"
                                      class="flex items-center gap-2">
                                    @csrf
                                    @method('PATCH')

                                    <div data-stepper-group class="inline-flex items-center rounded-md border border-slate-300">
                                        <button type="button" data-stepper="-1" aria-label="Kurangi jumlah"
                                                class="px-2.5 py-1.5 hover:bg-slate-50">&minus;</button>
                                        <input type="number" name="jumlah" value="{{ $baris->jumlah }}" min="1"
                                               max="{{ config('sehatku.maks_porsi_per_menu') }}" data-auto-submit
                                               aria-label="Jumlah {{ $baris->menu->nama }}"
                                               class="w-12 border-x border-slate-300 py-1.5 text-center focus:outline-none">
                                        <button type="button" data-stepper="1" aria-label="Tambah jumlah"
                                                class="px-2.5 py-1.5 hover:bg-slate-50">+</button>
                                    </div>

                                    <button type="submit" class="text-xs text-brand-700 hover:underline">Perbarui</button>
                                </form>
                            </td>

                            <td class="px-4 py-3 text-right">{{ Angka::bulat($baris->subtotalKalori) }} kkal</td>
                            <td class="px-4 py-3 text-right font-medium">{{ Rupiah::format($baris->subtotalHarga) }}</td>

                            <td class="px-4 py-3 text-right">
                                <form method="POST" action="{{ route('keranjang.hapus', $baris->menu->id) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-sm text-aksen-600 hover:underline">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="mt-6 ml-auto max-w-sm space-y-1 text-right">
            <p class="text-sm text-slate-600">Total porsi: {{ $rincian->totalPorsi }}</p>
            <p class="text-sm text-slate-600">
                Total kalori semua porsi:
                <span class="font-semibold text-slate-900">{{ Angka::bulat($rincian->totalKalori) }} kkal</span>
            </p>
            <p class="text-lg font-bold text-slate-900">Total harga: {{ Rupiah::format($rincian->totalHarga) }}</p>
        </div>

        <div class="mt-6">
            <a href="{{ route('menu.index') }}" class="text-sm text-brand-700 hover:underline">&larr; Lanjutkan belanja</a>
        </div>
    @endif
</x-layouts.guest>