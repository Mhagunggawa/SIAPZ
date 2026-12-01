<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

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
}
