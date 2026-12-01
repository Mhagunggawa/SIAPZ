@php
    $totalNominal = (float) ($totalNominal ?? 0);
    $jumlahPenerimaan = (int) ($jumlahPenerimaan ?? 0);
    $nominalLabel = $nominalLabel ?? 'Total Nominal Transaksi';
    $penerimaanLabel = $penerimaanLabel ?? 'Jumlah Penerimaan';
    $extraItems = $extraItems ?? [];
@endphp
<div class="border-top px-3 px-md-4 py-3" style="background-color: #EAF5F0; border-top: 2px solid #C8E6D8 !important;" data-table-summary>
    <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
        <div class="d-flex align-items-center gap-2">
            <span class="rounded-2 d-inline-flex align-items-center justify-content-center text-white flex-shrink-0"
                  style="width: 34px; height: 34px; background-color: #164D3A;">
                <i class="bi bi-calculator-fill"></i>
            </span>
            <div>
                <div class="fw-bold text-dark small text-uppercase" style="letter-spacing: 0.3px;">Ringkasan Otomatis Tabel</div>
                <div class="text-muted" style="font-size: 0.78rem;">Total dihitung otomatis berdasarkan seluruh hasil pencarian &amp; filter aktif</div>
            </div>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2 gap-md-3">
            <div class="bg-white rounded-3 px-3 py-2 border shadow-xs" style="border-color: #C8E6D8 !important;">
                <div class="text-muted fw-semibold" style="font-size: 0.74rem;">{{ $nominalLabel }}</div>
                <div class="fw-bold fs-6 font-monospace" style="color: #164D3A;" data-summary-total-nominal>
                    {{ \App\Support\TransactionSummaryHelper::formatRupiah($totalNominal) }}
                </div>
            </div>
            <div class="bg-white rounded-3 px-3 py-2 border shadow-xs" style="border-color: #C8E6D8 !important;">
                <div class="text-muted fw-semibold" style="font-size: 0.74rem;">{{ $penerimaanLabel }}</div>
                <div class="fw-bold fs-6 text-primary" data-summary-jumlah-penerimaan>
                    {{ number_format($jumlahPenerimaan, 0, ',', '.') }} Penerimaan
                </div>
            </div>
            @foreach($extraItems as $extra)
                <div class="bg-white rounded-3 px-3 py-2 border shadow-xs" style="border-color: #E2E8F0 !important;">
                    <div class="text-muted fw-semibold" style="font-size: 0.74rem;">{{ $extra['label'] }}</div>
                    <div class="fw-bold fs-6 {{ $extra['class'] ?? 'text-dark' }}">
                        {{ $extra['value'] }}
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>
