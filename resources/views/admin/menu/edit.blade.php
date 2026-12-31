<x-layouts.admin title="Ubah menu">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">Ubah menu</h1>
        <p class="mt-1 text-slate-600">
            <a href="{{ route('admin.menu.index') }}" class="text-brand-700 hover:underline">Menu</a>
            / {{ $menu->nama }}
        </p>
    </div>

    @include('admin.menu._form', ['aksi' => route('admin.menu.update', $menu), 'metode' => 'PUT'])
</x-layouts.admin>