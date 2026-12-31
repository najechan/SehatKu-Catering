<x-layouts.admin title="Tambah menu">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">Tambah menu</h1>
        <p class="mt-1 text-slate-600">
            <a href="{{ route('admin.menu.index') }}" class="text-brand-700 hover:underline">Menu</a>
            / Tambah menu baru
        </p>
    </div>

    @include('admin.menu._form', ['aksi' => route('admin.menu.store'), 'metode' => 'POST'])
</x-layouts.admin>