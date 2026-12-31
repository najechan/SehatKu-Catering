<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Support\Rupiah;
use Illuminate\Support\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Pesanan extends Model
{
    use HasFactory;
    
    public const MENUNGGU_PEMBAYARAN = 'menunggu_pembayaran';
    public const DIPROSES = 'diproses';
    public const DIANTAR = 'diantar';
    public const SELESAI = 'selesai';
    public const DIBATALKAN = 'dibatalkan';

    public const DAFTAR_STATUS = [
        self::MENUNGGU_PEMBAYARAN => 'Menunggu pembayaran',
        self::DIPROSES => 'Diproses',
        self::DIANTAR => 'Diantar',
        self::SELESAI => 'Selesai',
        self::DIBATALKAN => 'Dibatalkan',
    ];

    /** Status yang dihitung di rekap dapur per tanggal antar. */
    public const STATUS_UNTUK_REKAP = [self::DIPROSES, self::DIANTAR, self::SELESAI];

    /** Urutan tahapan pesanan yang berjalan normal (untuk tampilan status). */
    public const TAHAPAN = [self::MENUNGGU_PEMBAYARAN, self::DIPROSES, self::DIANTAR, self::SELESAI];

    protected $table = 'pesanan';

    protected $fillable = [
        'kode_pesanan', 'nama_pemesan', 'no_hp', 'alamat', 'tanggal_antar',
        'total_harga', 'total_kalori', 'status', 'bukti_bayar',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_antar' => 'date',
            'total_harga' => 'integer',
            'total_kalori' => 'integer',
        ];
    }

    public function detail(): HasMany
    {
        return $this->hasMany(DetailPesanan::class, 'pesanan_id');
    }

    public function getLabelStatusAttribute(): string
    {
        return self::DAFTAR_STATUS[$this->status] ?? $this->status;
    }

    public function bisaUnggahBukti(): bool
    {
        return $this->status === self::MENUNGGU_PEMBAYARAN;
    }

        public static function tanggalAntarPalingCepat(): Carbon
    {
        return now()->addDays((int) config('sehatku.min_hari_sebelum_antar'))->startOfDay();
    }

    public static function tanggalAntarPalingLambat(): Carbon
    {
        return now()->addDays((int) config('sehatku.maks_hari_di_muka'))->startOfDay();
    }

    /** Teks konfirmasi pesanan untuk dikirim ke WhatsApp UMKM (butuh relasi detail.menu). */
    public function ringkasanWhatsApp(): string
    {
        $daftar = $this->detail
            ->map(fn ($detail) => "- {$detail->menu->nama} x{$detail->jumlah}")
            ->implode("\n");

        return "Halo, saya {$this->nama_pemesan}.\n"
            . "Pesanan {$this->kode_pesanan}\n"
            . "Tanggal antar: {$this->tanggal_antar->translatedFormat('j F Y')}\n"
            . "{$daftar}\n"
            . 'Total: ' . Rupiah::format($this->total_harga);
    }

}