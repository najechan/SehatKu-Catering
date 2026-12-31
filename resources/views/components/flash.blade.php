@php
    $galatKeranjang = $errors->getBag('keranjang')->all();
@endphp

@if (session('sukses'))
    <div class="mb-4 rounded-md border border-brand-600/30 bg-brand-50 px-4 py-3 text-sm text-brand-700" role="status">
        {{ session('sukses') }}
    </div>
@endif

@if (session('peringatan'))
    <div class="mb-4 rounded-md border border-amber-500/40 bg-amber-50 px-4 py-3 text-sm text-amber-900" role="alert">
        {{ session('peringatan') }}
    </div>
@endif

@if (session('galat'))
    <div class="mb-4 rounded-md border border-aksen-600/30 bg-aksen-50 px-4 py-3 text-sm text-aksen-700" role="alert">
        {{ session('galat') }}
    </div>
@endif

@if ($galatKeranjang)
    <div class="mb-4 rounded-md border border-aksen-600/30 bg-aksen-50 px-4 py-3 text-sm text-aksen-700" role="alert">
        @foreach ($galatKeranjang as $pesan)
            <p>{{ $pesan }}</p>
        @endforeach
    </div>
@endif