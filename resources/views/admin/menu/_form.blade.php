@use('App\Support\Angka')

@php
    $kelasInput = 'w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-brand-600 focus:outline-none focus:ring-1 focus:ring-brand-600';
    $kelasFile = 'block w-full text-sm text-slate-600 file:mr-3 file:rounded-md file:border-0 file:bg-brand-50 file:px-3 file:py-2 file:text-sm file:font-medium file:text-brand-700 hover:file:bg-brand-100';
    $maksFotoMb = intdiv((int) config('sehatku.maks_foto_kb'), 1024);
    $maksGaleri = (int) config('sehatku.maks_galeri');
    $nilaiGizi = fn (string $kolom) => old($kolom, $menu->exists ? Angka::ringkas($menu->{$kolom}) : '');
@endphp

<form method="POST" action="{{ $aksi }}" enctype="multipart/form-data" data-kirim-sekali data-form-gizi
      data-toleransi="{{ config('sehatku.toleransi_kalori_persen') }}"
      class="mt-6 space-y-5 rounded-lg border border-slate-200 bg-white p-5">
    @csrf
    @if ($metode !== 'POST')
        @method($metode)
    @endif

    <div class="grid gap-4 md:grid-cols-2">
        <x-field name="nama" label="Nama menu">
            <input id="nama" type="text" name="nama" value="{{ old('nama', $menu->nama) }}" maxlength="150"
                   required class="{{ $kelasInput }}">
        </x-field>

        <x-field name="kategori_id" label="Kategori">
            <select id="kategori_id" name="kategori_id" required class="{{ $kelasInput }}">
                <option value="">Pilih kategori</option>
                @foreach ($daftarKategori as $kategori)
                    <option value="{{ $kategori->id }}"
                            @selected((string) old('kategori_id', $menu->kategori_id) === (string) $kategori->id)>
                        {{ $kategori->nama }}
                    </option>
                @endforeach
            </select>
        </x-field>

        <x-field name="harga" label="Harga (Rp)" hint="Angka saja tanpa titik, misalnya 32000.">
            <input id="harga" type="number" inputmode="numeric" name="harga" value="{{ old('harga', $menu->harga) }}"
                   min="1000" required class="{{ $kelasInput }}">
        </x-field>

        <x-field name="kalori" label="Kalori (kkal)">
            <input id="kalori" type="number" inputmode="numeric" name="kalori" value="{{ old('kalori', $menu->kalori) }}"
                   min="1" required class="{{ $kelasInput }}">
        </x-field>
    </div>

    <div class="grid gap-4 sm:grid-cols-3">
        <x-field name="protein" label="Protein (g)">
            <input id="protein" type="text" inputmode="decimal" name="protein" value="{{ $nilaiGizi('protein') }}"
                   required class="{{ $kelasInput }}">
        </x-field>

        <x-field name="karbohidrat" label="Karbohidrat (g)">
            <input id="karbohidrat" type="text" inputmode="decimal" name="karbohidrat" value="{{ $nilaiGizi('karbohidrat') }}"
                   required class="{{ $kelasInput }}">
        </x-field>

        <x-field name="lemak" label="Lemak (g)">
            <input id="lemak" type="text" inputmode="decimal" name="lemak" value="{{ $nilaiGizi('lemak') }}"
                   required class="{{ $kelasInput }}">
        </x-field>
    </div>

    <p data-gizi-hint aria-live="polite" class="-mt-2 text-xs text-slate-500"></p>

    <x-field name="deskripsi" label="Deskripsi">
        <textarea id="deskripsi" name="deskripsi" rows="3" maxlength="1000"
                  placeholder="Tulis deskripsi singkat menu" class="{{ $kelasInput }}">{{ old('deskripsi', $menu->deskripsi) }}</textarea>
    </x-field>

    <div class="grid gap-5 md:grid-cols-2">
        <x-field name="foto_utama" label="Foto utama"
                 :hint="'Satu foto, JPG atau PNG, maksimal ' . $maksFotoMb . ' MB.'">
            @if ($menu->exists && $menu->foto_utama)
                <img src="{{ $menu->foto_url }}" alt="Foto utama {{ $menu->nama }}"
                     class="mb-2 h-28 w-40 rounded-md border border-slate-200 object-cover">
                <label class="mb-2 flex items-center gap-2 text-sm text-slate-600">
                    <input type="checkbox" name="hapus_foto_utama" value="1"
                           class="h-4 w-4 rounded border-slate-300 text-brand-600">
                    Hapus foto utama (kembali ke gambar bawaan)
                </label>
            @endif

            <input id="foto_utama" type="file" name="foto_utama" accept=".jpg,.jpeg,.png,image/jpeg,image/png"
                   class="{{ $kelasFile }}">
        </x-field>

        <x-field name="galeri" label="Galeri foto"
                 :hint="'Boleh memilih beberapa foto sekaligus. JPG atau PNG, maksimal ' . $maksFotoMb . ' MB per foto, total galeri maksimal ' . $maksGaleri . ' foto.'">
            @if ($menu->exists && $menu->foto->isNotEmpty())
                <ul class="mb-3 grid grid-cols-3 gap-2 sm:grid-cols-4">
                    @foreach ($menu->foto as $foto)
                        <li class="rounded-md border border-slate-200 p-1.5 text-xs">
                            <img src="{{ $foto->url }}" alt="Foto galeri {{ $loop->iteration }}"
                                 class="aspect-square w-full rounded object-cover">
                            <label class="mt-1 flex items-center gap-1.5 text-slate-600">
                                <input type="checkbox" name="hapus_foto[]" value="{{ $foto->id }}"
                                       @checked(in_array((string) $foto->id, array_map('strval', (array) old('hapus_foto', [])), true))
                                       class="h-3.5 w-3.5 rounded border-slate-300 text-brand-600">
                                Hapus
                            </label>
                        </li>
                    @endforeach
                </ul>
            @endif

            <input id="galeri" type="file" name="galeri[]" multiple accept=".jpg,.jpeg,.png,image/jpeg,image/png"
                   class="{{ $kelasFile }}">

            @foreach ($errors->get('galeri.*') as $pesanFoto)
                @foreach ($pesanFoto as $pesan)
                    <p class="mt-1 text-sm text-aksen-600">{{ $pesan }}</p>
                @endforeach
            @endforeach
        </x-field>
    </div>

    <div class="flex flex-wrap gap-6">
        <label class="inline-flex items-center gap-2 text-sm text-slate-700">
            <input type="hidden" name="is_active" value="0">
            <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $menu->is_active ?? true))
                   class="h-4 w-4 rounded border-slate-300 text-brand-600">
            Tampilkan di katalog (aktif)
        </label>

        <label class="inline-flex items-center gap-2 text-sm text-slate-700">
            <input type="hidden" name="is_unggulan" value="0">
            <input type="checkbox" name="is_unggulan" value="1" @checked(old('is_unggulan', $menu->is_unggulan ?? false))
                   class="h-4 w-4 rounded border-slate-300 text-brand-600">
            Menu unggulan (tampil di beranda, maksimal tiga)
        </label>
    </div>

    <div class="flex flex-wrap gap-3">
        <button type="submit"
                class="rounded-md bg-aksen-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-aksen-700">
            Simpan menu
        </button>
        <a href="{{ route('admin.menu.index') }}"
           class="rounded-md border border-slate-300 px-5 py-2.5 text-sm font-semibold hover:bg-slate-50">
            Batal
        </a>
    </div>
</form>