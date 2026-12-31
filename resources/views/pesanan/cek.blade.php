@use('App\Models\Pesanan')
@use('App\Support\Angka')
@use('App\Support\Rupiah')

@php
    $kelasInput = 'w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-brand-600 focus:outline-none focus:ring-1 focus:ring-brand-600';
    $maksMb = intdiv((int) config('sehatku.maks_bukti_kb'), 1024);
@endphp

<x-layouts.guest title="Cek pesanan">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">Cek pesanan</h1>
        <p class="mt-1 text-slate-600">
            Masukkan kode pesanan dan 4 digit terakhir nomor HP untuk melihat status dan mengunggah bukti bayar.
        </p>
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-[1fr_22rem]">
        <div class="space-y-6">
            {{-- Form cek --}}
            <form method="POST" action="{{ route('pesanan.verifikasi') }}" data-kirim-sekali
                  class="rounded-lg border border-slate-200 p-5">
                @csrf

                <div class="grid gap-4 sm:grid-cols-[1fr_11rem_auto] sm:items-start">
                    <x-field name="kode_pesanan" label="Kode pesanan">
                        <input id="kode_pesanan" type="text" name="kode_pesanan" maxlength="20" required
                               value="{{ old('kode_pesanan', $kodeAwal) }}" placeholder="CTR-0001"
                               autocomplete="off" class="{{ $kelasInput }}">
                    </x-field>

                    <x-field name="empat_digit_hp" label="4 digit terakhir HP">
                        <input id="empat_digit_hp" type="text" name="empat_digit_hp" inputmode="numeric"
                               maxlength="4" pattern="\d{4}" required autocomplete="off" placeholder="7890"
                               class="{{ $kelasInput }}">
                    </x-field>

                    <div class="sm:pt-7">
                        <button type="submit"
                                class="w-full rounded-md bg-aksen-600 px-5 py-2 text-sm font-semibold text-white hover:bg-aksen-700">
                            Cek
                        </button>
                    </div>
                </div>
            </form>

            {{-- Hasil --}}
            @if ($pesanan)
                <section class="rounded-lg border border-slate-200 p-5">
                    <h2 class="text-lg font-semibold text-slate-900">Status pesanan</h2>

                    <div class="mt-3">
                        @if ($pesanan->status === Pesanan::DIBATALKAN)
                            <span class="inline-block rounded-full bg-aksen-50 px-3 py-1 text-sm font-semibold text-aksen-700">
                                Dibatalkan
                            </span>
                        @else
                            @php $posisi = array_search($pesanan->status, Pesanan::TAHAPAN, true); @endphp

                            <ol class="flex flex-wrap gap-2 text-sm" aria-label="Tahapan pesanan">
                                @foreach (Pesanan::TAHAPAN as $urutan => $tahap)
                                    <li @class([
                                            'rounded-full px-3 py-1',
                                            'bg-brand-600 font-semibold text-white' => $urutan === $posisi,
                                            'bg-brand-100 text-brand-700' => $urutan < $posisi,
                                            'border border-slate-300 text-slate-500' => $urutan > $posisi,
                                        ])
                                        @if ($urutan === $posisi) aria-current="step" @endif>
                                        {{ Pesanan::DAFTAR_STATUS[$tahap] }}
                                    </li>
                                @endforeach
                            </ol>
                        @endif
                    </div>

                    <dl class="mt-5 space-y-2 text-sm">
                        <div class="flex gap-3">
                            <dt class="w-32 shrink-0 text-slate-500">Kode pesanan</dt>
                            <dd class="font-semibold text-slate-900">{{ $pesanan->kode_pesanan }}</dd>
                        </div>
                        <div class="flex gap-3">
                            <dt class="w-32 shrink-0 text-slate-500">Atas nama</dt>
                            <dd class="text-slate-900">{{ $pesanan->nama_pemesan }}</dd>
                        </div>
                        <div class="flex gap-3">
                            <dt class="w-32 shrink-0 text-slate-500">Tanggal antar</dt>
                            <dd class="text-slate-900">{{ $pesanan->tanggal_antar->translatedFormat('l, j F Y') }}</dd>
                        </div>
                        <div class="flex gap-3">
                            <dt class="w-32 shrink-0 text-slate-500">Alamat</dt>
                            <dd class="whitespace-pre-line text-slate-900">{{ $pesanan->alamat }}</dd>
                        </div>
                    </dl>

                    <ul class="mt-4 divide-y divide-slate-100 border-t border-slate-100 text-sm">
                        @foreach ($pesanan->detail as $detail)
                            <li class="flex items-center justify-between gap-3 py-2">
                                <span>{{ $detail->menu->nama }} &times; {{ $detail->jumlah }}</span>
                                <span class="font-medium">{{ Rupiah::format($detail->subtotal) }}</span>
                            </li>
                        @endforeach
                    </ul>

                    <p class="mt-3 flex items-center justify-between border-t border-slate-200 pt-3 font-bold text-slate-900">
                        <span>Total &middot; {{ Angka::bulat($pesanan->total_kalori) }} kkal</span>
                        <span>{{ Rupiah::format($pesanan->total_harga) }}</span>
                    </p>
                </section>
            @endif
        </div>

        {{-- Unggah bukti bayar --}}
        <aside class="self-start rounded-lg border border-slate-200 p-5">
            <h2 class="text-lg font-semibold text-slate-900">Unggah bukti bayar</h2>

            @if (! $pesanan)
                <p class="mt-2 text-sm text-slate-500">
                    Cek pesanan Anda terlebih dahulu untuk mengunggah bukti bayar.
                </p>
            @elseif ($pesanan->bisaUnggahBukti())
                <p class="mt-2 text-sm text-slate-600">
                    Transfer sebesar <strong>{{ Rupiah::format($pesanan->total_harga) }}</strong> ke
                    <span class="font-semibold">{{ config('sehatku.rekening') }}</span>, lalu unggah bukti transfer.
                </p>

                @if ($pesanan->bukti_bayar)
                    <p class="mt-3 rounded-md bg-brand-50 px-3 py-2 text-sm text-brand-700" role="status">
                        Bukti bayar sudah diunggah dan menunggu diperiksa pemilik usaha.
                        Anda bisa mengunggah ulang jika salah berkas.
                    </p>
                @endif

                <form method="POST" action="{{ route('pesanan.bukti') }}" enctype="multipart/form-data"
                      data-kirim-sekali class="mt-4 space-y-4">
                    @csrf
                    <input type="hidden" name="kode_pesanan" value="{{ $pesanan->kode_pesanan }}">

                    <x-field name="bukti_bayar" label="Berkas bukti bayar"
                             :hint="'JPG atau PNG, maksimal ' . $maksMb . ' MB.'">
                        <input id="bukti_bayar" type="file" name="bukti_bayar" required
                               accept=".jpg,.jpeg,.png,image/jpeg,image/png"
                               class="block w-full text-sm text-slate-600 file:mr-3 file:rounded-md file:border-0 file:bg-brand-50 file:px-3 file:py-2 file:text-sm file:font-medium file:text-brand-700 hover:file:bg-brand-100">
                    </x-field>

                    <button type="submit"
                            class="w-full rounded-md bg-aksen-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-aksen-700">
                        Unggah bukti bayar
                    </button>
                </form>
            @else
                <p class="mt-2 text-sm text-slate-600">
                    Pesanan ini sudah tidak menerima unggahan bukti bayar (status: {{ $pesanan->label_status }}).
                </p>
            @endif
        </aside>
    </div>
</x-layouts.guest>