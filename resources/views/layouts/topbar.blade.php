@php
    $u = Auth::user();
    $allowedSearchBidangs = \App\Http\Controllers\GlobalSearchController::allowedBidangsFor($u);
    $bidangMeta = [
        '1' => ['label' => 'Bidang 1: Pengumpulan', 'short' => 'Bidang 1', 'icon' => 'bi-cash-stack', 'badge' => 'bg-success-subtle text-success border-success-subtle'],
        '2' => ['label' => 'Bidang 2: Distribusi & Dayaguna', 'short' => 'Bidang 2', 'icon' => 'bi-box2-heart-fill', 'badge' => 'bg-primary-subtle text-primary border-primary-subtle'],
        '3' => ['label' => 'Bidang 3: Keuangan & RKAT', 'short' => 'Bidang 3', 'icon' => 'bi-bar-chart-line-fill', 'badge' => 'bg-warning-subtle text-dark border-warning-subtle'],
        '4' => ['label' => 'Bidang 4: Administrasi', 'short' => 'Bidang 4', 'icon' => 'bi-folder-fill', 'badge' => 'bg-info-subtle text-info-emphasis border-info-subtle'],
    ];
@endphp

<header class="topbar">
    <div class="d-flex align-items-center gap-2 gap-md-3" style="min-width: 0; flex: 1 1 auto;">
        <!-- Mobile Sidebar Toggle -->
        <button class="btn btn-light d-lg-none border shadow-sm p-2 flex-shrink-0" id="sidebarToggle" type="button" aria-label="Buka Menu Navigasi">
            <i class="bi bi-list fs-4 text-dark"></i>
        </button>

        <!-- Desktop Sidebar Collapse Toggle (Simbol Ciutkan, Tanpa Kata-Kata) -->
        <button type="button" id="desktopSidebarToggle" 
                class="btn btn-sm btn-light border shadow-xs d-none d-lg-inline-flex align-items-center justify-content-center p-0 text-dark flex-shrink-0" 
                title="Ciutkan / Buka Menu Sidebar"
                style="width: 36px; height: 36px; border-radius: 8px; background-color: #FFFFFF;">
            <i class="bi bi-layout-sidebar-inset text-success fs-5"></i>
        </button>

        <!-- Tombol Panah Kembali (Simbol Panah, Tanpa Kata-Kata) -->
        @if(!request()->routeIs('dashboard'))
            <button type="button" 
                    onclick="if (window.history.length > 1) { window.history.back(); } else { window.location.href='{{ route('dashboard') }}'; }" 
                    class="btn btn-sm btn-light border shadow-xs d-inline-flex align-items-center justify-content-center p-0 text-dark flex-shrink-0" 
                    title="Kembali ke halaman sebelumnya"
                    style="width: 36px; height: 36px; border-radius: 8px; background-color: #FFFFFF;">
                <i class="bi bi-arrow-left text-success fs-5"></i>
            </button>
        @endif

        <!-- Page Title & Date -->
        <div class="d-none d-sm-block text-truncate" style="min-width: 0;">
            <h5 class="mb-0 fw-bold text-truncate" style="color: #164D3A; font-size: 1.15rem; line-height: 1.25; letter-spacing: -0.2px;">
                @yield('page_title', 'Sistem Informasi Arsip Penerima dan Penyaluran Zakat')
            </h5>
            <div class="d-flex align-items-center gap-2 mt-0.5 text-muted" style="font-size: 0.82rem; white-space: nowrap;">
                <span><i class="bi bi-geo-alt-fill text-danger me-1"></i>Kota Gorontalo</span>
                <span>&bull;</span>
                <span><i class="bi bi-calendar3 me-1 text-success"></i>{{ \Carbon\Carbon::now()->isoFormat('dddd, D MMMM Y') }}</span>
            </div>
        </div>
    </div>

    <div class="d-flex align-items-center gap-2 gap-md-3 flex-shrink-0">
        @if(!empty($allowedSearchBidangs))
            <!-- Tombol Pencarian Cepat Lintas Bidang -->
            <button type="button"
                    class="btn btn-light border shadow-xs d-inline-flex align-items-center gap-2 px-3 py-1.5 rounded-pill"
                    data-bs-toggle="modal"
                    data-bs-target="#globalSearchModal"
                    title="Cari nama mustahik, muzaki, nomor surat, atau data arsip (Ctrl+K)"
                    style="background-color: #F8FAF9; border-color: #CBD5E1 !important; min-height: 42px;">
                <i class="bi bi-search text-success fs-6"></i>
                <span class="d-none d-md-inline text-muted fw-semibold" style="font-size: 0.88rem;">
                    Cari nama / data arsip...
                </span>
                <kbd class="d-none d-xl-inline-block bg-white text-muted border rounded px-1.5 py-0.5 ms-1" style="font-size: 0.72rem; font-family: inherit;">
                    Ctrl+K
                </kbd>
            </button>
        @endif

        <!-- User Dropdown Menu -->
        <div class="dropdown flex-shrink-0">
            <button class="btn btn-light border d-flex align-items-center gap-2 p-1 px-3 rounded-pill shadow-sm" 
                    type="button" data-bs-toggle="dropdown" aria-expanded="false" 
                    style="background-color: #FFFFFF; min-height: 42px;">
                <!-- Avatar Solid Hijau BAZNAS -->
                <div class="rounded-circle d-flex align-items-center justify-content-center fw-bold text-white shadow-sm" 
                     style="width: 34px; height: 34px; background-color: #164D3A; border: 1.5px solid #D9A441; font-size: 0.95rem;">
                    {{ strtoupper(substr($u->name, 0, 1)) }}
                </div>
                <div class="d-none d-lg-block text-start me-1">
                    <div class="fw-bold text-dark text-truncate" style="max-width: 150px; font-size: 0.88rem; line-height: 1.2;">
                        {{ $u->name }}
                    </div>
                    <div class="text-muted text-truncate" style="max-width: 150px; font-size: 0.76rem;">
                        {{ $u->username }}
                    </div>
                </div>
                <i class="bi bi-chevron-down text-muted small ms-1"></i>
            </button>

            <!-- Dropdown Items -->
            <ul class="dropdown-menu dropdown-menu-end shadow border-0 mt-2 p-2" style="min-width: 240px; border-radius: 12px; border: 1px solid #E2E8F0;">
                <li class="px-3 py-2 border-bottom bg-light rounded-top mb-1">
                    <div class="fw-bold text-dark" style="font-size: 0.9rem;">{{ $u->name }}</div>
                    <div class="text-muted small">{{ $u->email }}</div>
                    <div class="badge bg-success-subtle text-success mt-1" style="font-size: 0.74rem;">
                        {{ $u->role?->display_name }}
                    </div>
                </li>
                <li>
                    <a class="dropdown-item py-2 px-3 rounded d-flex align-items-center gap-2" href="{{ route('dashboard') }}" style="font-size: 0.9rem;">
                        <i class="bi bi-speedometer2 text-success fs-5"></i>
                        <span>Dashboard Utama</span>
                    </a>
                </li>
                @if($u->isAdmin())
                <li>
                    <a class="dropdown-item py-2 px-3 rounded d-flex align-items-center gap-2" href="{{ route('admin.logs.index') }}" style="font-size: 0.9rem;">
                        <i class="bi bi-shield-check text-primary fs-5"></i>
                        <span>Log Aktivitas Sistem</span>
                    </a>
                </li>
                @endif
                <li><hr class="dropdown-divider my-1"></li>
                <li>
                    <form action="{{ route('logout') }}" method="POST" class="m-0">
                        @csrf
                        <button type="submit" class="dropdown-item py-2 px-3 rounded d-flex align-items-center gap-2 text-danger fw-semibold" style="font-size: 0.9rem;">
                            <i class="bi bi-box-arrow-right fs-5"></i>
                            <span>Keluar dari Aplikasi</span>
                        </button>
                    </form>
                </li>
            </ul>
        </div>
    </div>
