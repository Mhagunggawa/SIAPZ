<?php

namespace App\Models;

use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property \Illuminate\Support\Carbon|null $tanggal_surat
 * @property \Illuminate\Support\Carbon|null $tanggal_diterima
 * @property \Illuminate\Support\Carbon|null $pinned_at
 */
class ArsipSuratMasuk extends Model
{
    use SoftDeletes;

    protected $table = 'arsip_surat_masuk';

    protected $fillable = [
        'nomor_surat',
        'tanggal_surat',
        'tanggal_diterima',
        'pengirim',
        'perihal',
        'kategori_surat',
        'lokasi_fisik_berkas',
        'file_surat',
        'link_google_drive',
        'keterangan',
        'is_pinned',
        'pinned_at',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_surat' => 'date',
            'tanggal_diterima' => 'date',
            'is_pinned' => 'boolean',
            'pinned_at' => 'datetime',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function disposisi(): HasMany
    {
        return $this->hasMany(ArsipDisposisi::class, 'surat_masuk_id');
    }

    /**
     * Hitung selisih hari kalender dari tanggal_diterima hingga tanggal hari ini
     * sesuai zona waktu aplikasi, tanpa pernah menghasilkan nilai negatif.
     */
    public function hitungHariSejakDiterima(?CarbonInterface $referenceDate = null): int
    {
        $received = $this->tanggal_diterima;
        if (! $received) {
            return 0;
        }

        $timezone = config('app.timezone', 'Asia/Makassar');
        $today = ($referenceDate
            ? CarbonImmutable::instance($referenceDate)->setTimezone($timezone)
            : Carbon::now($timezone)->toImmutable()
        )->startOfDay();

        $receivedDateStr = $received instanceof DateTimeInterface
            ? $received->format('Y-m-d')
            : (string) $received;

        $receivedDate = CarbonImmutable::parse($receivedDateStr, $timezone)->startOfDay();
        $days = (int) $receivedDate->diff($today)->format('%r%a');

        return max(0, $days);
    }

    /**
     * Tentukan kategori indikator keterlambatan surat masuk secara dinamis.
     *
     * @return array{hari: int, warna: string, label: string, keterangan: string, badge_class: string, icon: string}
     */
    public function hitungIndikatorKeterlambatan(?CarbonInterface $referenceDate = null): array
    {
        $hari = $this->hitungHariSejakDiterima($referenceDate);

        if ($hari < 3) {
            return [
                'hari' => $hari,
                'warna' => 'hijau',
                'label' => 'Baru',
                'keterangan' => 'Baru / Sesuai Waktu',
                'badge_class' => 'badge-selesai',
                'icon' => 'bi-check-circle-fill',
            ];
        }

        if ($hari <= 7) {
            return [
                'hari' => $hari,
                'warna' => 'kuning',
                'label' => 'Menunggu 3–7 Hari',
                'keterangan' => 'Menunggu 3–7 Hari',
                'badge_class' => 'badge-menunggu',
                'icon' => 'bi-clock-history',
            ];
        }

        return [
            'hari' => $hari,
            'warna' => 'merah',
            'label' => 'Segera Tindak Lanjut',
            'keterangan' => 'Segera Tindak Lanjut',
            'badge_class' => 'badge-ditolak',
            'icon' => 'bi-exclamation-triangle-fill',
        ];
    }

    public function getHariSejakDiterimaAttribute(): int
    {
        return $this->hitungHariSejakDiterima();
    }

    public function getIndikatorKeterlambatanAttribute(): array
    {
        return $this->hitungIndikatorKeterlambatan();
    }
}
