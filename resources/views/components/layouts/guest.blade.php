@props(['title' => null])
<x-layouts.base :title="$title">
    <div class="flex min-h-screen flex-col">
        <x-navbar />
        <main class="mx-auto w-full max-w-6xl flex-1 px-4 py-8">
            <x-flash />
            {{ $slot }}
        </main>
        <x-footer />
    </div>
</x-layouts.base>