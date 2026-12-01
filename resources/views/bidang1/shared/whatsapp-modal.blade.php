@once
<!-- Modal Kirim Pesan WhatsApp Muzaki (Pilihan WhatsApp Web / Aplikasi WhatsApp) -->
<div class="modal fade" id="modalKirimWhatsappMuzaki" tabindex="-1" aria-labelledby="modalKirimWhatsappMuzakiLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 14px; overflow: hidden;">
            <div class="modal-header text-white py-3 px-4" style="background-color: #164D3A;">
                <div class="d-flex align-items-center gap-2">
                    <i class="bi bi-whatsapp text-warning fs-4"></i>
                    <div>
                        <h6 class="modal-title fw-bold mb-0 text-white" id="modalKirimWhatsappMuzakiLabel">
                            Kirim Konfirmasi via WhatsApp
                        </h6>
                        <small class="text-white-50" id="waModalSubtitle">Pilih WhatsApp Web atau Aplikasi WhatsApp</small>
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>

            <div class="modal-body p-4" style="background-color: #F8FAF9;">
                <div class="mb-3">
                    <label class="form-label small fw-bold text-dark mb-1" for="waTargetPhoneInput">
                        <i class="bi bi-telephone-fill text-success me-1"></i>Nomor WhatsApp Muzaki
                    </label>
                    <input type="text"
                           id="waTargetPhoneInput"
                           class="form-control font-monospace fw-semibold"
                           placeholder="Contoh: 081234567890 atau 6281234567890">
                    <div class="form-text small" id="waPhoneStatusHint">
                        Nomor otomatis diambil dari profil muzaki dan disesuaikan ke format kode negara (62).
                    </div>
                </div>

                <div class="mb-2">
                    <label class="form-label small fw-bold text-dark mb-1" for="waMessageTemplateInput">
                        <i class="bi bi-chat-left-text-fill text-success me-1"></i>Template Pesan (Dapat Diedit Sebelum Dikirim)
                    </label>
                    <textarea id="waMessageTemplateInput"
                              class="form-control"
                              rows="4"
                              style="font-size: 0.92rem; line-height: 1.5;"></textarea>
                </div>

                <div class="alert alert-warning py-2 px-3 small mb-0 mt-3 border-warning-subtle">
                    <i class="bi bi-info-circle-fill me-1"></i>
                    Pesan tidak langsung terkirim otomatis. Anda akan diarahkan ke kolom chat WhatsApp dengan teks template di atas sudah terisi.
                </div>
            </div>

            <div class="modal-footer bg-white py-3 px-4 d-flex flex-wrap justify-content-between gap-2 border-top">
                <button type="button" class="btn btn-sm btn-light border" data-bs-dismiss="modal">Batal</button>
                <div class="d-flex flex-wrap gap-2">
                    <button type="button" class="btn btn-sm btn-outline-success fw-bold px-3" id="btnLaunchWaWeb">
                        <i class="bi bi-globe me-1"></i> WhatsApp Web
                    </button>
                    <button type="button" class="btn btn-sm btn-success fw-bold px-3 shadow-sm" id="btnLaunchWaApp">
                        <i class="bi bi-whatsapp me-1"></i> Aplikasi WhatsApp
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Perlindungan: Nomor WhatsApp Tidak Ditemukan / Tidak Valid -->
<div class="modal fade" id="modalWaPhoneInvalid" tabindex="-1" aria-labelledby="modalWaPhoneInvalidLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 14px; overflow: hidden;">
            <div class="modal-header bg-danger-subtle border-danger-subtle py-3 px-4">
                <h6 class="modal-title fw-bold text-danger d-flex align-items-center mb-0" id="modalWaPhoneInvalidLabel">
                    <i class="bi bi-exclamation-octagon-fill text-danger me-2 fs-4"></i>
                    <span id="waInvalidTitle">Nomor WhatsApp Tidak Valid</span>
                </h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body p-4">
                <p class="mb-2 text-dark fw-semibold" id="waInvalidMessage"></p>
                <div class="alert alert-light border small text-muted mb-0 mt-2">
                    <i class="bi bi-info-circle-fill text-primary me-1"></i>
                    Format nomor WhatsApp yang valid minimal 10 digit angka (contoh: <code>081234567890</code> atau <code>6281234567890</code>). Anda dapat mengisi nomor secara manual atau melengkapinya pada profil muzaki.
                </div>
            </div>
            <div class="modal-footer bg-light py-2.5 px-4 d-flex justify-content-between align-items-center">
                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Tutup</button>
                <button type="button" class="btn btn-sm btn-baznas fw-bold" id="btnWaFillManual">
                    <i class="bi bi-pencil-square me-1"></i> Isi Nomor Manual
                </button>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const waModalEl = document.getElementById('modalKirimWhatsappMuzaki');
    const waSubtitleEl = document.getElementById('waModalSubtitle');
    const waPhoneInput = document.getElementById('waTargetPhoneInput');
    const waPhoneHint = document.getElementById('waPhoneStatusHint');
    const waMessageInput = document.getElementById('waMessageTemplateInput');
    const btnWaWeb = document.getElementById('btnLaunchWaWeb');
    const btnWaApp = document.getElementById('btnLaunchWaApp');

    const waInvalidModalEl = document.getElementById('modalWaPhoneInvalid');
    const waInvalidTitleEl = document.getElementById('waInvalidTitle');
    const waInvalidMsgEl = document.getElementById('waInvalidMessage');
    const btnWaFillManual = document.getElementById('btnWaFillManual');

    if (!waModalEl || !waPhoneInput || !waMessageInput) return;

    let pendingWaContext = null;

    function normalizeWaPhone(raw) {
        let digits = String(raw || '').replace(/[^0-9]/g, '');
        if (!digits) return '';
        if (digits.startsWith('0')) {
            digits = '62' + digits.substring(1);
        } else if (digits.startsWith('8')) {
            digits = '62' + digits;
        }
        return digits;
    }

    function validateWaPhone(raw) {
        const cleaned = String(raw || '').trim();
        if (!cleaned || cleaned === '-') {
            return { valid: false, reason: 'missing', digits: '' };
        }
        const digits = normalizeWaPhone(cleaned);
        // Nomor valid: hanya angka setelah normalisasi, diawali 62 (atau kode negara valid), panjang 10..15 digit, bukan semua 0
        if (!digits || digits.length < 10 || digits.length > 15 || !/^62[1-9][0-9]{7,12}$/.test(digits)) {
            return { valid: false, reason: 'invalid', digits: digits };
        }
        return { valid: true, reason: null, digits: digits };
    }

    function updatePhoneHint(raw) {
        if (!waPhoneHint) return;
        const check = validateWaPhone(raw);
        if (!check.valid) {
            waPhoneInput.classList.add('is-invalid');
            if (check.reason === 'missing') {
                waPhoneHint.innerHTML = '<span class="text-danger fw-semibold"><i class="bi bi-exclamation-triangle-fill me-1"></i>Nomor HP/WA muzaki tidak ditemukan. Silakan isi nomor yang valid.</span>';
            } else {
                waPhoneHint.innerHTML = '<span class="text-danger fw-semibold"><i class="bi bi-exclamation-triangle-fill me-1"></i>Nomor tidak valid. Gunakan format 08... atau 628... (10-15 digit).</span>';
            }
        } else {
            waPhoneInput.classList.remove('is-invalid');
            waPhoneHint.innerHTML = `<span class="text-success"><i class="bi bi-check-circle-fill me-1"></i>Format tujuan WhatsApp valid: <code>+${check.digits}</code></span>`;
        }
    }

    function populateWaModal(ctx) {
        const normalized = normalizeWaPhone(ctx.rawPhone);
        waPhoneInput.value = normalized || ctx.rawPhone;
        updatePhoneHint(waPhoneInput.value);

        if (waSubtitleEl) {
            waSubtitleEl.textContent = `${ctx.nama} • No. Bukti: ${ctx.nomor}`;
        }

        waMessageInput.value = `Assalamualaikum ${ctx.nama}, Terimakasih telah menyalurkan ZIS ke BAZNAS Kota Gorontalo sebesar Rp ${ctx.nominal} pada ${ctx.tanggal}. No Bukti : ${ctx.nomor}`;
    }

    function showInvalidPhoneModal(nama, rawPhone, reason) {
        if (!waInvalidModalEl || typeof bootstrap === 'undefined') return;

        if (reason === 'missing') {
            if (waInvalidTitleEl) waInvalidTitleEl.textContent = 'Nomor WhatsApp Tidak Ditemukan';
            if (waInvalidMsgEl) {
                waInvalidMsgEl.textContent = `Nomor WhatsApp untuk muzaki "${nama}" tidak ditemukan atau belum diisi di database.`;
            }
        } else {
            if (waInvalidTitleEl) waInvalidTitleEl.textContent = 'Nomor WhatsApp Tidak Valid';
            if (waInvalidMsgEl) {
                waInvalidMsgEl.textContent = `Nomor "${rawPhone}" pada muzaki "${nama}" bukan format nomor WhatsApp yang valid.`;
            }
        }

        bootstrap.Modal.getOrCreateInstance(waInvalidModalEl).show();
    }

    document.addEventListener('click', function (e) {
        const btn = e.target.closest('.btn-kirim-wa-muzaki');
        if (!btn) return;

        const ctx = {
            nama: (btn.dataset.nama || 'Muzaki').trim(),
            rawPhone: (btn.dataset.phone || '').trim(),
            nominal: (btn.dataset.nominal || '0').trim(),
            tanggal: (btn.dataset.tanggal || '-').trim(),
            nomor: (btn.dataset.nomor || '-').trim()
        };
        pendingWaContext = ctx;
        populateWaModal(ctx);

        const check = validateWaPhone(ctx.rawPhone);
        if (!check.valid) {
            showInvalidPhoneModal(ctx.nama, ctx.rawPhone, check.reason);
            return;
        }

        if (typeof bootstrap !== 'undefined') {
            bootstrap.Modal.getOrCreateInstance(waModalEl).show();
        }
    });

    btnWaFillManual?.addEventListener('click', function () {
        if (typeof bootstrap === 'undefined') return;
        const invalidModal = bootstrap.Modal.getInstance(waInvalidModalEl);
        invalidModal?.hide();
        if (pendingWaContext) {
            populateWaModal(pendingWaContext);
        }
        const mainModal = bootstrap.Modal.getOrCreateInstance(waModalEl);
        mainModal.show();
        setTimeout(() => {
            waPhoneInput.focus();
            waPhoneInput.select();
        }, 350);
    });

    waPhoneInput.addEventListener('input', function () {
        updatePhoneHint(this.value);
    });

    function openWhatsappTarget(mode) {
        const check = validateWaPhone(waPhoneInput.value);
        if (!check.valid) {
            updatePhoneHint(waPhoneInput.value);
            waPhoneInput.focus();
            const nama = pendingWaContext ? pendingWaContext.nama : 'Muzaki';
            if (typeof bootstrap !== 'undefined') {
                bootstrap.Modal.getInstance(waModalEl)?.hide();
            }
            showInvalidPhoneModal(nama, waPhoneInput.value.trim(), check.reason);
            return;
        }

        const text = encodeURIComponent(waMessageInput.value || '');
        const url = mode === 'web'
            ? `https://web.whatsapp.com/send?phone=${check.digits}&text=${text}`
            : `whatsapp://send?phone=${check.digits}&text=${text}`;

        if (mode === 'web') {
            window.open(url, '_blank', 'noopener');
        } else {
            window.location.href = url;
        }
    }

    btnWaWeb?.addEventListener('click', () => openWhatsappTarget('web'));
    btnWaApp?.addEventListener('click', () => openWhatsappTarget('app'));
});
</script>
@endpush
@endonce
