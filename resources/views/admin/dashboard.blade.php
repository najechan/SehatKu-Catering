@use('App\Models\Pesanan')

@php
    $kelasInput = 'rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-brand-600 focus:outline-none focus:ring-1 focus:ring-brand-600';
    $kelasTautan = 'rounded-full px-3 py-1.5 text-sm';
@endphp

<x-layouts.admin title="Dashboard">
    <h1 class="text-2xl font-bold text-slate-900">Dashboard</h1>
    <p class="mt-1 text-slate-600">Selamat datang, {{ $pengguna->name }}.</p>
    <p class="text-sm text-slate-500">Ringkasan pesanan dan rekap menu per tanggal antar.</p>

    {{-- Kartu ringkasan --}}
    <div class="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-admin.kartu-statistik label="Pesanan hari ini" :nilai="$kartu['pesananHariIni']"
                                 :href="route('admin.pesanan.index')" warna="bg-brand-50"
                                 keterangan="Tidak termasuk yang dibatalkan" />

        <x-admin.kartu-statistik label="Menunggu pembayaran" :nilai="$kartu['menungguPembayaran']"
                                 :href="route('admin.pesanan.index', ['status' => Pesanan::MENUNGGU_PEMBAYARAN])"
                                 warna="bg-amber-50" />

        <x-admin.kartu-statistik label="Menu aktif" :nilai="$kartu['menuAktif']"
                                 :href="route('admin.menu.index')" warna="bg-sky-50" />

        <x-admin.kartu-statistik label="Total pesanan bulan ini" :nilai="$kartu['pesananBulanIni']"
                                 :href="route('admin.pesanan.index')" warna="bg-violet-50"
                                 keterangan="Tidak termasuk yang dibatalkan" />
    </div>

    {{-- Rekap menu per tanggal antar --}}
    <section class="mt-8 rounded-lg border border-slate-200 bg-white p-5">
        <div class="flex flex-wrap items-start justify-between gap-2">
            <div>
                <h2 class="text-lg font-semibold text-slate-900">
                    Rekap menu untuk diantar {{ $tanggal->translatedFormat('j F Y') }}
                </h2>
                <p class="text-sm text-slate-500">{{ $tanggal->translatedFormat('l') }}</p>
            </div>
            <span class="text-xs text-slate-500">Dasar perencanaan bahan</span>
        </div>

        <form method="GET" action="{{ route('admin.dashboard') }}" class="mt-4 flex flex-wrap items-end gap-2">
            <div>
                <label for="tanggal" class="block text-sm font-medium text-slate-700">Tanggal antar</label>
                <input id="tanggal" type="date" name="tanggal" value="{{ $tanggal->toDateString() }}"
                       class="mt-1 {{ $kelasInput }}">
            </div>

            <button type="submit" class="rounded-md bg-brand-600 px-4 py-2 text-sm font-medium text-white hover:bg-brand-700">
                Tampilkan
            </button>

            <a href="{{ route('admin.dashboard', ['tanggal' => $hariIni->toDateString()]) }}"
               @class([
                   $kelasTautan,
                   'bg-brand-600 font-medium text-white' => $tanggal->isSameDay($hariIni),
                   'border border-slate-300 hover:bg-slate-50' => ! $tanggal->isSameDay($hariIni),
               ])>Hari ini</a>

            <a href="{{ route('admin.dashboard', ['tanggal' => $besok->toDateString()]) }}"
               @class([
                   $kelasTautan,
                   'bg-brand-600 font-medium text-white' => $tanggal->isSameDay($besok),
                   'border border-slate-300 hover:bg-slate-50' => ! $tanggal->isSameDay($besok),
               ])>Besok</a>
        </form>

        @if ($galatTanggal)
            <p class="mt-2 text-sm text-aksen-600" role="alert">{{ $galatTanggal }}</p>
        @endif

        @if ($rekap->kosong())
            <p class="mt-5 rounded-md border border-dashed border-slate-300 p-6 text-center text-sm text-slate-500">
                Belum ada pesanan yang diproses untuk tanggal ini.
            </p>
        @else
            <div class="mt-5 overflow-x-auto">
                <table class="w-full min-w-[24rem] text-sm">
                    <thead class="bg-slate-50 text-left text-slate-600">
                        <tr>
                            <th class="px-4 py-3 font-medium">Menu</th>
                            <th class="px-4 py-3 text-right font-medium">Jumlah pesanan</th>
                            <th class="px-4 py-3 text-right font-medium">Jumlah porsi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($rekap->baris as $baris)
                            <tr>
                                <td class="px-4 py-3 text-slate-900">{{ $baris->nama }}</td>
                                <td class="px-4 py-3 text-right">{{ $baris->jumlah_pesanan }}</td>
                                <td class="px-4 py-3 text-right font-bold text-brand-700">{{ $baris->porsi }} porsi</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="border-t-2 border-slate-200 font-semibold text-slate-900">
                        <tr>
                            <td class="px-4 py-3">Total</td>
                            <td class="px-4 py-3 text-right">{{ $rekap->totalPesanan }} pesanan</td>
                            <td class="px-4 py-3 text-right">{{ $rekap->totalPorsi }} porsi</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        @endif

        <p class="mt-4 text-xs text-slate-500">
            Dihitung dari pesanan berstatus Diproses, Diantar, dan Selesai.
        </p>

        @if ($rekap->menungguPembayaran > 0)
            <p class="mt-1 text-sm text-amber-800">
                Ada {{ $rekap->menungguPembayaran }} pesanan untuk tanggal ini yang masih menunggu pembayaran dan belum dihitung.
                <a href="{{ route('admin.pesanan.index', ['status' => Pesanan::MENUNGGU_PEMBAYARAN]) }}"
                   class="font-medium text-brand-700 hover:underline">Lihat pesanan menunggu pembayaran</a>
            </p>
        @endif
    </section>
</x-layouts.admin>