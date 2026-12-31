@php
    $kelasInput = 'w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-brand-600 focus:outline-none focus:ring-1 focus:ring-brand-600';
@endphp

<x-layouts.base title="Masuk admin">
    <main class="flex min-h-screen items-center justify-center bg-slate-50 px-4 py-10">
        <div class="w-full max-w-md rounded-xl border border-slate-200 bg-white p-8 shadow-sm">
            <x-flash />

            <div class="flex items-center gap-3">
                <span class="inline-block h-10 w-10 rounded-full bg-brand-600"></span>
                <h1 class="text-2xl font-bold text-brand-700">SehatKu Admin</h1>
            </div>

            <p class="mt-3 text-slate-600">Masuk untuk mengelola menu dan pesanan.</p>

            <form method="POST" action="{{ route('admin.login.store') }}" data-kirim-sekali class="mt-6 space-y-4">
                @csrf

                <x-field name="email" label="Email">
                    <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus
                           autocomplete="username" class="{{ $kelasInput }}">
                </x-field>

                <x-field name="password" label="Kata sandi">
                    <input id="password" type="password" name="password" required
                           autocomplete="current-password" class="{{ $kelasInput }}">
                </x-field>

                <button type="submit"
                        class="w-full rounded-md bg-brand-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-brand-700">
                    Masuk
                </button>
            </form>

            <a href="{{ route('menu.index') }}" class="mt-5 inline-block text-sm text-brand-700 hover:underline">
                Kembali ke halaman menu
            </a>
        </div>
    </main>
</x-layouts.base>