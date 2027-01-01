@use('App\Models\Pesanan')
@use('App\Support\Angka')
@use('App\Support\NomorHp')
@use('App\Support\Rupiah')

@php
    $kelasInput = 'w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-brand-600 focus:outline-none focus:ring-1 focus:ring-brand-600';
    $pilihanStatus = $pesanan->statusBerikutnya();
@endphp

<x-layouts.admin :title="'Pesanan ' . $pesanan->kode_pesanan">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Pesanan {{ $pesanan->kode_pesanan }}</h1>
            <p class="mt-1 text-slate-600">
                <a href="{{ route('admin.pesanan.index') }}" class="text-brand-700 hover:underline">Daftar pesanan</a>
                / {{ $pesanan->kode_pesanan }}
            </p>
        </div>

        <x-status-pesanan :status="$pesanan->status" class="text-sm" />
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-[1fr_22rem]">
        <div class="space-y-6">
            {{-- Data pemesan --}}
            <section class="rounded-lg border border-slate-200 bg-white p-5">
                <h2 class="text-lg font-semibold text-slate-900">Data pemesan</h2>

                <dl class="mt-3 space-y-2 text-sm">
                    <div class="flex gap-3">
                        <dt class="w-32 shrink-0 text-slate-500">Nama</dt>
                        <dd class="text-slate-900">{{ $pesanan->nama_pemesan }}</dd>
                    </div>
                    <div class="flex gap-3">
                        <dt class="w-32 shrink-0 text-slate-500">Nomor HP</dt>
                        <dd class="text-slate-900">
                            {{ $pesanan->no_hp }}
                            <a href="https://wa.me/{{ NomorHp::internasional($pesanan->no_hp) }}" target="_blank" rel="noopener"
                               class="ml-2 text-brand-700 hover:underline">Hubungi via WhatsApp</a>
                        </dd>
                    </div>
                    <div class="flex gap-3">
                        <dt class="w-32 shrink-0 text-slate-500">Alamat</dt>
                        <dd class="whitespace-pre-line text-slate-900">{{ $pesanan->alamat }}</dd>
                    </div>
                    <div class="flex gap-3">
                        <dt class="w-32 shrink-0 text-slate-500">Tanggal antar</dt>
                        <dd class="text-slate-900">{{ $pesanan->tanggal_antar->translatedFormat('l, j F Y') }}</dd>
                    </div>
                    <div class="flex gap-3">
                        <dt class="w-32 shrink-0 text-slate-500">Dibuat pada</dt>
                        <dd class="text-slate-900">{{ $pesanan->created_at->translatedFormat('j F Y, H:i') }} WIB</dd>
                    </div>
                </dl>
            </section>

            {{-- Rincian --}}
            <section class="rounded-lg border border-slate-200 bg-white p-5">
                <h2 class="text-lg font-semibold text-slate-900">Rincian pesanan</h2>

                <div class="mt-3 overflow-x-auto">
                    <table class="w-full min-w-[28rem] text-sm">
                        <thead class="text-left text-slate-500">
                            <tr>
                                <th class="py-2 font-medium">Menu</th>
                                <th class="py-2 text-right font-medium">Jumlah</th>
                                <th class="py-2 text-right font-medium">Harga satuan</th>
                                <th class="py-2 text-right font-medium">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($pesanan->detail as $detail)
                                <tr>
                                    <td class="py-2">
                                        <span class="font-medium text-slate-900">{{ $detail->menu->nama }}</span>
                                        <span class="block text-xs text-slate-500">{{ $detail->kalori_satuan }} kkal per porsi</span>
                                    </td>
                                    <td class="py-2 text-right">{{ $detail->jumlah }}</td>
                                    <td class="py-2 text-right">{{ Rupiah::format($detail->harga_satuan) }}</td>
                                    <td class="py-2 text-right font-medium">{{ Rupiah::format($detail->subtotal) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <p class="mt-3 flex items-center justify-between border-t border-slate-200 pt-3 font-bold text-slate-900">
                    <span>Total &middot; {{ Angka::bulat($pesanan->total_kalori) }} kkal</span>
                    <span>{{ Rupiah::format($pesanan->total_harga) }}</span>
                </p>
            </section>
        </div>

        <div class="space-y-6 self-start">
            {{-- Bukti bayar --}}
            <section class="rounded-lg border border-slate-200 bg-white p-5">
                <h2 class="text-lg font-semibold text-slate-900">Bukti bayar</h2>

                @if ($pesanan->bukti_bayar)
                    <a href="{{ route('admin.pesanan.bukti', $pesanan) }}" target="_blank" rel="noopener" class="mt-3 block">
                        <img src="{{ route('admin.pesanan.bukti', $pesanan) }}" alt="Bukti bayar {{ $pesanan->kode_pesanan }}"
                             class="max-h-80 w-full rounded-md border border-slate-200 object-contain">
                    </a>
                    <p class="mt-2 text-xs text-slate-500">
                        <a href="{{ route('admin.pesanan.bukti', $pesanan) }}" target="_blank" rel="noopener"
                           class="text-brand-700 hover:underline">Buka ukuran penuh</a>
                    </p>
                @else
                    <p class="mt-2 text-sm text-slate-500">Pelanggan belum mengunggah bukti bayar.</p>
                @endif
            </section>

            {{-- Ubah status --}}
            <section class="rounded-lg border border-slate-200 bg-white p-5">
                <h2 class="text-lg font-semibold text-slate-900">Ubah status</h2>

                @if ($pilihanStatus === [])
                    <p class="mt-2 text-sm text-slate-500">
                        Status akhir ({{ $pesanan->label_status }}), tidak dapat diubah lagi.
                    </p>
                @else
                    <form method="POST" action="{{ route('admin.pesanan.status', $pesanan) }}" data-kirim-sekali
                          class="mt-3 space-y-4">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="status_awal" value="{{ $pesanan->status }}">

                        <x-field name="status" label="Ubah status menjadi">
                            <select id="status" name="status" required class="{{ $kelasInput }}">
                                @foreach ($pilihanStatus as $tujuan)
                                    <option value="{{ $tujuan }}" @selected(old('status') === $tujuan)>
                                        {{ Pesanan::DAFTAR_STATUS[$tujuan] }}
                                    </option>
                                @endforeach
                            </select>
                        </x-field>

                        @error('status_awal')
                            <p class="text-sm text-aksen-600">{{ $message }}</p>
                        @enderror

                        @if ($pesanan->status === Pesanan::MENUNGGU_PEMBAYARAN && ! $pesanan->bukti_bayar)
                            <label class="flex items-start gap-2 text-sm text-slate-700">
                                <input type="checkbox" name="tanpa_bukti" value="1" @checked(old('tanpa_bukti'))
                                       class="mt-0.5 h-4 w-4 rounded border-slate-300 text-brand-600">
                                <span>
                                    Pembayaran sudah dikonfirmasi di luar sistem
                                    <span class="block text-xs text-slate-500">
                                        Misalnya bukti transfer diterima lewat WhatsApp.
                                    </span>
                                </span>
                            </label>
                        @endif

                        <button type="submit"
                                class="w-full rounded-md bg-aksen-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-aksen-700">
                            Simpan status
                        </button>
                    </form>
                @endif
            </section>
        </div>
    </div>
</x-layouts.admin>