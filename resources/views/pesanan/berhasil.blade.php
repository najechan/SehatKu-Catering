@use('App\Support\Rupiah')

<x-layouts.guest title="Pesanan berhasil">
    <div class="mx-auto max-w-2xl">
        <h1 class="text-2xl font-bold text-slate-900">Pesanan berhasil dibuat</h1>
        <p class="mt-1 text-slate-600">
            Simpan kode pesanan Anda untuk memantau status dan mengunggah bukti bayar.
        </p>

        <div class="mt-6 rounded-lg border-2 border-brand-600 bg-brand-50 p-6 text-center">
            <p class="text-sm text-slate-600">Kode pesanan</p>
            <p class="mt-1 text-4xl font-bold tracking-wider text-brand-700">{{ $pesanan->kode_pesanan }}</p>
            <p class="mt-2 text-sm text-slate-600">Status: {{ $pesanan->label_status }}</p>
        </div>

        <section class="mt-6 rounded-lg border border-slate-200 p-5">
            <h2 class="text-lg font-semibold text-slate-900">Rincian pesanan</h2>

            <dl class="mt-3 space-y-2 text-sm">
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

            <p class="mt-3 flex items-center justify-between border-t border-slate-200 pt-3 text-lg font-bold text-slate-900">
                <span>Total</span>
                <span>{{ Rupiah::format($pesanan->total_harga) }}</span>
            </p>
        </section>

        <section class="mt-6 rounded-lg border border-slate-200 p-5">
            <h2 class="text-lg font-semibold text-slate-900">Cara membayar</h2>
            <ol class="mt-3 list-decimal space-y-2 pl-5 text-sm text-slate-700">
                <li>
                    Transfer sebesar <strong>{{ Rupiah::format($pesanan->total_harga) }}</strong> ke:
                    <span class="font-semibold">{{ config('sehatku.rekening') }}</span>
                </li>
                <li>
                    Unggah bukti transfer
                    @if (Route::has('pesanan.cek'))
                        di halaman <a href="{{ route('pesanan.cek') }}" class="text-brand-700 hover:underline">Cek pesanan</a>
                    @else
                        di halaman Cek pesanan
                    @endif
                    dengan kode pesanan dan 4 digit terakhir nomor HP Anda.
                </li>
                <li>Pesanan diproses setelah pembayaran dikonfirmasi pemilik usaha.</li>
            </ol>

            <a href="{{ $linkWhatsApp }}" target="_blank" rel="noopener"
               class="mt-4 inline-block rounded-md border border-brand-600 px-4 py-2 text-sm font-semibold text-brand-700 hover:bg-brand-50">
                Konfirmasi via WhatsApp
            </a>
        </section>

        <div class="mt-6">
            <a href="{{ route('menu.index') }}" class="text-sm text-brand-700 hover:underline">&larr; Kembali ke menu</a>
        </div>
    </div>
</x-layouts.guest>