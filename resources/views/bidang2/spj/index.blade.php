@extends('layouts.app')

@section('title', 'Arsip Surat Pertanggungjawaban (SPJ) - SIAPZ')
@section('page_title', 'Bidang 2: Arsip Surat Pertanggungjawaban (SPJ)')

@section('content')
<div class="container-fluid px-0">
    <!-- Header Title & Action (Solid Hijau BAZNAS, Tanpa Gradient) -->
    <div class="card page-header-card border-0 mb-3 text-white">
        <div class="card-body p-4 text-white">
            <div class="d-md-flex align-items-center justify-content-between">
                <div>
                    <div class="badge bg-warning text-dark mb-2 px-3 py-1 fw-bold" style="font-size: 0.82rem;">
                        <i class="bi bi-file-earmark-check-fill me-1"></i> Pertanggungjawaban Kegiatan
                    </div>
                    <h3 class="fw-bold mb-1 text-white">Arsip Surat Pertanggungjawaban (SPJ / LPJ)</h3>
                    <p class="mb-0 text-white-50 small">Dokumentasi berkas SPJ, kuitansi riil, daftar tanda tangan penerima, dan BAST kegiatan penyaluran selesai.</p>
                </div>
                <div class="mt-3 mt-md-0">
                    @if(auth()->user()->canEditBidang('2'))
                        <button type="button" class="btn btn-gold shadow-sm fw-bold px-3 py-2" data-bs-toggle="modal" data-bs-target="#modalGenerateSpjWord">
                            <i class="bi bi-file-earmark-word-fill me-1.5 text-success fs-6"></i> Susun Dokumen Word SPJ (.docx)
                        </button>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Petunjuk Singkat Penggunaan (Hint Box) -->
    <div class="hint-box mb-4">
        <i class="bi bi-info-circle-fill"></i>
        <div>
            <strong class="d-block mb-1 text-dark">Petunjuk Arsip Dokumen SPJ:</strong>
            <span>Halaman ini merekap seluruh berkas Laporan Pertanggungjawaban (LPJ/SPJ) yang dihimpun dari arsip pendistribusian dan pendayagunaan yang telah tuntas. Anda dapat membuka langsung berkas pindaian (PDF/gambar) untuk memeriksa kelengkapan bukti serah terima dan kuitansi pertanggungjawaban amil.</span>
        </div>
    </div>

    @php
        $canManageStatusBerkas = auth()->check() && auth()->user()->hasRole(['admin', 'pelaksana_pendistribusian', 'pelaksana_pendayagunaan']);
        $totalBerkasCount = $summary['total'] ?? $rows->count();
        $lengkapBerkasCount = $summary['lengkap'] ?? $rows->where('status_berkas', 'lengkap')->count();
        $belumLengkapBerkasCount = $summary['belum_lengkap'] ?? ($totalBerkasCount - $lengkapBerkasCount);
    @endphp

    <!-- Ringkasan Kelengkapan Dokumen SPJ -->
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card card-custom border shadow-xs mb-0 h-100">
                <div class="card-body p-3 d-flex align-items-center gap-3">
                    <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0" style="width: 48px; height: 48px; background-color: #EAF5F0; color: #164D3A;">
                        <i class="bi bi-folder2-open fs-4"></i>
                    </div>
                    <div>
                        <div class="text-muted small fw-semibold">Total Dokumen SPJ Terupload</div>
                        <div class="fs-4 fw-bold text-dark" id="summaryTotalBerkas">{{ $totalBerkasCount }} <span class="fs-6 fw-normal text-muted">Berkas</span></div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card card-custom mb-0 h-100" style="border: 1.5px solid #6EE7B7; background-color: #F0FDF4;">
                <div class="card-body p-3 d-flex align-items-center gap-3">
                    <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0 text-white" style="width: 48px; height: 48px; background-color: #16A34A;">
                        <i class="bi bi-check-circle-fill fs-4"></i>
                    </div>
                    <div>
                        <div class="small fw-bold" style="color: #065F46;">Dokumen Sudah Lengkap</div>
                        <div class="fs-4 fw-bold" style="color: #065F46;" id="summaryLengkapBerkas">{{ $lengkapBerkasCount }} <span class="fs-6 fw-normal">Berkas</span></div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card card-custom mb-0 h-100" style="border: 1.5px solid #FCD34D; background-color: #FFFBEB;">
                <div class="card-body p-3 d-flex align-items-center gap-3">
                    <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0 text-dark" style="width: 48px; height: 48px; background-color: #F59E0B;">
                        <i class="bi bi-exclamation-circle-fill fs-4 text-white"></i>
                    </div>
                    <div>
                        <div class="small fw-bold" style="color: #92400E;">Dokumen Belum Lengkap</div>
                        <div class="fs-4 fw-bold" style="color: #92400E;" id="summaryBelumLengkapBerkas">{{ $belumLengkapBerkasCount }} <span class="fs-6 fw-normal">Berkas</span></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter Bar -->
    <div class="card card-custom mb-4">
        <div class="card-body p-3">
            <form class="row g-2 align-items-center" method="GET">
                <div class="col-md-4">
                    <label class="form-label small fw-bold text-muted mb-1">Cari Kegiatan / Penerima</label>
                    <div class="input-group">
                        <span class="input-group-text bg-white border-end-0 text-muted"><i class="bi bi-search"></i></span>
                        <input class="form-control border-start-0" name="search" value="{{ request('search') }}" placeholder="Cari nama kegiatan atau penerima...">
                    </div>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-bold text-muted mb-1">Status Berkas</label>
                    <select class="form-select" name="status_berkas">
                        <option value="">Semua Status</option>
                        <option value="lengkap" @selected(request('status_berkas') === 'lengkap')>Sudah Lengkap</option>
                        <option value="belum_lengkap" @selected(request('status_berkas') === 'belum_lengkap')>Belum Lengkap</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-bold text-muted mb-1">Bulan Kegiatan</label>
                    <select class="form-select" name="bulan">
                        <option value="">Semua Bulan</option>
                        @for($m=1;$m<=12;$m++)
                            <option value="{{ $m }}" @selected(request('bulan')==$m)>{{ \Carbon\Carbon::create()->month($m)->isoFormat('MMMM') }}</option>
                        @endfor
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-bold text-muted mb-1">Tahun Anggaran</label>
                    <input class="form-control" name="tahun" type="number" value="{{ request('tahun', date('Y')) }}">
                </div>
                <div class="col-md-2 d-flex gap-1 align-items-end pt-3 pt-md-0">
                    <button class="btn btn-baznas w-100" title="Terapkan Filter">
                        <i class="bi bi-filter me-1"></i> Filter
                    </button>
                    @if(request()->hasAny(['search', 'bulan', 'status_berkas']))
                        <a href="{{ route('bidang2.spj.index') }}" class="btn btn-light border" title="Reset Filter">
                            <i class="bi bi-arrow-counterclockwise"></i>
                        </a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    <!-- Table -->
    <div class="card card-custom border shadow-sm mb-4" style="overflow: hidden; border-radius: 12px;">
        <div class="card-header bg-white py-3 border-bottom d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="d-flex align-items-center gap-2">
                <h5 class="fw-bold mb-0 text-dark">
                    <i class="bi bi-file-earmark-check text-success me-2"></i>Daftar Berkas SPJ Terarsip
                </h5>
                <span class="badge bg-light text-dark border px-3 py-1.5">Tahun {{ request('tahun', date('Y')) }}</span>
            </div>

            <!-- Tombol Ekspor Excel Resmi untuk Tabel SPJ -->
            <div class="d-flex flex-wrap align-items-center gap-2">
                <a class="btn btn-sm btn-outline-success fw-semibold px-3 py-1 shadow-xs" href="{{ route('excel.export', 'pendistribusian') }}" title="Ekspor Data SPJ Pendistribusian ke Excel (.xlsx)">
                    <i class="bi bi-file-earmark-excel-fill text-success me-1"></i> Ekspor Excel Distribusi
                </a>
                <a class="btn btn-sm btn-outline-success fw-semibold px-3 py-1 shadow-xs" href="{{ route('excel.export', 'pendayagunaan') }}" title="Ekspor Data SPJ Pendayagunaan ke Excel (.xlsx)">
                    <i class="bi bi-file-earmark-excel-fill text-success me-1"></i> Ekspor Excel Dayaguna
                </a>
            </div>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive w-100" style="overflow-x: auto;">
                <table class="table table-hover table-striped align-middle mb-0 w-100" style="min-width: 1080px;">
                    <thead style="background-color: #14532D;">
                        <tr style="background-color: #14532D; color: #FFFFFF;">
                            <th class="ps-3 py-3 text-white text-nowrap" style="width: 140px; background-color: #14532D !important;">Bidang Program</th>
                            <th class="py-3 text-white text-nowrap" style="width: 200px; background-color: #14532D !important;">No. Registrasi Arsip</th>
                            <th class="py-3 text-white" style="min-width: 180px; background-color: #14532D !important;">Nama Kegiatan Penyaluran</th>
                            <th class="py-3 text-white" style="min-width: 160px; background-color: #14532D !important;">Penerima Manfaat</th>
                            <th class="py-3 text-white text-nowrap" style="width: 125px; background-color: #14532D !important;">Tanggal Kegiatan</th>
                            <th class="text-center py-3 text-white text-nowrap" style="width: 195px; background-color: #14532D !important;">Status Kelengkapan Berkas</th>
                            <th class="text-center pe-3 py-3 text-white text-nowrap" style="width: 280px; background-color: #14532D !important;">Aksi Dokumen</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($rows as $r)
                            @php
                                $stBerkas = $r['status_berkas'] ?? 'belum_lengkap';
                                $isLengkap = ($stBerkas === 'lengkap');
                            @endphp
                            <tr>
                                <td class="ps-3 py-3 text-nowrap">
                                    <span class="badge {{ strtolower($r['module']) === 'pendayagunaan' ? 'bg-success-subtle text-success border-success-subtle' : 'bg-primary-subtle text-primary border-primary-subtle' }} border px-2.5 py-1 fw-bold">
                                        {{ ucfirst($r['module']) }}
                                    </span>
                                </td>
                                <td class="py-3 text-nowrap">
                                    <code class="text-dark font-monospace fw-bold px-2 py-1 bg-light rounded border">{{ $r['number'] }}</code>
                                </td>
                                <td class="py-3">
                                    <div class="fw-bold text-dark fs-6">{{ $r['name'] }}</div>
                                </td>
                                <td class="py-3">
                                    <div class="fw-semibold text-dark">{{ $r['recipient'] }}</div>
                                </td>
                                <td class="py-3 text-nowrap">
                                    <i class="bi bi-calendar3 me-1 text-muted"></i>{{ \Carbon\Carbon::parse($r['date'])->format('d/m/Y') }}
                                </td>
                                <td class="text-center py-3 text-nowrap">
                                    @if($canManageStatusBerkas)
                                        <div class="d-inline-block">
                                            <select class="form-select form-select-sm fw-bold select-status-berkas-spj"
                                                    data-url="{{ route('bidang2.spj.update-status-berkas', [$r['module'], $r['id']]) }}"
                                                    data-prev="{{ $stBerkas }}"
                                                    style="min-height: 34px; width: 175px; cursor: pointer; border-radius: 8px; {{ $isLengkap ? 'background-color: #D1FAE5; color: #065F46; border: 1.5px solid #34D399;' : 'background-color: #FEF3C7; color: #92400E; border: 1.5px solid #FBBF24;' }}"
                                                    title="Pilih status kelengkapan berkas SPJ">
                                                <option value="lengkap" @selected($isLengkap) style="background-color: #FFFFFF; color: #065F46; font-weight: 700;">
                                                    &#10004; Sudah Lengkap
                                                </option>
                                                <option value="belum_lengkap" @selected(!$isLengkap) style="background-color: #FFFFFF; color: #92400E; font-weight: 700;">
                                                    &#9888; Belum Lengkap
                                                </option>
                                            </select>
                                        </div>
                                    @else
                                        @if($isLengkap)
                                            <span class="badge px-3 py-2 fw-bold d-inline-flex align-items-center gap-1.5"
                                                  style="background-color: #D1FAE5; color: #065F46; border: 1px solid #6EE7B7; font-size: 0.82rem;">
                                                <i class="bi bi-check-circle-fill"></i> Sudah Lengkap
                                            </span>
                                        @else
                                            <span class="badge px-3 py-2 fw-bold d-inline-flex align-items-center gap-1.5"
                                                  style="background-color: #FEF3C7; color: #92400E; border: 1px solid #FCD34D; font-size: 0.82rem;">
                                                <i class="bi bi-exclamation-circle-fill"></i> Belum Lengkap
                                            </span>
                                        @endif
                                    @endif
                                </td>
                                <td class="text-center pe-3 py-3 text-nowrap">
                                    <div class="d-inline-flex flex-wrap gap-1.5 justify-content-center align-items-center">
                                        <!-- Preview Dokumen SPJ (Modal Kertas A4 tanpa perlu download) -->
                                        <button type="button"
                                                class="btn btn-sm btn-baznas px-2.5 py-1 shadow-sm fw-bold d-inline-flex align-items-center btn-preview-spj"
                                                data-preview-url="{{ route('bidang2.spj.preview', [$r['module'], $r['id']]) }}"
                                                data-download-url="{{ route('bidang2.spj.export-word', [$r['module'], $r['id']]) }}"
                                                data-number="{{ $r['number'] }}"
                                                data-name="{{ $r['name'] }}"
                                                title="Lihat Pratinjau (Preview) Dokumen SPJ tanpa perlu mengunduh">
                                            <i class="bi bi-file-earmark-richtext-fill me-1 text-warning"></i> Preview
                                        </button>

                                        <!-- Unduh Dokumen Word SPJ (.docx) -->
                                        <a class="btn btn-sm btn-primary px-3 py-1 shadow-sm fw-bold d-inline-flex align-items-center" href="{{ route('bidang2.spj.export-word', [$r['module'], $r['id']]) }}" title="Unduh berkas Word SPJ resmi (.docx)">
                                            <i class="bi bi-file-earmark-word-fill me-1 text-warning"></i> Unduh Word
                                        </a>

                                        <!-- Buka Lampiran Fisik (PDF / Gambar) jika ada file dan bukan Word murni -->
                                        @if(!empty($r['path']))
                                            @php
                                                $ext = strtolower(pathinfo($r['path'], PATHINFO_EXTENSION));
                                                $isWordOnly = in_array($ext, ['doc', 'docx']);
                                            @endphp
                                            @if(!$isWordOnly)
                                                <a class="btn btn-sm btn-outline-success px-2.5 py-1 shadow-xs fw-semibold d-inline-flex align-items-center" href="{{ route('arsip.file', ['path' => $r['path']]) }}" target="_blank" title="Buka berkas lampiran asli (PDF/Gambar)">
                                                    <i class="bi bi-eye me-1"></i> Buka Lampiran
                                                </a>
                                            @endif
                                        @endif

                                        <!-- Import/Upload Word -->
                                        @if(auth()->user()->canEditBidang('2'))
                                            <button type="button" class="btn btn-sm btn-outline-secondary px-2.5 py-1 shadow-xs fw-semibold d-inline-flex align-items-center" data-bs-toggle="modal" data-bs-target="#uploadWordModal{{ $r['module'] }}{{ $r['id'] }}" title="Unggah atau perbarui dokumen Word (.doc/.docx)">
                                                <i class="bi bi-cloud-arrow-up me-1 text-info"></i> Import Word
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center py-5 text-muted">
                                    <i class="bi bi-file-earmark-x fs-2 d-block mb-2 text-muted"></i>
                                    Belum ada berkas dokumen SPJ yang sesuai dengan filter pencarian.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

