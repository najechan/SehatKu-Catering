<x-layouts.guest title="Beranda">
    {{-- Hero --}}
    <section class="grid items-center gap-8 md:grid-cols-2">
        <div>
            <span class="inline-block rounded-full bg-brand-600 px-3 py-1 text-xs font-medium text-white">
                Catering sehat &middot; {{ config('sehatku.kota') }}
            </span>

            <h1 class="mt-4 text-4xl font-bold leading-tight text-slate-900">
                {{ config('sehatku.tagline') }}
            </h1>

            <p class="mt-3 max-w-md text-slate-600">
                Pilih menu catering dengan informasi kalori yang jelas, hitung kebutuhan harian Anda,
                lalu pesan tanpa perlu membuat akun.
            </p>

            <div class="mt-6 flex flex-wrap gap-3">
                @if (Route::has('menu.index'))
                    <a href="{{ route('menu.index') }}"
                       class="rounded-md bg-aksen-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-aksen-700">
                        Lihat menu
                    </a>
                @endif

                @if (Route::has('kalkulator.index'))
                    <a href="{{ route('kalkulator.index') }}"
                       class="rounded-md border border-slate-300 px-5 py-2.5 text-sm font-semibold hover:bg-slate-50">
                        Hitung kalori saya
                    </a>
                @endif
            </div>
        </div>

       <img src="{{ asset('images/hero-sehatku.webp') }}" alt="Ilustrasi buah, sayur, dan jus segar"
            width="900" height="752" fetchpriority="high"
            class="mx-auto w-full max-w-md md:max-w-xl">
    </section>

    {{-- Cara memesan --}}
    <section class="mt-14">
        <h2 class="text-xl font-semibold text-slate-900">Cara memesan</h2>

        <div class="mt-4 grid gap-4 md:grid-cols-3">
            @foreach ([
                ['Hitung kebutuhan kalori', 'Isi data tubuh di kalkulator untuk mengetahui target harian.'],
                ['Pilih menu', 'Telusuri katalog dan pilih menu yang sesuai target Anda.'],
                ['Pesan dan bayar', 'Isi data pengantaran, transfer, lalu unggah bukti bayar.'],
            ] as [$judul, $keterangan])
                <div class="rounded-lg border border-slate-200 p-4">
                    <span class="flex h-7 w-7 items-center justify-center rounded-full bg-aksen-600 text-sm font-semibold text-white">
                        {{ $loop->iteration }}
                    </span>
                    <h3 class="mt-3 font-semibold text-slate-900">{{ $judul }}</h3>
                    <p class="mt-1 text-sm text-slate-600">{{ $keterangan }}</p>
                </div>
            @endforeach
        </div>
    </section>

    {{-- Menu unggulan --}}
    <section class="mt-14">
        <h2 class="text-xl font-semibold text-slate-900">Menu unggulan</h2>

        @if ($menuUnggulan->isEmpty())
            <p class="mt-4 rounded-lg border border-dashed border-slate-300 p-6 text-center text-slate-500">
                Belum ada menu unggulan.
            </p>
        @else
            <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($menuUnggulan as $menu)
                    <x-menu-card :menu="$menu" />
                @endforeach
            </div>
        @endif
    </section>

    {{-- Informasi usaha --}}
    <section class="mt-14 rounded-lg bg-slate-50 p-6">
        <h2 class="text-lg font-semibold text-slate-900">Tentang {{ config('app.name') }}</h2>
        <p class="mt-2 text-slate-600">{{ config('sehatku.tentang') }}</p>

        <dl class="mt-4 grid gap-3 text-sm sm:grid-cols-2">
            <div>
                <dt class="font-medium text-slate-800">Jam operasional</dt>
                <dd class="text-slate-600">{{ config('sehatku.jam_operasional') }}</dd>
            </div>
            <div>
                <dt class="font-medium text-slate-800">Tanya-tanya via WhatsApp</dt>
                <dd>
                    <a href="https://wa.me/{{ config('sehatku.whatsapp') }}" class="text-brand-700 hover:underline">
                        Hubungi kami
                    </a>
                </dd>
            </div>
        </dl>
    </section>
</x-layouts.guest>