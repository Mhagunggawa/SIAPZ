@extends('layouts.app')

@section('title', 'Kotak Sampah (Recycle Bin) Bidang 4 - SIAPZ')
@section('page_title', 'Bidang 4: Kotak Sampah (Recycle Bin)')

@section('content')
<div class="container-fluid px-0">
    <!-- Header Title & Action -->
    <div class="card page-header-card border-0 mb-3 text-white">
        <div class="card-body p-4 text-white">
            <div class="d-md-flex align-items-center justify-content-between gap-3">
                <div>
                    <div class="badge bg-warning text-dark mb-2 px-3 py-1 fw-bold" style="font-size: 0.82rem;">
                        <i class="bi bi-trash3-fill me-1"></i> Pengamanan Arsip Persuratan
                    </div>
                    <h3 class="fw-bold mb-1 text-white">Kotak Sampah (Recycle Bin) Bidang 4</h3>
                    <p class="mb-0 text-white-50 small">
                        Menampung sementara Surat Masuk, Surat Keluar, Lembar Disposisi, dan Dokumen SK/SOP yang dihapus dari tabel utama.
                    </p>
                </div>
                <div class="mt-3 mt-md-0 d-flex flex-wrap gap-2">
                    @if($isAdmin && $counts['all'] > 0)
                        <form action="{{ route('bidang4.recycle-bin.empty') }}" method="POST"
                              onsubmit="return confirm('PERHATIAN: Seluruh data pada kotak sampah yang tampil ({{ $jenis === 'all' ? $counts['all'] : ($counts[$jenis] ?? 0) }} data) beserta berkas fisiknya akan DIHAPUS PERMANEN dan tidak dapat dipulihkan. Lanjutkan?');">
                            @csrf
                            @method('DELETE')
                            <input type="hidden" name="jenis" value="{{ $jenis }}">
                            <button type="submit" class="btn btn-danger btn-sm fw-bold shadow-sm px-3">
                                <i class="bi bi-trash-fill me-1"></i> Kosongkan Sampah Permanen
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Petunjuk Penggunaan -->
    <div class="hint-box mb-4">
        <i class="bi bi-shield-lock-fill"></i>
        <div>
            <strong class="d-block mb-1 text-dark">Aturan Penghapusan Sementara &amp; Permanen:</strong>
            <span>
                Data yang dihapus dari tabel utama Bidang 4 hanya disembunyikan sementara (<em>soft delete</em>) dan dapat <strong>dipulihkan (Restore)</strong> kapan saja.
                @if($isAdmin)
                    Sebagai <strong>Admin</strong>, Anda memiliki akses penuh untuk <strong>Memulihkan</strong> atau <strong>Menghapus Permanen</strong> data dari sistem.
                @else
                    Anda dapat <strong>Memulihkan (Restore)</strong> data kembali ke tabel utama. Aksi <strong>Hapus Permanen</strong> hanya dapat dilakukan oleh <strong>Admin</strong>.
                @endif
            </span>
        </div>
    </div>

    <!-- Filter Kategori Tabs & Search -->
    <div class="card card-custom mb-4">
        <div class="card-body p-3">
            <div class="d-flex flex-wrap gap-2 mb-3 pb-2 border-bottom">
                @php
                    $tabs = [
                        'all'          => ['label' => 'Semua Data', 'icon' => 'bi-layers-fill'],
                        'surat_masuk'  => ['label' => 'Surat Masuk', 'icon' => 'bi-inbox-fill'],
                        'surat_keluar' => ['label' => 'Surat Keluar', 'icon' => 'bi-send-check-fill'],
                        'disposisi'    => ['label' => 'Lembar Disposisi', 'icon' => 'bi-journal-check'],
                        'dokumen'      => ['label' => 'Dokumen SK & SOP', 'icon' => 'bi-file-earmark-text-fill'],
                    ];
                @endphp
                @foreach($tabs as $tKey => $tMeta)
                    <a href="{{ route('bidang4.recycle-bin.index', ['jenis' => $tKey, 'search' => $search]) }}"
                       class="btn btn-sm rounded-pill px-3 py-1.5 fw-semibold {{ $jenis === $tKey ? 'btn-baznas fw-bold shadow-sm' : 'btn-light border text-dark' }}">
                        <i class="bi {{ $tMeta['icon'] }} me-1"></i> {{ $tMeta['label'] }}
                        <span class="badge {{ $jenis === $tKey ? 'bg-warning text-dark' : 'bg-secondary-subtle text-dark' }} ms-1">
                            {{ $counts[$tKey] ?? 0 }}
                        </span>
                    </a>
                @endforeach
            </div>

            <form method="GET" action="{{ route('bidang4.recycle-bin.index') }}" class="row g-2 align-items-center">
                <input type="hidden" name="jenis" value="{{ $jenis }}">
                <div class="col-md-10">
                    <div class="input-group">
                        <span class="input-group-text bg-white border-end-0 text-muted"><i class="bi bi-search"></i></span>
                        <input type="text" name="search" value="{{ $search }}" class="form-control border-start-0" placeholder="Cari nomor surat, perihal, pengirim/tujuan, atau judul dokumen di kotak sampah...">
                    </div>
                </div>
                <div class="col-md-2 d-flex gap-1">
                    <button type="submit" class="btn btn-baznas w-100">
                        <i class="bi bi-search me-1"></i> Cari
                    </button>
                    @if($search !== '' || $jenis !== 'all')
                        <a href="{{ route('bidang4.recycle-bin.index') }}" class="btn btn-light border" title="Reset">
                            <i class="bi bi-arrow-counterclockwise"></i>
                        </a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    <!-- Table Kotak Sampah -->
    <div class="card card-custom border-0 shadow-sm mb-4">
        <div class="card-header bg-white py-3 border-bottom d-flex align-items-center justify-content-between">
            <h5 class="fw-bold mb-0 text-dark">
                <i class="bi bi-trash3 text-danger me-2"></i>Daftar Arsip Terhapus Sementara ({{ $items->count() }})
            </h5>
            <span class="badge bg-light text-dark border px-3 py-1">Recycle Bin Bidang 4</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover table-striped align-middle mb-0">
                    <thead>
                        <tr style="background-color: #164D3A; color: #FFFFFF;">
                            <th class="ps-3 py-3 text-white text-center" style="width: 50px;">No</th>
                            <th class="py-3 text-white text-nowrap" style="width: 165px;">Jenis Arsip</th>
                            <th class="py-3 text-white text-nowrap" style="width: 190px;">No. Surat / Dokumen</th>
                            <th class="py-3 text-white">Perihal / Judul</th>
                            <th class="py-3 text-white text-nowrap">Waktu Dihapus</th>
                            <th class="text-center py-3 text-white" style="width: 90px;">Berkas</th>
                            <th class="text-center pe-3 py-3 text-white text-nowrap" style="width: {{ $isAdmin ? '240px' : '130px' }};">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($items as $idx => $it)
                            <tr>
                                <td class="ps-3 py-3 text-center text-muted small">{{ $idx + 1 }}</td>
                                <td class="py-3 text-nowrap">
                                    <span class="badge border px-2.5 py-1 fw-bold {{ $it['badge_cls'] }}">
                                        <i class="bi {{ $it['icon'] }} me-1"></i>{{ $it['type_label'] }}
                                    </span>
                                </td>
                                <td class="py-3 text-nowrap">
                                    <code class="text-dark font-monospace fw-bold px-2 py-1 bg-light rounded border">{{ $it['number'] }}</code>
                                    <div class="small text-muted mt-1">{{ $it['date'] }}</div>
                                </td>
                                <td class="py-3">
                                    <div class="fw-bold text-dark">{{ \Illuminate\Support\Str::limit($it['title'], 85) }}</div>
                                    <div class="small text-muted">{{ $it['party'] }}</div>
                                </td>
                                <td class="py-3 text-nowrap">
                                    <div class="small fw-semibold text-danger">
                                        <i class="bi bi-clock-history me-1"></i>{{ $it['deleted_at'] ? $it['deleted_at']->format('d/m/Y H:i') : '-' }}
                                    </div>
                                    <div class="text-muted" style="font-size: 0.75rem;">
                                        {{ $it['deleted_at'] ? $it['deleted_at']->diffForHumans() : '' }}
                                    </div>
                                </td>
                                <td class="text-center py-3">
                                    @if(!empty($it['file_path']))
                                        <a href="{{ route('arsip.file', ['path' => $it['file_path']]) }}" target="_blank" class="btn btn-sm btn-outline-secondary px-2 py-0.5" title="Lihat Berkas">
                                            <i class="bi bi-file-earmark-pdf"></i>
                                        </a>
                                    @else
                                        <span class="text-muted small">-</span>
                                    @endif
                                </td>
                                <td class="text-center pe-3 py-3 text-nowrap">
                                    <div class="d-inline-flex gap-1.5 align-items-center">
                                        <!-- Tombol Pulihkan (Restore) -->
                                        <form action="{{ route('bidang4.recycle-bin.restore', [$it['type'], $it['id']]) }}" method="POST" class="d-inline">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-success px-2.5 py-1 fw-semibold shadow-xs" title="Pulihkan kembali ke daftar utama">
                                                <i class="bi bi-arrow-counterclockwise me-1"></i>Pulihkan
                                            </button>
                                        </form>

                                        <!-- Tombol Hapus Permanen (Khusus Admin) -->
                                        @if($isAdmin)
                                            <form action="{{ route('bidang4.recycle-bin.force-delete', [$it['type'], $it['id']]) }}" method="POST"
                                                  onsubmit="return confirm('PERHATIAN: Hapus permanen {{ $it['type_label'] }} [{{ $it['number'] }}]? Data dan berkasnya tidak dapat dikembalikan lagi.');"
                                                  class="d-inline">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-danger px-2.5 py-1 fw-semibold shadow-xs" title="Hapus permanen dari sistem">
                                                    <i class="bi bi-trash-fill me-1"></i>Hapus Permanen
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center py-5 text-muted">
                                    <i class="bi bi-trash3 fs-1 d-block mb-2 text-muted opacity-50"></i>
                                    <div class="fw-semibold text-dark">Kotak Sampah Kosong</div>
                                    <small class="text-muted">Tidak ada arsip Bidang 4 yang dihapus sementara.</small>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