<!-- Alat Ekspor Excel Berkas SPJ Penyaluran (Jangan Dihapus) -->
<div class="card card-custom p-3 mb-4 border bg-white shadow-xs">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
        <div class="d-flex align-items-center gap-2">
            <span class="badge bg-success-subtle text-success border border-success-subtle px-2.5 py-1.5 fw-bold">
                <i class="bi bi-file-earmark-excel-fill me-1 text-success"></i> Ekspor Data Excel SPJ
            </span>
            <small class="text-muted">Unduh berkas rekapitulasi data SPJ Penyaluran (Pendistribusian & Pendayagunaan) dalam format spreadsheet Excel (.xlsx).</small>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <a class="btn btn-sm btn-outline-success fw-semibold px-3 py-1.5 shadow-xs" href="{{ route('excel.export', 'pendistribusian') }}" title="Unduh rekap SPJ Pendistribusian">
                <i class="bi bi-download me-1"></i> Ekspor Excel Distribusi (.xlsx)
            </a>
            <a class="btn btn-sm btn-outline-success fw-semibold px-3 py-1.5 shadow-xs" href="{{ route('excel.export', 'pendayagunaan') }}" title="Unduh rekap SPJ Pendayagunaan">
                <i class="bi bi-download me-1"></i> Ekspor Excel Dayaguna (.xlsx)
            </a>
        </div>
    </div>
