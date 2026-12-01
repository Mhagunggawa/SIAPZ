@extends('layouts.app')

@section('title', 'Input Arsip Pendayagunaan')
@section('page_title', 'Input Proposal dan Arsip Pendayagunaan')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-9">
        <div class="card card-custom p-4">
            <div class="d-flex align-items-center justify-content-between mb-4 pb-2 border-bottom">
                <div>
                    <h5 class="fw-bold mb-1" style="color: #164D3A;">Formulir Arsip Pendayagunaan Mustahik</h5>
                    <p class="text-muted small mb-0">Catat bantuan produktif, modal usaha, gerobak/alat, beasiswa, atau intervensi stunting yang telah diserahkan tuntas.</p>
                </div>
                <a href="{{ route('bidang2.pendayagunaan.index') }}" class="btn btn-sm btn-outline-secondary">
                    <i class="bi bi-arrow-left me-1"></i>Kembali
                </a>
            </div>

            @if($errors->any())
                <div class="alert alert-danger py-2 small mb-4">
                    <ul class="mb-0 ps-3">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form action="{{ route('bidang2.pendayagunaan.store') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="row g-3">
                    {{-- PILIHAN KARTU VISUAL UNTUK MEMBEDAKAN KATEGORI DAYAGUNA --}}
                    <div class="col-12">
                        <label class="form-label small fw-bold text-muted mb-2 text-uppercase">
                            <i class="bi bi-grid-fill me-1 text-success"></i>Pilih Kategori Program Pendayagunaan:
                        </label>
                        <div class="row g-2">
                            <div class="col-md-4">
                                <div class="card h-100 border text-center p-2.5 btn-pdy-card {{ old('sub_kategori', $defaultSub) === 'ekonomi' ? 'border-warning bg-warning-subtle shadow-sm active' : 'bg-white' }}"
                                     data-val="ekonomi" style="cursor: pointer; transition: all 0.2s ease;">
                                    <div class="mb-1 text-warning-emphasis fs-3"><i class="bi bi-shop"></i></div>
                                    <div class="fw-bold text-dark small">1. Ekonomi Produktif</div>
                                    <div class="text-muted" style="font-size: 0.72rem; line-height: 1.2;">Z-Mart, Z-Chicken, Peternakan, Santripreneur, ZCD, Z-Coffee</div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="card h-100 border text-center p-2.5 btn-pdy-card {{ old('sub_kategori', $defaultSub) === 'kesehatan_preventif' ? 'border-danger bg-danger-subtle shadow-sm active' : 'bg-white' }}"
                                     data-val="kesehatan_preventif" style="cursor: pointer; transition: all 0.2s ease;">
                                    <div class="mb-1 text-danger fs-3"><i class="bi bi-heart-pulse-fill"></i></div>
                                    <div class="fw-bold text-danger small">2. Kesehatan Masyarakat</div>
                                    <div class="text-muted" style="font-size: 0.72rem; line-height: 1.2;">Pencegahan Stunting, Bantuan Operasional Fasilitas Kesehatan</div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="card h-100 border text-center p-2.5 btn-pdy-card {{ old('sub_kategori', $defaultSub) === 'pendidikan' ? 'border-primary bg-primary-subtle shadow-sm active' : 'bg-white' }}"
                                     data-val="pendidikan" style="cursor: pointer; transition: all 0.2s ease;">
                                    <div class="mb-1 text-primary fs-3"><i class="bi bi-mortarboard-fill"></i></div>
                                    <div class="fw-bold text-primary small">3. Pendidikan &amp; SDM</div>
                                    <div class="text-muted" style="font-size: 0.72rem; line-height: 1.2;">Beasiswa PT Dalam Negeri, Pembinaan Karakter, Sarana Pendidikan</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- DYNAMIC BANNER INDIKATOR MODE PENDAYAGUNAAN --}}
                    <div class="col-12" id="ekonomiBanner" style="display: none;">
                        <div class="alert alert-warning border border-warning-subtle mb-0 py-2.5 px-3 d-flex align-items-center shadow-sm">
                            <i class="bi bi-shop fs-3 me-3 text-warning-emphasis flex-shrink-0"></i>
                            <div>
                                <strong class="d-block text-dark">Formulir Khusus: Program Ekonomi Produktif</strong>
                                <span class="small text-muted">
                                    Catat bantuan modal usaha (Z-Mart, Retail Pangan/Z-Chicken, Peternakan, Santripreneur, ZCD, Z-Coffee), pengadaan aset atau alat usaha produktif. Data nama mustahik ini akan otomatis terhubung ke <strong>File Pendukung Program Bidang Ekonomi</strong>.
                                </span>
                            </div>
                        </div>
                    </div>

                    <div class="col-12" id="kesehatanBanner" style="display: none;">
                        <div class="alert alert-danger border border-danger-subtle mb-0 py-2.5 px-3 d-flex align-items-center shadow-sm">
                            <i class="bi bi-heart-pulse-fill fs-3 me-3 text-danger flex-shrink-0"></i>
                            <div>
                                <strong class="d-block text-danger">Formulir Khusus: Program Kesehatan Masyarakat</strong>
                                <span class="small text-danger-emphasis">
                                    Catat intervensi pencegahan/penanggulangan stunting balita dan bantuan operasional fasilitas kesehatan. Data nama mustahik ini akan otomatis terhubung ke <strong>File Pendukung Program Bidang Kesehatan</strong>.
                                </span>
                            </div>
                        </div>
                    </div>

                    <div class="col-12" id="pendidikanBanner" style="display: none;">
                        <div class="alert alert-primary border border-primary-subtle mb-0 py-2.5 px-3 d-flex align-items-center shadow-sm">
                            <i class="bi bi-mortarboard-fill fs-3 me-3 text-primary flex-shrink-0"></i>
                            <div>
                                <strong class="d-block text-primary">Formulir Khusus: Program Pendidikan &amp; SDM</strong>
                                <span class="small text-primary-emphasis">
                                    Catat bantuan beasiswa pendidikan tinggi dalam negeri, program pembinaan/pengembangan karakter, serta bantuan sarana/infrastruktur pendidikan. Data nama mustahik ini akan otomatis terhubung ke <strong>File Pendukung Program Bidang Pendidikan</strong>.
                                </span>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Sub-Kategori Pendayagunaan <span class="text-danger">*</span></label>
                        <select name="sub_kategori" id="subKategoriPdy" class="form-select" required>
                            <option value="ekonomi" {{ old('sub_kategori', $defaultSub) == 'ekonomi' ? 'selected' : '' }}>1. Program Ekonomi Produktif</option>
                            <option value="kesehatan_preventif" {{ old('sub_kategori', $defaultSub) == 'kesehatan_preventif' ? 'selected' : '' }}>2. Kesehatan (Stunting / Faskes)</option>
                            <option value="pendidikan" {{ old('sub_kategori', $defaultSub) == 'pendidikan' ? 'selected' : '' }}>3. Pendidikan (Beasiswa / Sarana)</option>
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Kategori Program BAZNAS <span class="text-danger">*</span></label>
                        <select name="jenis_program_id" id="jenisProgramSelect" class="form-select" required>
                            <option value="">-- Pilih Kategori Program --</option>
                            @foreach($programList as $pl)
                                <option value="{{ $pl->id }}" data-group="{{ $pl->group }}" {{ old('jenis_program_id') == $pl->id ? 'selected' : '' }}>
                                    {{ $pl->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Alokasi Program RKAT Bidang 3 <span class="text-danger">*</span></label>
                        <select name="program_rkat" id="programRkatPdy" class="form-select" required>
                            <option value="ekonomi" {{ old('program_rkat') == 'ekonomi' ? 'selected' : '' }}>Ekonomi</option>
                            <option value="kesehatan" {{ old('program_rkat') == 'kesehatan' ? 'selected' : '' }}>Kesehatan</option>
                            <option value="pendidikan" {{ old('program_rkat') == 'pendidikan' ? 'selected' : '' }}>Pendidikan</option>
                            <option value="kemanusiaan" {{ old('program_rkat') == 'kemanusiaan' ? 'selected' : '' }}>Kemanusiaan</option>
                            <option value="dakwah_advokasi" {{ old('program_rkat') == 'dakwah_advokasi' ? 'selected' : '' }}>Dakwah dan Advokasi</option>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Nomor Arsip / Berita Acara <span class="text-danger">*</span></label>
                        <input type="text" name="nomor_arsip" class="form-control" value="{{ old('nomor_arsip', 'PDY/' . date('Y/m') . '/' . rand(100, 999)) }}" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Nama Program Spesifik <span class="text-danger">*</span></label>
                        <input type="text" name="nama_program" class="form-control" value="{{ old('nama_program') }}" required placeholder="Contoh: Bantuan Modal Usaha Z-Mart Tahap II">
                    </div>

                    <!-- Profil Mustahik -->
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Nama Mustahik / Kelompok / Lembaga <span class="text-danger">*</span></label>
                        <input type="text" name="nama_mustahik_lembaga" class="form-control" value="{{ old('nama_mustahik_lembaga') }}" required placeholder="Contoh: Bapak Ismail Daud / Ponpes Al-Huda">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">NIK KTP Mustahik</label>
                        <input type="text" name="nik" id="nikInputPdy" class="form-control @error('nik') is-invalid @enderror" value="{{ old('nik') }}" placeholder="16 digit NIK" autocomplete="off">
                        <div class="invalid-feedback small" id="nikDuplicateFeedback">
                            @error('nik') {{ $message }} @enderror
                        </div>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Nomor Telepon / WhatsApp</label>
                        <input type="text" name="telepon" class="form-control" value="{{ old('telepon') }}" placeholder="08123456789">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Jenis Bantuan Diserahkan <span class="text-danger">*</span></label>
                        <input type="text" name="jenis_bantuan" class="form-control" list="jenisBantuanOptions" value="{{ old('jenis_bantuan', 'Modal Usaha') }}" required placeholder="Pilih atau ketik jenis bantuan...">
                        <datalist id="jenisBantuanOptions">
                            @foreach($bantuanEkonomiList as $be)
                                <option value="{{ $be->name }}"></option>
                            @endforeach
                            <option value="Modal Usaha"></option>
                            <option value="Pengembangan Usaha"></option>
                            <option value="Peningkatan Kompetensi Wirausaha"></option>
                            <option value="Bantuan Sarana / Alat Usaha"></option>
                            <option value="Beasiswa Pendidikan Tinggi"></option>
                            <option value="Makanan Tambahan Gizi Stunting"></option>
                        </datalist>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Asnaf Penerima <span class="text-danger">*</span></label>
                        <select name="asnaf" class="form-select" required>
                            <option value="fakir" {{ old('asnaf') == 'fakir' ? 'selected' : '' }}>Fakir</option>
                            <option value="miskin" {{ old('asnaf', 'miskin') == 'miskin' ? 'selected' : '' }}>Miskin</option>
                            <option value="muallaf" {{ old('asnaf') == 'muallaf' ? 'selected' : '' }}>Muallaf</option>
                            <option value="riqab" {{ old('asnaf') == 'riqab' ? 'selected' : '' }}>Riqab</option>
                            <option value="gharimin" {{ old('asnaf') == 'gharimin' ? 'selected' : '' }}>Gharimin</option>
                            <option value="fisabilillah" {{ old('asnaf') == 'fisabilillah' ? 'selected' : '' }}>Fisabilillah</option>
                            <option value="ibnu_sabil" {{ old('asnaf') == 'ibnu_sabil' ? 'selected' : '' }}>Ibnu Sabil</option>
                            <option value="amil" {{ old('asnaf') == 'amil' ? 'selected' : '' }}>Amil</option>
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Tanggal Kegiatan Penyerahan <span class="text-danger">*</span></label>
                        <input type="date" name="tanggal_kegiatan" id="tanggalKegiatanPdy" class="form-control" value="{{ old('tanggal_kegiatan', date('Y-m-d')) }}" required>
                    </div>
                    @include('bidang2.status-proposal')
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Tanggal Laporan Masuk</label>
                        <input type="date" name="tanggal_laporan_masuk" class="form-control" value="{{ old('tanggal_laporan_masuk') }}">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Tanggal Penyerahan Selesai</label>
                        <input type="date" name="tanggal_penyerahan" id="tanggalPenyerahanPdy" class="form-control" value="{{ old('tanggal_penyerahan') }}">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label small fw-semibold text-success">Nominal Bantuan / Nilai Aset (Rp) <span class="text-danger">*</span></label>
                        <input type="text" inputmode="numeric" name="nominal_bantuan" class="form-control fw-bold text-success fs-6 input-rupiah-format"
                               value="{{ old('nominal_bantuan') ? number_format((float)old('nominal_bantuan'), 0, ',', '.') : '' }}"
                               required placeholder="0">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Jumlah Penerima / Mustahik <span class="text-danger">*</span></label>
                        <input type="number" name="jumlah_penerima" class="form-control" value="{{ old('jumlah_penerima', 1) }}" required min="1">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Lokasi Usaha / Sekolah / Posyandu</label>
                        <input type="text" name="lokasi" class="form-control" value="{{ old('lokasi') }}" placeholder="Contoh: Pasar Sentral Gorontalo">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Alamat Lengkap Mustahik</label>
                        <input type="text" name="alamat" class="form-control" value="{{ old('alamat') }}" placeholder="Jl. ... Kel. ...">
                    </div>

                    @include('bidang2.lampiran-upload')

                    <div class="col-md-12">
                        <label class="form-label small fw-semibold">Catatan Evaluasi / Keterangan</label>
                        <textarea name="catatan" class="form-control" rows="2" placeholder="Catatan hasil penyerahan bantuan dan komitmen mustahik...">{{ old('catatan') }}</textarea>
                    </div>
                </div>

                <div class="d-flex justify-content-end gap-2 mt-4 pt-3 border-top">
                    <a href="{{ route('bidang2.pendayagunaan.index') }}" class="btn btn-light border">Batal</a>
                    <button type="submit" id="btnSubmitPdy" class="btn btn-baznas">Simpan Arsip Dayaguna</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Modal Peringatan Duplikasi NIK di Tahun yang Sama --}}
