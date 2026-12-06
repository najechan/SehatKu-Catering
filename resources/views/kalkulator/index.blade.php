@use('App\Services\KalkulatorKalori')
@use('App\Support\Angka')

@php
    $kelasInput = 'w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-brand-600 focus:outline-none focus:ring-1 focus:ring-brand-600';
    $nilai = fn (string $kunci) => old($kunci, $input[$kunci] ?? '');
@endphp

<x-layouts.guest title="Kalkulator kalori">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">Kalkulator kalori</h1>
        <p class="mt-1 text-slate-600">Hitung estimasi kebutuhan energi harian Anda, lalu lihat menu yang sesuai.</p>
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-[22rem_1fr]">
        {{-- Form data tubuh --}}
        <form method="POST" action="{{ route('kalkulator.hitung') }}"
              class="space-y-4 self-start rounded-lg border border-slate-200 p-5">
            @csrf
            <h2 class="text-lg font-semibold text-slate-900">Data tubuh Anda</h2>

            <x-field name="jenis_kelamin" label="Jenis kelamin">
                <select id="jenis_kelamin" name="jenis_kelamin" required class="{{ $kelasInput }}">
                    <option value="">Pilih jenis kelamin</option>
                    @foreach (KalkulatorKalori::JENIS_KELAMIN as $kunci => $label)
                        <option value="{{ $kunci }}" @selected($nilai('jenis_kelamin') === $kunci)>{{ $label }}</option>
                    @endforeach
                </select>
            </x-field>

            <div class="grid grid-cols-2 gap-4">
                <x-field name="usia" label="Usia (tahun)">
                    <input id="usia" type="number" name="usia" value="{{ $nilai('usia') }}"
                           min="15" max="80" required class="{{ $kelasInput }}">
                </x-field>

                <x-field name="berat" label="Berat badan (kg)">
                    <input id="berat" type="text" inputmode="decimal" name="berat" value="{{ $nilai('berat') }}"
                           required class="{{ $kelasInput }}">
                </x-field>
            </div>

            <x-field name="tinggi" label="Tinggi badan (cm)" hint="Berat dan tinggi boleh memakai koma, misalnya 55,5.">
                <input id="tinggi" type="text" inputmode="decimal" name="tinggi" value="{{ $nilai('tinggi') }}"
                       required class="{{ $kelasInput }}">
            </x-field>

            <x-field name="aktivitas" label="Tingkat aktivitas">
                <select id="aktivitas" name="aktivitas" required class="{{ $kelasInput }}">
                    <option value="">Pilih tingkat aktivitas</option>
                    @foreach (KalkulatorKalori::AKTIVITAS as $kunci => $data)
                        <option value="{{ $kunci }}" @selected($nilai('aktivitas') === $kunci)>{{ $data['label'] }}</option>
                    @endforeach
                </select>
            </x-field>

            <x-field name="tujuan" label="Tujuan">
                <select id="tujuan" name="tujuan" required class="{{ $kelasInput }}">
                    <option value="">Pilih tujuan</option>
                    @foreach (KalkulatorKalori::TUJUAN as $kunci => $data)
                        <option value="{{ $kunci }}" @selected($nilai('tujuan') === $kunci)>{{ $data['label'] }}</option>
                    @endforeach
                </select>
            </x-field>

            <button type="submit"
                    class="w-full rounded-md bg-aksen-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-aksen-700">
                Hitung kebutuhan kalori
            </button>
        </form>

        {{-- Hasil dan rekomendasi --}}
        <div class="space-y-6">
            <section class="rounded-lg border border-slate-200 p-5">
                <h2 class="text-lg font-semibold text-slate-900">Hasil estimasi</h2>

                @if ($hasil)
                    <dl class="mt-4 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                        <div class="rounded-lg bg-amber-50 p-3">
                            <dt class="text-xs text-slate-600">BMR</dt>
                            <dd class="mt-1 text-xl font-bold text-slate-900">{{ Angka::bulat($hasil->bmr) }} kkal</dd>
                        </div>
                        <div class="rounded-lg bg-brand-50 p-3">
                            <dt class="text-xs text-slate-600">TDEE</dt>
                            <dd class="mt-1 text-xl font-bold text-slate-900">{{ Angka::bulat($hasil->tdee) }} kkal</dd>
                        </div>
                        <div class="rounded-lg bg-brand-100 p-3">
                            <dt class="text-xs text-slate-600">Target harian</dt>
                            <dd class="mt-1 text-xl font-bold text-slate-900">{{ Angka::bulat($hasil->targetHarian) }} kkal</dd>
                            <dd class="mt-1 text-xs text-slate-600">{{ $labelTujuan }}</dd>
                        </div>
                        <div class="rounded-lg bg-yellow-100 p-3">
                            <dt class="text-xs text-slate-600">Target per kali makan</dt>
                            <dd class="mt-1 text-xl font-bold text-slate-900">&plusmn; {{ Angka::bulat($hasil->targetPerMakan) }} kkal</dd>
                            <dd class="mt-1 text-xs text-slate-600">dari {{ KalkulatorKalori::MAKAN_PER_HARI }} kali makan per hari</dd>
                        </div>
                    </dl>
                @else
                    <p class="mt-2 text-sm text-slate-500">
                        Isi data tubuh Anda di samping, lalu tekan "Hitung kebutuhan kalori".
                    </p>
                @endif

                <p class="mt-4 rounded-md bg-amber-50 px-3 py-2 text-sm text-amber-900" role="note">
                    Catatan: hasil ini adalah estimasi untuk populasi umum dan bukan saran medis.
                    Untuk kebutuhan khusus, konsultasikan dengan ahli gizi atau dokter.
                </p>
            </section>

            @if ($hasil)
                <section class="rounded-lg border border-slate-200 p-5">
                    <h2 class="text-lg font-semibold text-slate-900">
                        Menu yang sesuai ({{ $rentang[0] }}&ndash;{{ $rentang[1] }} kkal per kali makan)
                    </h2>

                    @if ($rekomendasi->isEmpty())
                        <p class="mt-3 text-sm text-slate-500">
                            Belum ada menu yang cocok untuk target ini.
                            @if (Route::has('menu.index'))
                                <a href="{{ route('menu.index') }}" class="text-brand-700 hover:underline">Lihat semua menu</a>
                            @endif
                        </p>
                    @else
                        <ul class="mt-2 divide-y divide-slate-100">
                            @foreach ($rekomendasi as $menu)
                                <li class="flex items-center gap-3 py-3">
                                    <img src="{{ $menu->foto_url }}" alt="" loading="lazy"
                                         class="h-12 w-12 rounded-md object-cover">

                                    <div class="min-w-0 flex-1">
                                        @if (Route::has('menu.show'))
                                            <a href="{{ route('menu.show', $menu) }}"
                                               class="font-medium text-slate-900 hover:underline">{{ $menu->nama }}</a>
                                        @else
                                            <span class="font-medium text-slate-900">{{ $menu->nama }}</span>
                                        @endif
                                        <p class="text-sm text-slate-500">{{ $menu->kalori }} kkal &middot; {{ $menu->harga_rupiah }}</p>
                                    </div>

                                    @if (Route::has('keranjang.tambah'))
                                        <form method="POST" action="{{ route('keranjang.tambah') }}">
                                            @csrf
                                            <input type="hidden" name="menu_id" value="{{ $menu->id }}">
                                            <input type="hidden" name="jumlah" value="1">
                                            <button type="submit"
                                                    class="rounded-md border border-slate-300 px-3 py-1.5 text-sm font-medium hover:bg-slate-50">
                                                Tambah
                                            </button>
                                        </form>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </section>
            @endif
        </div>
    </div>
</x-layouts.guest>