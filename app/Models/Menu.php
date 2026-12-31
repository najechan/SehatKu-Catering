<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Casts\Attribute;
use App\Support\Rupiah;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Support\Gizi;

class Menu extends Model
{
    use HasFactory;
    protected $table = 'menu';

    protected $fillable = [
        'kategori_id', 'nama', 'deskripsi', 'harga', 'kalori',
        'protein', 'karbohidrat', 'lemak', 'foto_utama', 'is_active', 'is_unggulan',
    ];

    protected function casts(): array
    {
        return [
            'harga' => 'integer',
            'kalori' => 'integer',
            'protein' => 'decimal:1',
            'karbohidrat' => 'decimal:1',
            'lemak' => 'decimal:1',
            'is_active' => 'boolean',
            'is_unggulan' => 'boolean',
        ];
    }

    public function kategori(): BelongsTo
    {
        return $this->belongsTo(Kategori::class, 'kategori_id');
    }

    public function foto(): HasMany
    {
        return $this->hasMany(FotoMenu::class, 'menu_id');
    }

    public function detailPesanan(): HasMany
    {
        return $this->hasMany(DetailPesanan::class, 'menu_id');
    }

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

        public function scopeUnggulan(Builder $query): Builder
    {
        return $query->where('is_unggulan', true);
    }

            /** Cari berdasarkan nama. Karakter % dan _ di-escape agar dibaca apa adanya. */
         public function scopeCari(Builder $query, ?string $kata): Builder
    {
        if ($kata === null || $kata === '') {
            return $query;
        }

        $aman = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $kata);

        return $query->whereRaw("menu.nama LIKE ? ESCAPE '!'", ['%' . $aman . '%']);
    }

        public function scopeDiKategori(Builder $query, ?string $slug): Builder
    {
        if ($slug === null || $slug === '') {
            return $query;
        }

        return $query->whereHas('kategori', fn (Builder $q) => $q->where('slug', $slug));
    }

        /** URL foto utama; memakai placeholder jika belum ada foto. */
        protected function fotoUrl(): Attribute
    {
        return Attribute::get(fn () => $this->foto_utama
            ? asset('storage/' . $this->foto_utama)
            : asset('images/menu-placeholder.svg'));
    }

        /** Kalori hasil hitung makro (4/4/9), dipakai untuk peringatan di form admin. */
    protected function kaloriMakro(): Attribute
    {
        return Attribute::get(fn () => Gizi::kaloriDariMakro(
            (float) $this->protein,
            (float) $this->karbohidrat,
            (float) $this->lemak
        ));
    }

        protected function hargaRupiah(): Attribute
    {
        return Attribute::get(fn () => Rupiah::format($this->harga));
    }
}