<footer class="border-t border-slate-200 bg-slate-50">
    <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-2 px-4 py-6 text-sm text-slate-600">
        <p>&copy; {{ date('Y') }} {{ config('app.name') }} &middot; {{ config('sehatku.kota') }}</p>
        <a href="https://wa.me/{{ config('sehatku.whatsapp') }}" class="font-medium text-brand-700 hover:underline">
            Hubungi via WhatsApp
        </a>
    </div>
</footer>