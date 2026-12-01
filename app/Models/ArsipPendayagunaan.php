<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ArsipPendayagunaan extends Model
{
    protected $table = 'arsip_pendayagunaan';

    protected $fillable = [
        'sub_kategori',
        'program_rkat',
        'jenis_program_id',
        'nomor_arsip',
        'status_proposal',
        'nama_program',
        'nama_mustahik_lembaga',
        'nik',
        'telepon',
        'alamat',
        'lokasi',
        'jenis_bantuan',
        'tanggal_kegiatan',
        'tanggal_laporan_masuk',
        'tanggal_penyerahan',
        'asnaf',
        'nominal_bantuan',
        'jumlah_penerima',
        'catatan',
        'file_dokumen',
        'file_foto_usaha',
        'status_berkas_spj',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_kegiatan' => 'date',
            'tanggal_laporan_masuk' => 'date',
            'tanggal_penyerahan' => 'date',
            'nominal_bantuan' => 'decimal:2',
            'jumlah_penerima' => 'integer',
        ];
    }

    public function jenisProgram(): BelongsTo
    {
        return $this->belongsTo(MasterCategory::class, 'jenis_program_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function lampiranFiles()
    {
        return $this->hasMany(ArsipLampiranFile::class, 'parent_id')->where('parent_type', 'pendayagunaan');
    }

    /**
     * Hitung status kelengkapan dokumentasi sesuai form Pendayagunaan (1 bagian: File Bukti Penyaluran).
     *
     * @return array{filled: int, required: int, complete: bool, label: string, missing: array<int, string>}
     */
    public function kelengkapanBerkas(): array
    {
        $files = $this->relationLoaded('lampiranFiles')
            ? $this->lampiranFiles
            : $this->lampiranFiles()->get();

        $hasBukti = $files->isNotEmpty()
            || !empty($this->file_dokumen)
            || !empty($this->file_foto_usaha);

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