</div>

<!-- Card Fitur Penyusun Dokumen Word SPJ (.docx) -->
@if(auth()->user()->canEditBidang('2'))
<div class="card card-custom border-0 shadow-sm mb-4" style="background: linear-gradient(135deg, #F0FDF4 0%, #FFFFFF 100%); border-left: 5px solid #1E6B52 !important;">
    <div class="card-body p-4">
        <div class="d-md-flex align-items-center justify-content-between gap-3">
            <div class="d-flex align-items-start gap-3">
                <div class="rounded-circle d-flex align-items-center justify-content-center text-white shadow-sm flex-shrink-0" 
                     style="width: 52px; height: 52px; background-color: #164D3A;">
                    <i class="bi bi-file-earmark-word fs-3 text-warning"></i>
                </div>
                <div>
                    <h5 class="fw-bold mb-1" style="color: #164D3A;">
                        Penyusun & Pembuat Dokumen Word SPJ (.docx) Penyaluran
                    </h5>
                    <p class="text-muted small mb-0">
                        Susun berkas pertanggungjawaban penyaluran secara terstruktur dengan melampirkan foto/dokumen untuk kolom <strong>Estimasi, Berita Acara, Proposal, KK & KTP, Kwitansi, dan Dokumentasi Penyaluran</strong> (bisa langsung dari <em>Kamera HP</em> atau <em>Galeri Berkas</em>), serta dapat menambahkan kolom kustom sesuai kebutuhan. Seluruh berkas akan digabungkan menjadi <strong>1 file Word (.docx)</strong> resmi.
                    </p>
                </div>
            </div>
            <div class="mt-3 mt-md-0 flex-shrink-0">
                <button type="button" class="btn btn-baznas fw-bold shadow-sm px-4 py-2" data-bs-toggle="modal" data-bs-target="#modalGenerateSpjWord">
                    <i class="bi bi-camera-fill me-1 text-warning"></i>
                    <i class="bi bi-file-earmark-word-fill me-1"></i> Mulai Susun SPJ (.docx)
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Susun & Buat Dokumen Word SPJ (.docx) -->
<div class="modal fade" id="modalGenerateSpjWord" tabindex="-1" aria-labelledby="modalGenerateSpjWordLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable" style="max-height: 90vh;">
        <form class="modal-content border-0 shadow-lg" id="formGenerateSpjWord" action="{{ route('bidang2.spj.generate-word') }}" method="POST" enctype="multipart/form-data" style="max-height: 90vh; display: flex; flex-direction: column;">
            @csrf
            <div class="modal-header text-white flex-shrink-0" style="background-color: #164D3A;">
                <div>
                    <h5 class="modal-title fw-bold" id="modalGenerateSpjWordLabel">
                        <i class="bi bi-file-earmark-word-fill text-warning me-2"></i>Susun Dokumen Word SPJ Penyaluran (.docx)
                    </h5>
                    <small class="text-white-50">Kompilasi foto & lampiran bukti fisik ke dalam satu format Word resmi BAZNAS Kota Gorontalo</small>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>

            <div class="modal-body p-4 flex-grow-1" style="background-color: #F8FAF9; overflow-y: auto !important; max-height: calc(90vh - 140px);">
                <!-- Bagian 1: Identitas Berkas SPJ -->
                    <div class="card border mb-4 shadow-xs">
                        <div class="card-header bg-white py-2.5 border-bottom">
                            <strong class="text-dark"><i class="bi bi-info-circle-fill text-success me-2"></i>1. Informasi & Identitas Penyaluran</strong>
                        </div>
                        <div class="card-body p-3 bg-white">
                            <div class="row g-3">
                                <div class="col-md-4">
                                    <label class="form-label small fw-bold text-muted mb-1">Modul Penyaluran <span class="text-danger">*</span></label>
                                    <select class="form-select form-select-sm" name="modul" required>
                                        <option value="pendistribusian" selected>Pendistribusian (Konsumtif / Darurat)</option>
                                        <option value="pendayagunaan">Pendayagunaan (Produktif / Pemberdayaan)</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small fw-bold text-muted mb-1">No. Registrasi / Arsip SPJ <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control form-control-sm font-monospace" name="nomor_arsip" value="SPJ/BAZNAS-KTG/{{ date('Y') }}/{{ rand(100,999) }}" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small fw-bold text-muted mb-1">Tanggal Penyaluran <span class="text-danger">*</span></label>
                                    <input type="date" class="form-control form-control-sm" name="tanggal_kegiatan" value="{{ date('Y-m-d') }}" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-bold text-muted mb-1">Nama Kegiatan Penyaluran <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control form-control-sm" name="nama_kegiatan" placeholder="Contoh: Bantuan Sembako Fakir Miskin Korban Bencana" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-bold text-muted mb-1">Penerima Manfaat / Lembaga <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control form-control-sm" name="nama_penerima" placeholder="Contoh: Warga Kelurahan Dungingi (25 KK)" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small fw-bold text-muted mb-1">Total Anggaran Realisasi (Rp)</label>
                                    <input type="text" class="form-control form-control-sm" name="total_anggaran" placeholder="Contoh: 15.000.000">
                                </div>
                                <div class="col-md-8">
                                    <label class="form-label small fw-bold text-muted mb-1">Keterangan Tambahan (Opsional)</label>
                                    <input type="text" class="form-control form-control-sm" name="keterangan" placeholder="Catatan singkat pelaksanaan kegiatan...">
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Bagian 2: Kolom-Kolom Lampiran Berkas & Foto -->
                    <div class="card border shadow-xs mb-3">
                        <div class="card-header bg-white py-2.5 border-bottom d-flex align-items-center justify-content-between">
                            <div>
                                <strong class="text-dark"><i class="bi bi-camera-fill text-success me-2"></i>2. Lampiran Bukti Fisik & Dokumentasi (Kamera & Galeri)</strong>
                            </div>
                            <button type="button" class="btn btn-sm btn-outline-success fw-semibold" id="btnAddSpjSection">
                                <i class="bi bi-plus-circle-fill me-1"></i> Tambah Kolom Kategori Baru
                            </button>
                        </div>
                        <div class="card-body p-3 bg-light">
                            <div class="alert alert-info py-2 small mb-3 border-0 shadow-xs" style="background-color: #EBF5FF; color: #1E429F;">
                                <i class="bi bi-info-circle-fill me-1"></i>
                                <strong>Petunjuk Unggah:</strong> Setiap kolom dapat diisi dengan mengambil foto langsung dari <strong>Kamera</strong> atau memilih foto dari <strong>Galeri</strong> ponsel/komputer Anda. Anda dapat memilih beberapa foto sekaligus untuk setiap kolom.
                            </div>

                            <!-- Container Kolom-Kolom Dinamis -->
                            <div id="spjSectionsContainer" class="d-flex flex-column gap-3">
                                <!-- Kolom default akan di-generate via JavaScript -->
                            </div>
                        </div>
                    </div>

                    <!-- Bagian 3: Opsi Simpan ke Database -->
                    <div class="form-check form-switch bg-white p-3 rounded border">
                        <input class="form-check-input ms-0 me-2" type="checkbox" role="switch" id="checkSimpanKeArsip" name="simpan_ke_arsip" value="1" checked>
                        <label class="form-check-label fw-semibold text-dark" for="checkSimpanKeArsip">
                            Simpan data ini ke dalam Daftar Berkas SPJ Terarsip di sistem SIAPZ secara otomatis
                        </label>
                        <div class="text-muted small ps-4">Jika dicentang atau tombol <strong>Simpan ke Berkas SPJ</strong> diklik, dokumen Word SPJ yang dibuat akan otomatis tersimpan di riwayat arsip pendistribusian/pendayagunaan.</div>
                    </div>
                    <input type="hidden" name="action_type" id="hiddenActionType" value="save">
                </div>

                <div class="modal-footer bg-white border-top flex-shrink-0 d-flex justify-content-between align-items-center">
                    <button type="button" class="btn btn-light border btn-sm px-3" data-bs-dismiss="modal">
                        <i class="bi bi-x-lg me-1"></i> Batal
                    </button>
                    <div class="d-flex flex-wrap gap-2">
                        <!-- Tombol Simpan ke Daftar Berkas SPJ Terarsip -->
                        <button type="submit" class="btn btn-success btn-sm px-3 fw-bold shadow-sm" id="btnSubmitSaveSpj" onclick="document.getElementById('hiddenActionType').value='save'">
                            <i class="bi bi-save2-fill me-1"></i> Simpan ke Berkas SPJ
                        </button>
                        <!-- Tombol Unduh File Word (.docx) Langsung -->
                        <button type="submit" class="btn btn-baznas btn-sm px-3 fw-bold shadow-sm" id="btnSubmitGenerateWord" onclick="document.getElementById('hiddenActionType').value='download'">
                            <i class="bi bi-file-earmark-word-fill me-1 text-warning"></i> Unduh File Word (.docx)
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
@endif