</header>

@if(!empty($allowedSearchBidangs))
@php
    $isMultiBidangSearch = count($allowedSearchBidangs) > 1;
    $defaultBidangFilter = $isMultiBidangSearch ? 'all' : ($allowedSearchBidangs[0] ?? 'all');
    $singleBidangInfo    = !$isMultiBidangSearch ? ($bidangMeta[$allowedSearchBidangs[0]] ?? null) : null;
@endphp

<style>
    #globalSearchModal .modal-content {
        border-radius: 18px;
        border: 1px solid rgba(22, 77, 58, 0.14);
        box-shadow: 0 22px 50px -12px rgba(15, 23, 42, 0.32);
        overflow: hidden;
    }
    #globalSearchModal .gsearch-header {
        background-color: #164D3A;
        border-bottom: 3px solid #D9A441;
        padding: 1.15rem 1.5rem;
    }
    #globalSearchModal .gsearch-input-box {
        background-color: #FFFFFF;
        border: 2px solid #CBD5E1;
        border-radius: 12px;
        transition: all 0.2s ease;
        box-shadow: 0 2px 6px rgba(15, 23, 42, 0.04);
    }
    #globalSearchModal .gsearch-input-box:focus-within {
        border-color: #1E6B52;
        box-shadow: 0 0 0 4px rgba(30, 107, 82, 0.15);
    }
    #globalSearchModal .gsearch-input-box input {
        border: none !important;
        box-shadow: none !important;
        font-size: 1rem;
        font-weight: 500;
        color: #0F172A;
        background: transparent;
        min-height: 48px;
    }
    #globalSearchModal .global-search-tab {
        border-radius: 999px;
        font-size: 0.82rem;
        font-weight: 600;
        padding: 0.42rem 0.95rem;
        min-height: 36px;
        transition: all 0.18s ease;
        border: 1.5px solid #E2E8F0;
        background-color: #FFFFFF;
        color: #334155;
    }
    #globalSearchModal .global-search-tab:hover {
        border-color: #1E6B52;
        background-color: #EAF5F0;
        color: #164D3A;
    }
    #globalSearchModal .global-search-tab.active {
        background-color: #164D3A !important;
        border-color: #164D3A !important;
        color: #FFFFFF !important;
        box-shadow: 0 3px 8px rgba(22, 77, 58, 0.22);
    }
    #globalSearchModal .global-search-tab .tab-count-badge {
        background-color: #F1F5F9;
        color: #334155;
        font-size: 0.73rem;
        font-weight: 700;
        padding: 0.2em 0.55em;
        border-radius: 999px;
        margin-left: 0.35rem;
    }
    #globalSearchModal .global-search-tab.active .tab-count-badge {
        background-color: #D9A441;
        color: #164D3A;
    }
    #globalSearchModal .gsearch-group-header {
        font-size: 0.75rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.6px;
        color: #164D3A;
        background-color: #EAF5F0;
        border-left: 4px solid #164D3A;
        padding: 0.45rem 0.85rem;
        border-radius: 6px;
        margin-top: 0.65rem;
        margin-bottom: 0.5rem;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }
    #globalSearchModal .global-search-item {
        border: 1.5px solid #E2E8F0 !important;
        border-radius: 12px !important;
        background-color: #FFFFFF;
        transition: all 0.16s ease;
    }
    #globalSearchModal .global-search-item:hover {
        border-color: #1E6B52 !important;
        background-color: #F4FBF7 !important;
        transform: translateY(-1px);
        box-shadow: 0 6px 14px rgba(22, 77, 58, 0.08) !important;
    }
    #globalSearchModal .gsearch-icon-box {
        width: 42px;
        height: 42px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        font-size: 1.2rem;
    }
    #globalSearchModal .gsearch-icon-b1 { background-color: #DCFCE7; color: #15803D; border: 1px solid #BBF7D0; }
    #globalSearchModal .gsearch-icon-b2 { background-color: #DBEAFE; color: #1D4ED8; border: 1px solid #BFDBFE; }
    #globalSearchModal .gsearch-icon-b3 { background-color: #FEF3C7; color: #B45309; border: 1px solid #FDE68A; }
    #globalSearchModal .gsearch-icon-b4 { background-color: #E0F2FE; color: #0369A1; border: 1px solid #BAE6FD; }
