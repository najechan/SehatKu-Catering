<x-layouts.base title="Dashboard admin">
    <main class="mx-auto max-w-3xl px-4 py-10">
        <x-flash />

        <h1 class="text-2xl font-bold text-slate-900">Dashboard admin</h1>
        <p class="mt-2 text-slate-600">Selamat datang, {{ $pengguna->name }}.</p>
        <p class="mt-1 text-sm text-slate-500">Menu pengelolaan kategori, menu, dan pesanan akan tampil di sini.</p>

        <form method="POST" action="{{ route('admin.logout') }}" class="mt-6">
            @csrf
            <button type="submit"
                    class="rounded-md border border-slate-300 px-4 py-2 text-sm font-medium hover:bg-slate-50">
                Keluar
            </button>
        </form>
    </main>
</x-layouts.base>