@use('App\Models\Pesanan')
@use('App\Support\Rupiah')

@php
    $kelasInput = 'rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-brand-600 focus:outline-none focus:ring-1 focus:ring-brand-600';
@endphp

<x-layouts.admin title="Pesanan">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">Daftar pesanan</h1>
        <p class="mt-1 text-slate-600">Periksa bukti bayar dan ubah status pesanan.</p>
    </div>

    {{-- Pencarian dan filter --}}
    <form method="GET" action="{{ route('admin.pesanan.index') }}" class="mt-6 flex flex-wrap items-center gap-2">
        <label for="q" class="sr-only">Cari kode atau nama pemesan</label>
        <input id="q" type="search" name="q" value="{{ $kata }}" maxlength="100"
               placeholder="Cari kode atau nama pemesan" class="w-full max-w-xs {{ $kelasInput }}">

        <label for="status" class="sr-only">Status</label>
        <select id="status" name="status" class="{{ $kelasInput }}">
            <option value="">Semua status</option>
            @foreach (Pesanan::DAFTAR_STATUS as $kunci => $label)
                <option value="{{ $kunci }}" @selected($status === $kunci)>{{ $label }}</option>
            @endforeach
        </select>

        <button type="submit" class="rounded-md bg-brand-600 px-4 py-2 text-sm font-medium text-white hover:bg-brand-700">
            Cari
        </button>

        @if ($kata !== '' || $status !== '')
            <a href="{{ route('admin.pesanan.index') }}" class="text-sm text-brand-700 hover:underline">Atur ulang</a>
        @endif
    </form>

    {{-- Daftar --}}
    <div class="mt-4 overflow-x-auto rounded-lg border border-slate-200 bg-white">
        <table class="w-full min-w-[44rem] text-sm">
            <thead class="bg-slate-50 text-left text-slate-600">
                <tr>
                    <th class="px-4 py-3 font-medium">Kode</th>
                    <th class="px-4 py-3 font-medium">Pemesan</th>
                    <th class="px-4 py-3 font-medium">Tanggal antar</th>
                    <th class="px-4 py-3 text-right font-medium">Total</th>
                    <th class="px-4 py-3 font-medium">Status</th>
                    <th class="px-4 py-3 font-medium">Bukti bayar</th>
                    <th class="px-4 py-3 font-medium">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($daftarPesanan as $pesanan)
                    <tr>
                        <td class="px-4 py-3 font-semibold text-slate-900">{{ $pesanan->kode_pesanan }}</td>
                        <td class="px-4 py-3">{{ $pesanan->nama_pemesan }}</td>
                        <td class="px-4 py-3">{{ $pesanan->tanggal_antar->translatedFormat('j M Y') }}</td>
                        <td class="px-4 py-3 text-right">{{ Rupiah::format($pesanan->total_harga) }}</td>
                        <td class="px-4 py-3"><x-status-pesanan :status="$pesanan->status" /></td>
                        <td class="px-4 py-3">
                            @if ($pesanan->bukti_bayar)
                                <span class="text-brand-700">Ada</span>
                            @else
                                <span class="text-slate-400">Belum</span>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            <a href="{{ route('admin.pesanan.show', $pesanan) }}"
                               class="font-medium text-brand-700 hover:underline">Lihat</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-4 py-8 text-center text-slate-500">Pesanan tidak ditemukan.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-6">
        {{ $daftarPesanan->links() }}
    </div>
</x-layouts.admin>