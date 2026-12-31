<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Str;

class Kategori extends Model
{
    use HasFactory;
    protected $table = 'kategori';

    protected $fillable = ['nama', 'slug'];

    public function menu(): HasMany
    {
        return $this->hasMany(Menu::class, 'kategori_id');
    }

    /** Satu-satunya tempat aturan pembuatan slug, dipakai form request dan controller. */
    public static function buatSlug(string $nama): string
    {
        return Str::slug($nama);
    }
}