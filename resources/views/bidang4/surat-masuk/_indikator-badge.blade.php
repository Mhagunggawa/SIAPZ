@php($indikator = $suratMasuk->indikator_keterlambatan)
@php($align = $align ?? 'center')
<div class="d-inline-flex flex-column align-items-{{ $align }} gap-1">
    <span class="badge {{ $indikator['badge_class'] }} d-inline-flex align-items-center gap-1 text-nowrap"
          data-indikator-warna="{{ $indikator['warna'] }}"
          title="{{ $indikator['keterangan'] }} ({{ $indikator['hari'] }} hari sejak diterima)">
        <i class="bi {{ $indikator['icon'] }}"></i>
        <span>{{ $indikator['label'] }}</span>
    </span>
    <small class="text-muted" style="font-size: 0.74rem;">
        {{ $indikator['hari'] }} hari sejak diterima
    </small>
</div>