<!-- Modal Live Kamera Langsung (Buka Kamera Otomatis) -->
<div class="modal fade" id="modalLiveCameraCapture" tabindex="-1" aria-labelledby="modalLiveCameraLabel" aria-hidden="true" style="z-index: 1070;">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow-2xl bg-dark text-white rounded-4 overflow-hidden">
            <div class="modal-header border-0 bg-black bg-opacity-75 py-2.5 px-3 d-flex justify-content-between align-items-center">
                <div class="d-flex align-items-center gap-2">
                    <span class="badge bg-danger rounded-circle p-1 animate-pulse">●</span>
                    <h6 class="modal-title fw-bold mb-0 text-white" id="modalLiveCameraLabel">
                        <i class="bi bi-camera-fill text-warning me-1.5"></i>Kamera Langsung — <span id="cameraSectionTitle">Ambil Foto Lampiran</span>
                    </h6>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <button type="button" class="btn btn-sm btn-outline-light py-1 px-2.5 border-opacity-25" id="btnSwitchCamera" title="Ganti Kamera Depan/Belakang">
                        <i class="bi bi-arrow-repeat me-1"></i> Ganti Kamera
                    </button>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
            </div>

            <div class="modal-body p-0 position-relative bg-black d-flex align-items-center justify-content-center" style="min-height: 420px; max-height: 65vh; overflow: hidden;">
                <!-- Video Stream Viewfinder -->
                <video id="cameraLiveVideo" autoplay playsinline muted class="w-100 h-100 object-fit-contain" style="max-height: 60vh; background-color: #000000;"></video>

                <!-- Flash Overlay Effect -->
                <div id="cameraFlashOverlay" class="position-absolute top-0 start-0 w-100 h-100 bg-white opacity-0" style="transition: opacity 0.12s ease; pointer-events: none; z-index: 5;"></div>

                <!-- Viewfinder Guide Frame -->
                <div class="position-absolute top-50 start-50 translate-middle border border-warning border-opacity-50 rounded-3" style="width: 82%; height: 75%; box-shadow: 0 0 0 9999px rgba(0,0,0,0.35); pointer-events: none; z-index: 4;">
                    <div class="position-absolute top-0 start-0 p-2 text-warning small fw-semibold" style="text-shadow: 0 1px 3px rgba(0,0,0,0.8);">
                        <i class="bi bi-aspect-ratio me-1"></i>Arahkan kamera ke berkas fisik SPJ
                    </div>
                </div>

                <!-- Hidden Canvas for Snapshot Processing -->
                <canvas id="cameraCaptureCanvas" class="d-none"></canvas>

                <!-- Feedback Toast inside camera -->
                <div id="cameraCaptureFeedback" class="position-absolute bottom-3 start-50 translate-middle-x badge bg-success text-white py-2 px-3 shadow-lg fs-6 d-none" style="z-index: 10;">
                    <i class="bi bi-check-circle-fill me-1.5"></i> Foto Berhasil Diambil!
                </div>
            </div>

            <div class="modal-footer border-0 bg-black bg-opacity-75 py-3 px-4 d-flex justify-content-between align-items-center">
                <span class="text-white-50 small" id="cameraPhotoCountBadge">
                    <i class="bi bi-images me-1"></i> <span id="cameraPhotoCount" class="fw-bold text-warning">0</span> foto terambil di sesi ini
                </span>

                <!-- Tombol Shutter Utama -->
                <button type="button" class="btn btn-warning btn-lg rounded-pill px-4 py-2 shadow-lg fw-bold d-inline-flex align-items-center gap-2" id="btnTriggerCameraShutter" style="font-size: 1.05rem;">
                    <i class="bi bi-camera-fill fs-5"></i>
                    <span>AMBIL FOTO</span>
                </button>

                <!-- Tombol Selesai -->
                <button type="button" class="btn btn-success fw-bold px-3 py-2 shadow-sm" data-bs-dismiss="modal" id="btnFinishCameraSession">
                    <i class="bi bi-check2-circle me-1"></i> Selesai
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Modals Upload Word (di luar tabel, ID unik: module + id) -->
    @foreach($rows as $r)
        @if(auth()->user()->canEditBidang('2'))
        <div class="modal fade" id="uploadWordModal{{ $r['module'] }}{{ $r['id'] }}" tabindex="-1" aria-labelledby="uploadWordModalLabel{{ $r['module'] }}{{ $r['id'] }}" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <form method="POST" action="{{ route('bidang2.spj.import-word', [$r['module'], $r['id']]) }}" enctype="multipart/form-data">
                        @csrf
                        <div class="modal-header bg-primary text-white">
                            <h5 class="modal-title" id="uploadWordModalLabel{{ $r['module'] }}{{ $r['id'] }}">
                                <i class="bi bi-file-earmark-word-fill me-2"></i>Import Dokumen Word SPJ
                            </h5>
                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                            <div class="mb-3">
                                <label class="form-label small fw-bold text-muted">No. Arsip: <code class="text-dark">{{ $r['number'] }}</code></label>
                                <label class="form-label small fw-bold text-muted d-block mt-1">Kegiatan: {{ $r['name'] }}</label>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-bold text-muted" for="word_file{{ $r['module'] }}{{ $r['id'] }}">Pilih File Word (.doc / .docx)</label>
                                <input type="file" class="form-control" id="word_file{{ $r['module'] }}{{ $r['id'] }}" name="word_file" accept=".doc,.docx" required>
                                <div class="form-text">Maksimal 15MB. Format: .doc atau .docx</div>
                            </div>
                            @error('word_file')
                                <div class="alert alert-danger py-2 small mb-0">
                                    <i class="bi bi-exclamation-circle me-1"></i>{{ $message }}
                                </div>
                            @enderror
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                            <button type="submit" class="btn btn-baznas btn-sm">
                                <i class="bi bi-cloud-arrow-up-fill me-1"></i> Unggah Dokumen Word
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        @endif
    @endforeach

    <!-- Modal Preview Dokumen SPJ (Tampilan Lembar Kertas A4 Persis File Word) -->
    <div class="modal fade" id="modalPreviewSpjDoc" tabindex="-1" aria-labelledby="modalPreviewSpjDocLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-scrollable" style="max-width: 960px;">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 12px; overflow: hidden;">
                <div class="modal-header text-white py-2.5 px-4 d-flex align-items-center justify-content-between" style="background-color: #164D3A;">
                    <div class="d-flex align-items-center gap-2">
                        <i class="bi bi-file-earmark-richtext-fill text-warning fs-4"></i>
                        <div>
                            <h6 class="modal-title fw-bold mb-0 text-white" id="modalPreviewSpjDocLabel">
                                Preview Dokumen SPJ — <span id="previewSpjNumber" class="text-warning font-monospace"></span>
                            </h6>
                            <small class="text-white-50" id="previewSpjSubtitle">Tampilan pratinjau dokumen sesuai format unduhan Word (.docx)</small>
                        </div>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <button type="button" class="btn btn-sm btn-light fw-bold px-3" id="btnPrintPreviewSpj" title="Cetak Dokumen SPJ">
                            <i class="bi bi-printer-fill text-dark me-1"></i> Cetak / Print
                        </button>
                        <a href="#" class="btn btn-sm btn-gold fw-bold px-3" id="btnDownloadPreviewSpj" title="Unduh File Word (.docx)">
                            <i class="bi bi-file-earmark-word-fill me-1"></i> Unduh Word (.docx)
                        </a>
                        <button type="button" class="btn-close btn-close-white ms-1" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                </div>
                <div class="modal-body p-3 p-md-4" style="background-color: #525659; max-height: 78vh; overflow-y: auto;">
                    <!-- Loading Spinner -->
                    <div id="previewSpjLoading" class="text-center py-5 text-white">
                        <div class="spinner-border text-warning mb-3" role="status" style="width: 2.5rem; height: 2.5rem;"></div>
                        <div class="fw-semibold">Menyiapkan tampilan lembar dokumen SPJ...</div>
                    </div>

                    <!-- Lembar Kertas A4 -->
                    <div id="previewSpjPaper" class="mx-auto bg-white shadow-lg d-none"
                         style="max-width: 210mm; min-height: 297mm; padding: 18mm 20mm; font-family: 'Times New Roman', Times, serif; color: #000000; font-size: 11pt; line-height: 1.5; border-radius: 2px;">
                    </div>
                </div>
                <div class="modal-footer bg-light py-2 px-4 d-flex justify-content-between align-items-center">
                    <span class="text-muted small">
                        <i class="bi bi-info-circle me-1"></i>Tampilan di atas sama dengan isi dokumen Word (.docx) ketika diunduh.
                    </span>
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-sm btn-outline-dark fw-semibold" id="btnPrintPreviewSpjFooter">
                            <i class="bi bi-printer me-1"></i> Cetak / Print
                        </button>
                        <a href="#" class="btn btn-sm btn-primary fw-bold" id="btnDownloadPreviewSpjFooter">
                            <i class="bi bi-download me-1"></i> Unduh Word (.docx)
                        </a>
                        <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Tutup</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    // Handler perubahan Status Kelengkapan Berkas SPJ (Pelaksana Distribusi, Pelaksana Dayaguna, Admin)
    const statusSelects = document.querySelectorAll('.select-status-berkas-spj');
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';

    function applyStatusSelectStyle(selectEl, statusVal) {
        if (statusVal === 'lengkap') {
            selectEl.style.backgroundColor = '#D1FAE5';
            selectEl.style.color = '#065F46';
            selectEl.style.border = '1.5px solid #34D399';
        } else {
            selectEl.style.backgroundColor = '#FEF3C7';
            selectEl.style.color = '#92400E';
            selectEl.style.border = '1.5px solid #FBBF24';
        }
    }

    function recalculateSummaryCounters() {
        const allSelects = document.querySelectorAll('.select-status-berkas-spj');
        if (!allSelects.length) return;
        let lengkap = 0;
        let belum = 0;
        allSelects.forEach(s => {
            if (s.value === 'lengkap') lengkap++;
            else belum++;
        });
        const elLengkap = document.getElementById('summaryLengkapBerkas');
        const elBelum = document.getElementById('summaryBelumLengkapBerkas');
        if (elLengkap) elLengkap.innerHTML = `${lengkap} <span class="fs-6 fw-normal">Berkas</span>`;
        if (elBelum) elBelum.innerHTML = `${belum} <span class="fs-6 fw-normal">Berkas</span>`;
    }

    statusSelects.forEach(selectEl => {
        selectEl.addEventListener('change', function () {
            const newStatus = this.value;
            const prevStatus = this.dataset.prev || 'belum_lengkap';
            const url = this.dataset.url;

            applyStatusSelectStyle(this, newStatus);
            this.disabled = true;

            fetch(url, {
                method: 'PATCH',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify({ status_berkas_spj: newStatus })
            })
            .then(res => {
                if (!res.ok) throw new Error('Gagal memperbarui status');
                return res.json();
            })
            .then(data => {
                this.dataset.prev = newStatus;
                recalculateSummaryCounters();
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        toast: true,
                        position: 'top-end',
                        icon: 'success',
                        title: data.message || 'Status berkas berhasil diperbarui',
                        showConfirmButton: false,
                        timer: 2200,
                        timerProgressBar: true
                    });
                }
            })
            .catch(() => {
                this.value = prevStatus;
                applyStatusSelectStyle(this, prevStatus);
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        toast: true,
                        position: 'top-end',
                        icon: 'error',
                        title: 'Gagal menyimpan perubahan status berkas.',
                        showConfirmButton: false,
                        timer: 2500
                    });
                }
            })
            .finally(() => {
                this.disabled = false;
            });
        });
    });

    // Handler Modal Preview Dokumen SPJ (Tampilan Kertas A4)
    const previewModalEl = document.getElementById('modalPreviewSpjDoc');
    const previewPaperEl = document.getElementById('previewSpjPaper');
    const previewLoadingEl = document.getElementById('previewSpjLoading');
    const previewNumEl = document.getElementById('previewSpjNumber');
    const previewSubEl = document.getElementById('previewSpjSubtitle');
    const btnDlTop = document.getElementById('btnDownloadPreviewSpj');
    const btnDlFoot = document.getElementById('btnDownloadPreviewSpjFooter');
    const btnPrintTop = document.getElementById('btnPrintPreviewSpj');
    const btnPrintFoot = document.getElementById('btnPrintPreviewSpjFooter');

    document.querySelectorAll('.btn-preview-spj').forEach(btn => {
        btn.addEventListener('click', function () {
            const previewUrl = this.dataset.previewUrl;
            const downloadUrl = this.dataset.downloadUrl;
            const docNum = this.dataset.number || '';
            const docName = this.dataset.name || '';

            if (previewNumEl) previewNumEl.textContent = docNum;
            if (previewSubEl) previewSubEl.textContent = docName;
            if (btnDlTop) btnDlTop.href = downloadUrl;
            if (btnDlFoot) btnDlFoot.href = downloadUrl;

            if (previewPaperEl) {
                previewPaperEl.innerHTML = '';
                previewPaperEl.classList.add('d-none');
            }
            if (previewLoadingEl) {
                previewLoadingEl.classList.remove('d-none');
            }

            if (previewModalEl && typeof bootstrap !== 'undefined') {
                const bsModal = bootstrap.Modal.getOrCreateInstance(previewModalEl);
                bsModal.show();
            }

            fetch(previewUrl, {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(res => {
                if (!res.ok) throw new Error('Gagal memuat pratinjau dokumen');
                return res.json();
            })
            .then(data => {
                if (previewLoadingEl) previewLoadingEl.classList.add('d-none');
                if (previewPaperEl) {
                    previewPaperEl.innerHTML = data.html || '<div class="text-center text-muted py-5">Isi dokumen tidak tersedia.</div>';
                    previewPaperEl.classList.remove('d-none');
                }
            })
            .catch(() => {
                if (previewLoadingEl) previewLoadingEl.classList.add('d-none');
                if (previewPaperEl) {
                    previewPaperEl.innerHTML = '<div class="alert alert-danger mb-0">Gagal memuat pratinjau dokumen SPJ. Silakan gunakan tombol Unduh Word.</div>';
                    previewPaperEl.classList.remove('d-none');
                }
            });
        });
    });

    function printSpjPreviewPaper() {
        if (!previewPaperEl || previewPaperEl.classList.contains('d-none')) return;
        const printWin = window.open('', '_blank', 'width=900,height=750');
        if (!printWin) return;
        const docTitle = previewNumEl ? previewNumEl.textContent : 'SPJ';
        printWin.document.write(`<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Cetak SPJ - ${docTitle}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            font-family: 'Times New Roman', Times, serif;
            color: #000;
            font-size: 11pt;
            line-height: 1.5;
            padding: 15mm;
            background: #fff;
        }
        table { width: 100%; border-collapse: collapse; }
        img { max-width: 100%; height: auto; }
        @media print {
            body { padding: 0; }
            .spj-page-break { page-break-before: always; border: none !important; margin: 0 !important; }
            iframe { display: none; }
        }
    </style>
</head>
<body>
    ${previewPaperEl.innerHTML}
    <script>
        window.onload = function() {
            setTimeout(function() { window.print(); }, 350);
        };
    <\/script>
</body>
</html>`);
        printWin.document.close();
    }

    btnPrintTop?.addEventListener('click', printSpjPreviewPaper);
    btnPrintFoot?.addEventListener('click', printSpjPreviewPaper);

    const defaultSections = [
        { title: 'Estimasi (RAB)', desc: 'Rincian estimasi anggaran belanja dan kebutuhan penyaluran' },
        { title: 'Berita Acara (BAST)', desc: 'Berita acara serah terima bantuan ZIS' },
        { title: 'Proposal Kegiatan', desc: 'Lembar proposal permohonan kegiatan penyaluran' },
        { title: 'KK dan KTP', desc: 'Identitas kartu keluarga dan KTP penerima manfaat / mustahik' },
        { title: 'Kwitansi Penyaluran', desc: 'Kwitansi bukti kas keluar dan tanda terima dana / barang' },
        { title: 'Dokumentasi Penyaluran', desc: 'Foto-foto dokumentasi penyerahan bantuan di lokasi kegiatan' }
    ];

    const container = document.getElementById('spjSectionsContainer');
    const btnAdd = document.getElementById('btnAddSpjSection');
    const form = document.getElementById('formGenerateSpjWord');

    if (!container) return;

    let sectionIndexCounter = 0;
    const sectionDataTransfers = {};

    function renderSection(title = '', desc = '', isRemovable = false) {
        const id = sectionIndexCounter++;
        sectionDataTransfers[id] = new DataTransfer();

        const secCard = document.createElement('div');
        secCard.className = 'card border bg-white shadow-xs p-3 section-card';
        secCard.dataset.id = id;

        secCard.innerHTML = `
            <div class="d-flex align-items-center justify-content-between mb-2">
                <div class="d-flex align-items-center gap-2 flex-grow-1 me-2">
                    <span class="badge bg-success-subtle text-success border border-success-subtle fw-bold section-num">Kolom ${id + 1}</span>
                    <input type="text" class="form-control form-control-sm fw-bold text-dark section-title-input" value="${title}" placeholder="Nama Kolom Kategori (misal: Kwitansi)" style="max-width: 320px;" required>
                    <input type="text" class="form-control form-control-sm text-muted d-none d-md-block section-desc-input" value="${desc}" placeholder="Keterangan singkat kategori...">
                </div>
                <div class="d-flex align-items-center gap-2">
                    <span class="badge bg-light text-muted border photo-counter" id="counter_${id}">0 Foto</span>
                    ${isRemovable ? `<button type="button" class="btn btn-sm btn-outline-danger btn-remove-section p-1 px-2" title="Hapus Kolom"><i class="bi bi-trash"></i></button>` : ''}
                </div>
            </div>

            <!-- Tombol Kamera & Galeri -->
            <div class="d-flex flex-wrap gap-2 mb-2 pt-2 border-top">
                <!-- Tombol Kamera Langsung (Buka Kamera Otomatis) -->
                <button type="button" class="btn btn-sm btn-outline-success d-inline-flex align-items-center gap-1.5 px-3 py-1.5 shadow-xs btn-open-camera" data-id="${id}">
                    <i class="bi bi-camera-fill text-success fs-6"></i>
                    <span>Ambil dari Kamera</span>
                </button>
                <input type="file" accept="image/*" capture="environment" class="d-none input-camera-fallback" data-id="${id}">

                <!-- Tombol Galeri (multiple) -->
                <label class="btn btn-sm btn-outline-primary d-inline-flex align-items-center gap-1.5 px-3 py-1.5 shadow-xs" style="cursor: pointer;">
                    <i class="bi bi-images text-primary fs-6"></i>
                    <span>Pilih dari Galeri</span>
                    <input type="file" accept="image/*" multiple class="d-none input-gallery" data-id="${id}">
                </label>
            </div>

            <!-- Preview Grid Thumbnails -->
            <div class="preview-grid d-flex flex-wrap gap-2 mt-1" id="preview_${id}"></div>
        `;

        container.appendChild(secCard);

        const btnCamera = secCard.querySelector('.btn-open-camera');
        const cameraFallback = secCard.querySelector('.input-camera-fallback');
        const galleryInput = secCard.querySelector('.input-gallery');
        const btnRemove = secCard.querySelector('.btn-remove-section');

        btnCamera.addEventListener('click', function () {
            openLiveCamera(id);
        });

        function handleFiles(files) {
            for (let i = 0; i < files.length; i++) {
                sectionDataTransfers[id].items.add(files[i]);
            }
            updatePreviewForId(id);
        }

        cameraFallback.addEventListener('change', function () {
            if (this.files.length > 0) {
                handleFiles(this.files);
                this.value = '';
            }
        });

        galleryInput.addEventListener('change', function () {
            if (this.files.length > 0) {
                handleFiles(this.files);
                this.value = '';
            }
        });

        if (btnRemove) {
            btnRemove.addEventListener('click', function () {
                delete sectionDataTransfers[id];
                secCard.remove();
                renumberSections();
            });
        }
    }

    function updatePreviewForId(id) {
        const previewGrid = document.getElementById(`preview_${id}`);
        const counterBadge = document.getElementById(`counter_${id}`);
        if (!previewGrid || !counterBadge) return;

        previewGrid.innerHTML = '';
        const dt = sectionDataTransfers[id];
        if (!dt) return;

        counterBadge.textContent = `${dt.files.length} Foto`;
        counterBadge.className = dt.files.length > 0 
            ? 'badge bg-success-subtle text-success border border-success-subtle fw-bold' 
            : 'badge bg-light text-muted border';

        for (let i = 0; i < dt.files.length; i++) {
            const file = dt.files[i];
            const thumb = document.createElement('div');
            thumb.className = 'position-relative border rounded p-1 bg-white shadow-xs';
            thumb.style.width = '88px';
            thumb.style.height = '88px';

            const img = document.createElement('img');
            img.src = URL.createObjectURL(file);
            img.className = 'w-100 h-100 rounded object-fit-cover';

            const btnDel = document.createElement('button');
            btnDel.type = 'button';
            btnDel.className = 'btn btn-danger btn-sm p-0 position-absolute top-0 end-0 rounded-circle d-flex align-items-center justify-content-center';
            btnDel.style.width = '20px';
            btnDel.style.height = '20px';
            btnDel.style.transform = 'translate(30%, -30%)';
            btnDel.innerHTML = '&times;';
            btnDel.title = 'Hapus foto';

            btnDel.onclick = (e) => {
                e.preventDefault();
                removeFileFromDt(id, i);
                updatePreviewForId(id);
            };

            thumb.appendChild(img);
            thumb.appendChild(btnDel);
            previewGrid.appendChild(thumb);
        }
    }

    // Live Camera Manager
    let currentCameraStream = null;
    let activeCameraSectionId = null;
    let currentFacingMode = 'environment';
    let cameraPhotosCount = 0;

    function openLiveCamera(sectionId) {
        activeCameraSectionId = sectionId;
        cameraPhotosCount = 0;
        const countEl = document.getElementById('cameraPhotoCount');
        if (countEl) countEl.textContent = '0';
        
        const card = document.querySelector(`.section-card[data-id="${sectionId}"]`);
        const titleInput = card ? card.querySelector('.section-title-input') : null;
        const sectionName = titleInput ? titleInput.value : 'Lampiran';
        const modalTitle = document.getElementById('cameraSectionTitle');
        if (modalTitle) modalTitle.textContent = sectionName;

        const cameraModalEl = document.getElementById('modalLiveCameraCapture');
        const cameraModal = bootstrap.Modal.getOrCreateInstance(cameraModalEl);
        cameraModal.show();

        startCameraStream();
    }

    async function startCameraStream() {
        stopCameraStream();
        const video = document.getElementById('cameraLiveVideo');
        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            triggerCameraFallback();
            return;
        }

        try {
            const constraints = {
                video: {
                    facingMode: { ideal: currentFacingMode },
                    width: { ideal: 1920 },
                    height: { ideal: 1080 }
                },
                audio: false
            };
            const stream = await navigator.mediaDevices.getUserMedia(constraints);
            currentCameraStream = stream;
            video.srcObject = stream;
            video.play();
        } catch (err) {
            console.warn('getUserMedia ideal failed, retrying basic video constraint:', err);
            try {
                const stream = await navigator.mediaDevices.getUserMedia({ video: true, audio: false });
                currentCameraStream = stream;
                video.srcObject = stream;
                video.play();
            } catch (err2) {
                console.error('Kamera tidak dapat diakses:', err2);
                triggerCameraFallback();
            }
        }
    }

    function triggerCameraFallback() {
        alert('Kamera langsung browser tidak dapat diakses otomatis. Mengalihkan ke opsi pemilih kamera perangkat.');
        const cameraModalEl = document.getElementById('modalLiveCameraCapture');
        bootstrap.Modal.getInstance(cameraModalEl)?.hide();
        const card = document.querySelector(`.section-card[data-id="${activeCameraSectionId}"]`);
        card?.querySelector('.input-camera-fallback')?.click();
    }

    function stopCameraStream() {
        if (currentCameraStream) {
            currentCameraStream.getTracks().forEach(track => track.stop());
            currentCameraStream = null;
        }
        const video = document.getElementById('cameraLiveVideo');
        if (video) video.srcObject = null;
    }

    // Shutter button click
    document.getElementById('btnTriggerCameraShutter')?.addEventListener('click', function () {
        const video = document.getElementById('cameraLiveVideo');
        const canvas = document.getElementById('cameraCaptureCanvas');
        if (!video || !video.videoWidth || activeCameraSectionId === null) return;

        canvas.width = video.videoWidth;
        canvas.height = video.videoHeight;
        const ctx = canvas.getContext('2d');
        ctx.drawImage(video, 0, 0, canvas.width, canvas.height);

        // Visual flash effect
        const flash = document.getElementById('cameraFlashOverlay');
        if (flash) {
            flash.classList.remove('opacity-0');
            flash.classList.add('opacity-100');
            setTimeout(() => {
                flash.classList.remove('opacity-100');
                flash.classList.add('opacity-0');
            }, 120);
        }

        canvas.toBlob(function (blob) {
            if (!blob) return;
            const now = new Date();
            const timeStr = `${now.getHours()}${now.getMinutes()}${now.getSeconds()}`;
            const fileName = `Kamera_SPJ_${timeStr}_${Math.floor(Math.random() * 1000)}.jpg`;
            const file = new File([blob], fileName, { type: 'image/jpeg' });

            if (sectionDataTransfers[activeCameraSectionId]) {
                sectionDataTransfers[activeCameraSectionId].items.add(file);
                updatePreviewForId(activeCameraSectionId);

                cameraPhotosCount++;
                const countBadge = document.getElementById('cameraPhotoCount');
                if (countBadge) countBadge.textContent = cameraPhotosCount;

                // Feedback Toast
                const feedback = document.getElementById('cameraCaptureFeedback');
                if (feedback) {
                    feedback.classList.remove('d-none');
                    setTimeout(() => feedback.classList.add('d-none'), 1200);
                }
            }
        }, 'image/jpeg', 0.92);
    });

    // Cleanup camera when modal is closed
    document.getElementById('modalLiveCameraCapture')?.addEventListener('hidden.bs.modal', function () {
        stopCameraStream();
    });

    // Switch camera (front/back)
    document.getElementById('btnSwitchCamera')?.addEventListener('click', function () {
        currentFacingMode = (currentFacingMode === 'environment') ? 'user' : 'environment';
        startCameraStream();
    });

    function removeFileFromDt(secId, fileIndex) {
        const dt = sectionDataTransfers[secId];
        const newDt = new DataTransfer();
        for (let i = 0; i < dt.files.length; i++) {
            if (i !== fileIndex) {
                newDt.items.add(dt.files[i]);
            }
        }
        sectionDataTransfers[secId] = newDt;
    }

    function renumberSections() {
        const cards = container.querySelectorAll('.section-card');
        cards.forEach((c, idx) => {
            const badge = c.querySelector('.section-num');
            if (badge) badge.textContent = `Kolom ${idx + 1}`;
        });
    }

    // Populate default 6 sections
    defaultSections.forEach(s => renderSection(s.title, s.desc, false));

    // Dynamic section addition
    btnAdd?.addEventListener('click', function () {
        renderSection('', '', true);
    });

    // Form submission: inject staged files into request
    form?.addEventListener('submit', function (e) {
        const cards = container.querySelectorAll('.section-card');
        cards.forEach((card, index) => {
            const id = card.dataset.id;
            const titleInput = card.querySelector('.section-title-input');
            const descInput = card.querySelector('.section-desc-input');
            const dt = sectionDataTransfers[id];

            // Title
            let hiddenTitle = card.querySelector(`.hidden-title-${index}`);
            if (!hiddenTitle) {
                hiddenTitle = document.createElement('input');
                hiddenTitle.type = 'hidden';
                hiddenTitle.className = `hidden-title-${index}`;
                hiddenTitle.name = `sections[${index}][title]`;
                card.appendChild(hiddenTitle);
            }
            hiddenTitle.value = titleInput?.value || `Kategori ${index + 1}`;

            // Description
            let hiddenDesc = card.querySelector(`.hidden-desc-${index}`);
            if (!hiddenDesc) {
                hiddenDesc = document.createElement('input');
                hiddenDesc.type = 'hidden';
                hiddenDesc.className = `hidden-desc-${index}`;
                hiddenDesc.name = `sections[${index}][description]`;
                card.appendChild(hiddenDesc);
            }
            hiddenDesc.value = descInput?.value || '';

            // Real file input
            let hiddenFileInput = card.querySelector(`.hidden-file-${index}`);
            if (!hiddenFileInput) {
                hiddenFileInput = document.createElement('input');
                hiddenFileInput.type = 'file';
                hiddenFileInput.className = `hidden-file-${index} d-none`;
                hiddenFileInput.name = `sections[${index}][images][]`;
                hiddenFileInput.multiple = true;
                card.appendChild(hiddenFileInput);
            }

            if (dt && dt.files) {
                hiddenFileInput.files = dt.files;
            }
        });

        // Tampilkan indikator proses
        const actionType = document.getElementById('hiddenActionType')?.value || 'save';
        const btnSave = document.getElementById('btnSubmitSaveSpj');
        const btnWord = document.getElementById('btnSubmitGenerateWord');

        if (actionType === 'save') {
            if (btnSave) {
                btnSave.disabled = true;
                btnSave.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span> Menyimpan ke Berkas SPJ...';
            }
        } else {
            if (btnWord) {
                btnWord.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span> Menyiapkan File Word...';
                setTimeout(() => {
                    btnWord.innerHTML = '<i class="bi bi-file-earmark-word-fill me-1 text-warning"></i> Unduh File Word (.docx)';
                }, 4000);
            }
        }
    });
});
</script>
@endpush
@endsection