</style>

<!-- Modal Pencarian Cepat (Global Search Lintas Bidang Sesuai Role) -->
<div class="modal fade" id="globalSearchModal" tabindex="-1" aria-labelledby="globalSearchModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable" style="max-width: 820px;">
        <div class="modal-content">
            <!-- Header Solid BAZNAS -->
            <div class="gsearch-header text-white d-flex align-items-center justify-content-between">
                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-3 d-flex align-items-center justify-content-center shadow-sm flex-shrink-0"
                         style="width: 44px; height: 44px; background-color: #0E3628; border: 1.5px solid #D9A441;">
                        <i class="bi bi-search text-warning fs-5"></i>
                    </div>
                    <div>
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <h5 class="modal-title fw-bold mb-0 text-white" id="globalSearchModalLabel" style="font-size: 1.1rem;">
                                Pencarian Data Terpadu SIAPZ
                            </h5>
                            <span class="badge rounded-pill px-2.5 py-1 fw-bold" style="background-color: #D9A441; color: #164D3A; font-size: 0.73rem;">
                                <i class="bi bi-person-check-fill me-1"></i>{{ $u->role?->display_name ?? 'Amil BAZNAS' }}
                            </span>
                        </div>
                        <div class="text-white-50 mt-0.5" style="font-size: 0.8rem;">
                            @if($isMultiBidangSearch)
                                Filter Otomatis: <strong class="text-warning">Semua Bidang (Bidang 1 s/d Bidang 4)</strong> — Ketik nama untuk mencari di seluruh bidang
                            @else
                                Filter Otomatis: <strong class="text-warning">{{ $singleBidangInfo['label'] ?? 'Bidang Anda' }}</strong> — Menampilkan data khusus bidang Anda
                            @endif
                        </div>
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>

            <div class="modal-body p-0" style="background-color: #F4F6F5;">
                <!-- Sticky Search Box & Role Filter Bar -->
                <div class="p-3 px-md-4 bg-white border-bottom sticky-top" style="z-index: 5;">
                    <div class="gsearch-input-box d-flex align-items-center px-3">
                        <i class="bi bi-search text-success fs-5 me-2"></i>
                        <input type="text"
                               id="globalSearchInput"
                               class="form-control"
                               placeholder="Ketik nama mustahik, muzaki, pegawai, NIK, nomor arsip, atau kegiatan..."
                               autocomplete="off">
                        <button class="btn btn-sm btn-light border text-muted rounded-pill px-2.5 py-1 d-none" type="button" id="btnClearGlobalSearch" title="Bersihkan Pencarian">
                            <i class="bi bi-x-circle-fill me-1"></i>Reset
                        </button>
                    </div>

                    <!-- Filter Bidang Otomatis Sesuai Role -->
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mt-2.5 pt-1">
                        <div class="d-flex flex-wrap align-items-center gap-1.5" id="globalSearchFilterTabs">
                            @if($isMultiBidangSearch)
                                <button type="button"
                                        class="btn global-search-tab active"
                                        data-bidang="all">
                                    <i class="bi bi-grid-fill me-1"></i> Semua Bidang
                                    <span class="tab-count-badge" id="gCount_all">0</span>
                                </button>
                                @foreach($allowedSearchBidangs as $bCode)
                                    @php $bm = $bidangMeta[$bCode] ?? null; @endphp
                                    @if($bm)
                                        <button type="button"
                                                class="btn global-search-tab"
                                                data-bidang="{{ $bCode }}">
                                            <i class="bi {{ $bm['icon'] }} me-1"></i> {{ $bm['short'] }}
                                            <span class="tab-count-badge" id="gCount_{{ $bCode }}">0</span>
                                        </button>
                                    @endif
                                @endforeach
                            @else
                                @php $bm = $singleBidangInfo; $bCode = $allowedSearchBidangs[0]; @endphp
                                @if($bm)
                                    <div class="d-inline-flex align-items-center gap-2 px-3 py-1.5 rounded-pill fw-bold"
                                         style="background-color: #EAF5F0; color: #164D3A; border: 1.5px solid #C8E6D8; font-size: 0.82rem;">
                                        <i class="bi {{ $bm['icon'] }}"></i>
                                        <span>Filter Aktif Otomatis: {{ $bm['label'] }}</span>
                                        <span class="badge rounded-pill" style="background-color: #164D3A; color: #FFFFFF;" id="gCount_{{ $bCode }}">0</span>
                                    </div>
                                @endif
                            @endif
                        </div>

                        <span class="text-muted d-none d-md-inline" style="font-size: 0.76rem;">
                            <i class="bi bi-funnel-fill text-success me-1"></i>Cakupan otomatis sesuai jabatan
                        </span>
                    </div>
                </div>

                <!-- Hasil Pencarian -->
                <div class="p-3 px-md-4" style="min-height: 310px; max-height: 58vh; overflow-y: auto;" id="globalSearchResultsContainer">
                    <div class="text-center py-4 my-2" id="globalSearchEmptyState">
                        <div class="mx-auto mb-3 rounded-circle d-flex align-items-center justify-content-center"
                             style="width: 64px; height: 64px; background-color: #EAF5F0; color: #164D3A; border: 2px dashed #1E6B52;">
                            <i class="bi bi-search fs-3"></i>
                        </div>
                        <h6 class="fw-bold text-dark mb-1">Cari Cepat Nama &amp; Data Arsip SIAPZ</h6>
                        <p class="text-muted small mb-3 mx-auto" style="max-width: 460px;">
                            Ketik <strong>nama orang, NIK, nomor bukti, atau nama program</strong> untuk langsung menampilkan data yang tersimpan.
                        </p>
                        <div class="d-flex flex-wrap justify-content-center gap-2">
                            @if(in_array('1', $allowedSearchBidangs))
                                <span class="badge bg-white text-dark border px-2.5 py-1.5 fw-normal">
                                    <i class="bi bi-cash-stack text-success me-1"></i>Muzaki, ZIS, OPD &amp; Fitrah (Bidang 1)
                                </span>
                            @endif
                            @if(in_array('2', $allowedSearchBidangs))
                                <span class="badge bg-white text-dark border px-2.5 py-1.5 fw-normal">
                                    <i class="bi bi-box2-heart-fill text-primary me-1"></i>Mustahik Distribusi &amp; Dayaguna (Bidang 2)
                                </span>
                            @endif
                            @if(in_array('3', $allowedSearchBidangs))
                                <span class="badge bg-white text-dark border px-2.5 py-1.5 fw-normal">
                                    <i class="bi bi-bar-chart-line-fill text-warning-emphasis me-1"></i>Kas Amil, RKAT &amp; Laporan (Bidang 3)
                                </span>
                            @endif
                            @if(in_array('4', $allowedSearchBidangs))
                                <span class="badge bg-white text-dark border px-2.5 py-1.5 fw-normal">
                                    <i class="bi bi-folder-fill text-info me-1"></i>Surat Masuk/Keluar, Disposisi &amp; SK (Bidang 4)
                                </span>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            <div class="modal-footer bg-white py-2.5 px-4 d-flex justify-content-between align-items-center border-top">
                <div class="text-muted small d-flex align-items-center gap-2">
                    <span><i class="bi bi-hand-index-thumb-fill text-success me-1"></i>Klik hasil untuk membuka halaman data</span>
                    <span class="d-none d-sm-inline">&bull;</span>
                    <span class="d-none d-sm-inline">Tekan <kbd class="bg-light text-dark border">ESC</kbd> untuk menutup</span>
                </div>
                <button type="button" class="btn btn-sm btn-secondary px-3" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const modalEl = document.getElementById('globalSearchModal');
    const inputEl = document.getElementById('globalSearchInput');
    const clearBtn = document.getElementById('btnClearGlobalSearch');
    const resultsContainer = document.getElementById('globalSearchResultsContainer');
    const filterTabs = document.querySelectorAll('.global-search-tab');
    const initialEmptyHtml = resultsContainer ? resultsContainer.innerHTML : '';

    if (!modalEl || !inputEl || !resultsContainer) return;

    const defaultBidang = '{{ $defaultBidangFilter }}';
    let selectedBidang = defaultBidang;
    let searchTimer = null;
    let currentAbortController = null;

    const bidangBadgeClass = {
        '1': 'bg-success-subtle text-success border-success-subtle',
        '2': 'bg-primary-subtle text-primary border-primary-subtle',
        '3': 'bg-warning-subtle text-dark border-warning-subtle',
        '4': 'bg-info-subtle text-info-emphasis border-info-subtle'
    };

    const bidangIconBoxClass = {
        '1': 'gsearch-icon-b1',
        '2': 'gsearch-icon-b2',
        '3': 'gsearch-icon-b3',
        '4': 'gsearch-icon-b4'
    };

    const bidangFullTitles = {
        '1': 'Bidang 1 — Pengumpulan & Muzaki',
        '2': 'Bidang 2 — Pendistribusian & Pendayagunaan Mustahik',
        '3': 'Bidang 3 — Keuangan, RKAT & Kas Amil',
        '4': 'Bidang 4 — Administrasi & Persuratan'
    };

    function escapeHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function highlightMatch(text, query) {
        const safeText = escapeHtml(text);
        if (!query || query.length < 1) return safeText;
        const escapedQ = query.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
        const regex = new RegExp(`(${escapedQ})`, 'gi');
        return safeText.replace(regex, '<mark class="px-1 rounded fw-bold" style="background-color: #FEF08A; color: #854D0E;">$1</mark>');
    }

    function renderInitialPrompt() {
        resultsContainer.innerHTML = initialEmptyHtml;
    }

    function renderLoading() {
        resultsContainer.innerHTML = `
            <div class="text-center py-5 text-muted">
                <div class="spinner-border text-success mb-2" role="status"></div>
                <div class="small fw-semibold text-dark">Mencari data di dalam arsip...</div>
            </div>
        `;
    }

    function updateTabCounts(counts) {
        if (!counts) return;
        ['all', '1', '2', '3', '4'].forEach(k => {
            const el = document.getElementById('gCount_' + k);
            if (el && counts[k] !== undefined) {
                el.textContent = counts[k];
            }
        });
    }

    function resetFilterToDefault() {
        selectedBidang = defaultBidang;
        if (filterTabs.length > 0) {
            filterTabs.forEach(t => {
                const isDef = (t.dataset.bidang === defaultBidang);
                t.classList.toggle('active', isDef);
            });
        }
    }

    function performGlobalSearch() {
        const q = inputEl.value.trim();
        clearBtn?.classList.toggle('d-none', q.length === 0);

        if (q.length < 1) {
            updateTabCounts({ all: 0, '1': 0, '2': 0, '3': 0, '4': 0 });
            renderInitialPrompt();
            return;
        }

        if (currentAbortController) {
            currentAbortController.abort();
        }
        currentAbortController = new AbortController();

        renderLoading();

        const url = `{{ route('global.search') }}?q=${encodeURIComponent(q)}&bidang=${encodeURIComponent(selectedBidang)}`;

        fetch(url, {
            signal: currentAbortController.signal,
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(res => res.ok ? res.json() : null)
        .then(data => {
            if (!data) return;
            updateTabCounts(data.counts);

            const items = data.results || [];
            if (items.length === 0) {
                resultsContainer.innerHTML = `
                    <div class="text-center py-5 text-muted">
                        <div class="mx-auto mb-2 rounded-circle d-flex align-items-center justify-content-center bg-white border" style="width: 56px; height: 56px;">
                            <i class="bi bi-inbox fs-3 text-muted"></i>
                        </div>
                        <div class="fw-bold text-dark">Tidak ditemukan data untuk "${escapeHtml(q)}"</div>
                        <small class="text-muted">Coba gunakan kata kunci nama, NIK, atau pilih tab bidang lain di atas.</small>
                    </div>
                `;
                return;
            }

            // Kelompokkan hasil berdasarkan Bidang agar rapi dan jelas
            const grouped = {};
            items.forEach(item => {
                const b = item.bidang || '1';
                if (!grouped[b]) grouped[b] = [];
                grouped[b].push(item);
            });

            let html = '<div class="d-flex flex-column gap-2">';
            Object.keys(grouped).sort().forEach(bCode => {
                const groupItems = grouped[bCode];
                const groupTitle = bidangFullTitles[bCode] || ('Bidang ' + bCode);

                html += `
                    <div class="gsearch-group-header">
                        <span><i class="bi bi-folder2-open me-1.5"></i>${escapeHtml(groupTitle)}</span>
                        <span class="badge bg-white text-dark border">${groupItems.length} Hasil</span>
                    </div>
                `;

                groupItems.forEach(item => {
                    const bBadge = bidangBadgeClass[item.bidang] || 'bg-secondary-subtle text-dark';
                    const iconBoxCls = bidangIconBoxClass[item.bidang] || 'gsearch-icon-b1';

                    html += `
                        <a href="${escapeHtml(item.url)}" class="card text-decoration-none p-2.5 px-3 global-search-item mb-1">
                            <div class="d-flex align-items-center justify-content-between gap-3">
                                <div class="d-flex align-items-center gap-3" style="min-width: 0;">
                                    <div class="gsearch-icon-box ${iconBoxCls}">
                                        <i class="bi ${escapeHtml(item.icon || 'bi-file-earmark-text')}"></i>
                                    </div>
                                    <div style="min-width: 0;">
                                        <div class="d-flex flex-wrap align-items-center gap-1.5 mb-0.5">
                                            <span class="badge border ${bBadge}" style="font-size: 0.7rem;">${escapeHtml(item.bidang_label)}</span>
                                            <span class="badge bg-light text-dark border" style="font-size: 0.7rem;">${escapeHtml(item.kategori)}</span>
                                        </div>
                                        <div class="fw-bold text-dark text-truncate" style="font-size: 0.96rem; max-width: 520px;">
                                            ${highlightMatch(item.title, q)}
                                        </div>
                                        <div class="text-muted small text-truncate" style="max-width: 520px;">
                                            ${highlightMatch(item.subtitle, q)}
                                        </div>
                                    </div>
                                </div>
                                <div class="text-end flex-shrink-0">
                                    <span class="badge bg-light text-dark border d-block mb-1" style="font-size: 0.73rem;">${escapeHtml(item.meta || '')}</span>
                                    <span class="badge bg-success-subtle text-success border border-success-subtle fw-bold" style="font-size: 0.74rem;">
                                        Lihat Data <i class="bi bi-arrow-right-short"></i>
                                    </span>
                                </div>
                            </div>
                        </a>
                    `;
                });
            });
            html += '</div>';
            resultsContainer.innerHTML = html;
        })
        .catch(err => {
            if (err && err.name === 'AbortError') return;
            resultsContainer.innerHTML = `
                <div class="alert alert-danger m-3 small">Gagal memuat hasil pencarian.</div>
            `;
        });
    }

    inputEl.addEventListener('input', function () {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(performGlobalSearch, 250);
    });

    clearBtn?.addEventListener('click', function () {
        inputEl.value = '';
        resetFilterToDefault();
        inputEl.focus();
        performGlobalSearch();
    });

    filterTabs.forEach(tab => {
        tab.addEventListener('click', function () {
            filterTabs.forEach(t => t.classList.remove('active'));
            this.classList.add('active');
            selectedBidang = this.dataset.bidang || defaultBidang;
            performGlobalSearch();
        });
    });

    modalEl.addEventListener('show.bs.modal', function () {
        // Saat modal dibuka, pastikan filter kembali ke default otomatis sesuai role pengguna
        if (inputEl.value.trim() === '') {
            resetFilterToDefault();
        }
    });

    modalEl.addEventListener('shown.bs.modal', function () {
        inputEl.focus();
        inputEl.select();
    });

    // Shortcut Keyboard Ctrl+K atau Cmd+K untuk membuka modal pencarian
    document.addEventListener('keydown', function (e) {
        if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
            e.preventDefault();
            if (typeof bootstrap !== 'undefined') {
                const m = bootstrap.Modal.getOrCreateInstance(modalEl);
                m.show();
            }
        }
    });
});
</script>
@endpush
@endif


