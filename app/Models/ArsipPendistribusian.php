<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class ArsipPendistribusian extends Model
{
    protected $table = 'arsip_pendistribusian';

    protected $fillable = [
        'sub_kategori',
        'program_rkat',
        'nomor_arsip',
        'status_proposal',
        'nama_kegiatan',
        'tanggal_kegiatan',
        'tanggal_penyaluran',
        'tanggal_laporan_kejadian',
        'jenis_bencana_id',
        'nama_bencana',
        'program_manual',
        'asal_proposal',
        'deskripsi_kejadian',
        'asnaf',
        'desil',
        'nama_penerima_kelompok',
        'jumlah_kk_jiwa',
        'lokasi_kegiatan',
        'alamat',
        'anggaran_satuan',
        'jumlah_paket_kk',
        'total_anggaran',
        'sumber_dana',
        'file_bast',
        'file_lpj',
        'status_berkas_spj',
        'keterangan',
        'is_pinned',
        'pinned_at',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_kegiatan' => 'date',
            'tanggal_penyaluran' => 'date',
            'tanggal_laporan_kejadian' => 'date',
            'anggaran_satuan' => 'decimal:2',
            'total_anggaran' => 'decimal:2',
            'jumlah_kk_jiwa' => 'integer',
            'jumlah_paket_kk' => 'integer',
            'is_pinned' => 'boolean',
            'pinned_at' => 'datetime',
        ];
    }

    public function jenisBencana(): BelongsTo
    {
        return $this->belongsTo(MasterCategory::class, 'jenis_bencana_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function lampiranFiles()
    {
        return $this->hasMany(ArsipLampiranFile::class, 'parent_id')->where('parent_type', 'pendistribusian');
    }

    /**
     * Scope data pendistribusian yang masuk ke laporan Bidang 3:
     * - Semua arsip berstatus 'selesai' pada periode tersebut, ATAU
     * - Semua data RLHB (Rumah Layak Huni BAZNAS) pada periode tersebut.
     */
    public function scopeForBidang3($query, int $tahun, $bulan = null)
    {
        return $query->where(function ($q) {
            $q->where('status_proposal', 'selesai')
              ->orWhere('sub_kategori', 'rlhb')
              ->orWhereRaw('LOWER(nama_kegiatan) LIKE ?', ['%rlhb%'])
              ->orWhereRaw("LOWER(COALESCE(nama_bencana, '')) LIKE ?", ['%rlhb%'])
              ->orWhereRaw('LOWER(nama_kegiatan) LIKE ?', ['%rumah layak huni%']);
        })->where(function ($q) use ($tahun, $bulan) {
            $q->where(function ($sq) use ($tahun, $bulan) {
                $sq->whereNotNull('tanggal_penyaluran')->whereYear('tanggal_penyaluran', $tahun);
                if ($bulan) {
                    $sq->whereMonth('tanggal_penyaluran', $bulan);
                }
            })->orWhere(function ($sq) use ($tahun, $bulan) {
                $sq->whereNull('tanggal_penyaluran')->whereYear('tanggal_kegiatan', $tahun);
                if ($bulan) {
                    $sq->whereMonth('tanggal_kegiatan', $bulan);
                }
            });
        });
    }

    public function isRlhb(): bool
    {
        $keg = mb_strtolower((string) $this->nama_kegiatan);
        $bnc = mb_strtolower((string) $this->nama_bencana);
        return $this->sub_kategori === 'rlhb'
            || str_contains($keg, 'rlhb')
            || str_contains($bnc, 'rlhb')
            || str_contains($keg, 'rumah layak huni');
    }

    /**
     * Hitung status kelengkapan dokumentasi sesuai jenis bantuan pada form:
     * - Bantuan Bencana (kemanusiaan_bencana): 2 bagian (Foto Bukti Bencana & Foto Bukti Penyaluran)
     * - Jenis lainnya (paket_logistik, rlhb, dakwah_advokasi, kesehatan_darurat): 1 bagian (Bukti Penyaluran)
     *
     * @return array{filled: int, required: int, complete: bool, label: string, missing: array<int, string>}
     */
    public function kelengkapanBerkas(): array
    {
        $files = $this->relationLoaded('lampiranFiles')
            ? $this->lampiranFiles
            : $this->lampiranFiles()->get();

        if ($this->sub_kategori === 'kemanusiaan_bencana') {
            $hasBencana = $files->contains(fn ($f) => $f->file_title === 'Foto Bukti Bencana');
            $hasPenyaluran = $files->contains(fn ($f) => $f->file_title === 'Foto Bukti Penyaluran');

            $filled = ($hasBencana ? 1 : 0) + ($hasPenyaluran ? 1 : 0);
            $missing = [];
            if (!$hasBencana) {
                $missing[] = 'Foto Bukti Bencana';
            }
            if (!$hasPenyaluran) {
                $missing[] = 'Foto Bukti Penyaluran';
            }

            return [
                'filled'   => $filled,
                'required' => 2,
                'complete' => $filled >= 2,
                'label'    => $filled >= 2 ? 'Lengkap (2/2)' : "Belum Lengkap ({$filled}/2)",
                'missing'  => $missing,
            ];
        }

        $hasBukti = $files->isNotEmpty()
            || !empty($this->file_bast)
            || !empty($this->file_lpj);

        $filled = $hasBukti ? 1 : 0;

        return [
            'filled'   => $filled,
            'required' => 1,
            'complete' => $filled >= 1,
            'label'    => $filled >= 1 ? 'Lengkap (1/1)' : 'Belum Lengkap (0/1)',
            'missing'  => $filled >= 1 ? [] : ['File Bukti Penyaluran'],
        ];
    }
}