<div class="modal fade" id="nikDuplicateModal" tabindex="-1" aria-labelledby="nikDuplicateModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-danger-subtle border-danger-subtle">
                <h5 class="modal-title fw-bold text-danger d-flex align-items-center" id="nikDuplicateModalLabel">
                    <i class="bi bi-exclamation-octagon-fill text-danger me-2 fs-4"></i>
                    Tidak Dapat Menyimpan Data (NIK Sudah Terdaftar)
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <p class="mb-2 text-dark" id="nikDuplicateModalMessage"></p>
                <div class="alert alert-danger py-2 px-3 small mb-2">
                    <i class="bi bi-lock-fill me-1"></i>
                    Sistem mengunci tombol simpan karena NIK ini sudah menerima bantuan pada tahun yang sama.
                </div>
                <div id="nikDuplicateModalDetails" class="mt-2"></div>
            </div>
            <div class="modal-footer bg-light border-top-0">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    const subPdy = document.getElementById('subKategoriPdy');
    const rkatPdy = document.getElementById('programRkatPdy');
    const jenisProg = document.getElementById('jenisProgramSelect');

    function applyPdyMode() {
        const v = subPdy.value;

        // Banners
        const eBanner = document.getElementById('ekonomiBanner');
        const kBanner = document.getElementById('kesehatanBanner');
        const pBanner = document.getElementById('pendidikanBanner');
        if (eBanner) eBanner.style.display = (v === 'ekonomi') ? '' : 'none';
        if (kBanner) kBanner.style.display = (v === 'kesehatan_preventif') ? '' : 'none';
        if (pBanner) pBanner.style.display = (v === 'pendidikan') ? '' : 'none';

        // Update cards styling
        document.querySelectorAll('.btn-pdy-card').forEach(card => {
            const cardVal = card.dataset.val;
            const isSelected = (cardVal === v);
            card.classList.toggle('active', isSelected);
            card.classList.toggle('shadow-sm', isSelected);

            if (cardVal === 'ekonomi') {
                card.classList.toggle('border-warning', isSelected);
                card.classList.toggle('bg-warning-subtle', isSelected);
                card.classList.toggle('bg-white', !isSelected);
            } else if (cardVal === 'kesehatan_preventif') {
                card.classList.toggle('border-danger', isSelected);
                card.classList.toggle('bg-danger-subtle', isSelected);
                card.classList.toggle('bg-white', !isSelected);
            } else if (cardVal === 'pendidikan') {
                card.classList.toggle('border-primary', isSelected);
                card.classList.toggle('bg-primary-subtle', isSelected);
                card.classList.toggle('bg-white', !isSelected);
            }
        });

        // RKAT sync
        if (v === 'ekonomi') {
            rkatPdy.value = 'ekonomi';
        } else if (v === 'kesehatan_preventif') {
            rkatPdy.value = 'kesehatan';
        } else if (v === 'pendidikan') {
            rkatPdy.value = 'pendidikan';
        }

        // Filter Program Options
        if (jenisProg) {
            const targetGroup = (v === 'kesehatan_preventif') ? 'program_kesehatan' : ('program_' + v);
            let firstMatchedOption = null;
            let currentSelectedMatched = false;

            Array.from(jenisProg.options).forEach(opt => {
                if (!opt.value) return; // header "-- Pilih Kategori Program --"
                const grp = opt.dataset.group;
                const match = (!grp || grp === targetGroup);
                opt.style.display = match ? '' : 'none';
                opt.disabled = !match;
                if (match) {
                    if (!firstMatchedOption) firstMatchedOption = opt;
                    if (opt.selected) currentSelectedMatched = true;
                }
            });

            if (!currentSelectedMatched && firstMatchedOption && jenisProg.value !== '') {
                firstMatchedOption.selected = true;
            }
        }
    }

    document.querySelectorAll('.btn-pdy-card').forEach(card => {
        card.addEventListener('click', function() {
            subPdy.value = this.dataset.val;
            applyPdyMode();
        });
    });

    subPdy.addEventListener('change', applyPdyMode);
    applyPdyMode();

    document.querySelectorAll('.input-rupiah-format').forEach(function(el) {
        el.addEventListener('input', function() {
            const digits = String(this.value).replace(/[^0-9]/g, '');
            const raw = digits ? parseInt(digits, 10) : 0;
            this.value = raw > 0 ? String(raw).replace(/\B(?=(\d{3})+(?!\d))/g, '.') : (this.value.trim() === '0' ? '0' : '');
        });
    });

    // Deteksi Duplikasi NIK Mustahik di Tahun yang Sama
    (function () {
        const nikInput = document.getElementById('nikInputPdy');
        const tglKegiatanInput = document.getElementById('tanggalKegiatanPdy');
        const tglPenyerahanInput = document.getElementById('tanggalPenyerahanPdy');
        const modalEl = document.getElementById('nikDuplicateModal');
        const msgEl = document.getElementById('nikDuplicateModalMessage');
        const detailsEl = document.getElementById('nikDuplicateModalDetails');
        const feedbackEl = document.getElementById('nikDuplicateFeedback');
        const submitBtn = document.getElementById('btnSubmitPdy');
        const formEl = nikInput ? nikInput.closest('form') : null;

        if (!nikInput || !modalEl) return;

        let checkTimer = null;
        let lastCheckedKey = '';
        let bsModal = null;
        let isNikBlocked = false;
        let lastDuplicateData = null;

        function getSelectedYear() {
            const valPenyerahan = tglPenyerahanInput ? tglPenyerahanInput.value : '';
            const valKegiatan = tglKegiatanInput ? tglKegiatanInput.value : '';
            const rawDate = valPenyerahan || valKegiatan;
            if (rawDate && /^\d{4}/.test(rawDate)) {
                return rawDate.substring(0, 4);
            }
            return String(new Date().getFullYear());
        }

        function escapeHtml(str) {
            return String(str ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        }

        function setBlockedState(blocked, messageText = '') {
            isNikBlocked = blocked;
            if (blocked) {
                nikInput.classList.add('is-invalid');
                if (feedbackEl) {
                    feedbackEl.textContent = messageText || 'NIK sudah menerima bantuan di tahun ini.';
                }
                if (submitBtn) {
                    submitBtn.disabled = true;
                    submitBtn.classList.add('opacity-50');
                }
            } else {
                nikInput.classList.remove('is-invalid');
                if (feedbackEl) {
                    feedbackEl.textContent = '';
                }
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.classList.remove('opacity-50');
                }
            }
        }

        function showDuplicateModal(nik, tahun, records) {
            if (!records || !records.length) return;

            const datesList = records.map(r => `<strong>${escapeHtml(r.tanggal_formatted)}</strong>`).join(', ');
            const plainDates = records.map(r => r.tanggal_formatted).join(', ');

            msgEl.innerHTML = `NIK <strong>${escapeHtml(nik)}</strong> sudah mendapatkan bantuan di tahun <strong>${escapeHtml(tahun)}</strong> pada tanggal ${datesList}.`;

            let listHtml = '<div class="list-group list-group-flush border rounded small">';
            records.forEach(r => {
                listHtml += `
                    <div class="list-group-item bg-light py-2 px-3">
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="fw-bold text-dark">${escapeHtml(r.nama_mustahik_lembaga)}</span>
                            <span class="badge bg-danger-subtle text-danger border border-danger">${escapeHtml(r.tanggal_formatted)}</span>
                        </div>
                        <div class="text-muted mt-1">
                            Program: <strong>${escapeHtml(r.nama_program)}</strong> (${escapeHtml(r.jenis_bantuan)}) &bull; Rp ${escapeHtml(r.nominal_bantuan)}
                        </div>
                    </div>
                `;
            });
            listHtml += '</div>';
            detailsEl.innerHTML = listHtml;

            setBlockedState(true, `Tidak dapat disimpan: NIK sudah menerima bantuan pada ${plainDates}.`);

            if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
                if (!bsModal) {
                    bsModal = new bootstrap.Modal(modalEl);
                }
                bsModal.show();
            }
        }

        function checkNikDatabase(force = false) {
            const nik = nikInput.value.trim();
            if (!nik) {
                lastCheckedKey = '';
                lastDuplicateData = null;
                setBlockedState(false);
                return;
            }

            const tahun = getSelectedYear();
            const key = `${nik}_${tahun}`;
            if (!force && key === lastCheckedKey) {
                if (isNikBlocked && lastDuplicateData) {
                    showDuplicateModal(nik, lastDuplicateData.tahun, lastDuplicateData.records);
                }
                return;
            }
            lastCheckedKey = key;

            const url = `{{ route('bidang2.pendayagunaan.check-nik') }}?nik=${encodeURIComponent(nik)}&tahun=${encodeURIComponent(tahun)}`;

            fetch(url, {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(res => res.ok ? res.json() : null)
            .then(data => {
                if (data && data.exists && Array.isArray(data.records) && data.records.length > 0) {
                    lastDuplicateData = { tahun: data.tahun || tahun, records: data.records };
                    showDuplicateModal(nik, data.tahun || tahun, data.records);
                } else {
                    lastDuplicateData = null;
                    setBlockedState(false);
                }
            })
            .catch(() => {});
        }

        nikInput.addEventListener('input', function () {
            clearTimeout(checkTimer);
            const val = this.value.trim();
            if (!val) {
                lastCheckedKey = '';
                lastDuplicateData = null;
                setBlockedState(false);
                return;
            }
            if (val.length >= 16) {
                checkNikDatabase();
            } else {
                checkTimer = setTimeout(() => checkNikDatabase(), 500);
            }
        });

        nikInput.addEventListener('change', function () {
            clearTimeout(checkTimer);
            if (this.value.trim().length > 0) {
                checkNikDatabase(true);
            } else {
                setBlockedState(false);
            }
        });

        [tglKegiatanInput, tglPenyerahanInput].forEach(inp => {
            if (inp) {
                inp.addEventListener('change', function () {
                    if (nikInput.value.trim().length > 0) {
                        checkNikDatabase(true);
                    }
                });
            }
        });

        if (formEl) {
            formEl.addEventListener('submit', function (e) {
                if (isNikBlocked) {
                    e.preventDefault();
                    if (lastDuplicateData) {
                        showDuplicateModal(nikInput.value.trim(), lastDuplicateData.tahun, lastDuplicateData.records);
                    }
                }
            });
        }

        // Cek otomatis saat halaman dimuat jika input NIK sudah terisi (mis. dari old('nik'))
        if (nikInput.value.trim().length > 0) {
            checkNikDatabase(true);
        }
    })();
</script>
@endpush
