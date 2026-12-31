@props(['title' => null])
<x-layouts.base :title="($title ?? 'Panel') . ' · Admin'">
    <div class="min-h-screen bg-slate-50 md:flex">
        {{-- Bilah atas (ponsel) --}}
        <header class="flex items-center justify-between bg-brand-600 px-4 py-3 text-white md:hidden">
            <span class="font-semibold">SehatKu Admin</span>

            <button type="button" data-nav-toggle aria-controls="sidebar-admin" aria-expanded="false"
                    aria-label="Buka menu admin" class="rounded-md p-2 hover:bg-brand-700">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                     stroke-width="2" class="h-6 w-6" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
                </svg>
            </button>
        </header>

        {{-- Sidebar --}}
        <aside id="sidebar-admin"
               class="hidden w-full flex-col bg-brand-600 text-white md:sticky md:top-0 md:flex md:h-screen md:w-60 md:shrink-0 md:overflow-y-auto">
            <div class="hidden px-6 py-5 text-lg font-bold md:block">SehatKu Admin</div>

            <x-admin.sidebar />
        </aside>

        {{-- Isi halaman --}}
        <div class="min-w-0 flex-1">
            <main class="mx-auto w-full max-w-6xl p-4 md:p-8">
                <x-flash />

                {{ $slot }}
            </main>
        </div>
    </div>
</x-layouts.base>