@php
    $kelasInput = 'w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-brand-600 focus:outline-none focus:ring-1 focus:ring-brand-600';
@endphp

<x-layouts.admin title="Ubah kategori">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">Ubah kategori</h1>
        <p class="mt-1 text-slate-600">
            <a href="{{ route('admin.kategori.index') }}" class="text-brand-700 hover:underline">Kategori menu</a>
            / {{ $kategori->nama }}
        </p>
    </div>

    <form method="POST" action="{{ route('admin.kategori.update', $kategori) }}" data-kirim-sekali
          class="mt-6 max-w-md space-y-4 rounded-lg border border-slate-200 bg-white p-5">
        @csrf
        @method('PUT')

        <x-field name="nama" label="Nama kategori"
                 hint="Slug saat ini: {{ $kategori->slug }}. Slug ikut berubah mengikuti nama.">
            <input id="nama" type="text" name="nama" value="{{ old('nama', $kategori->nama) }}" maxlength="100"
                   required class="{{ $kelasInput }}">
        </x-field>

        <div class="flex flex-wrap gap-3">
            <button type="submit"
                    class="rounded-md bg-brand-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-brand-700">
                Simpan perubahan
            </button>
            <a href="{{ route('admin.kategori.index') }}"
               class="rounded-md border border-slate-300 px-5 py-2.5 text-sm font-semibold hover:bg-slate-50">
                Batal
            </a>
        </div>
    </form>
</x-layouts.admin>