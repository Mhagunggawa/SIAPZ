<div class="{{ $colClass ?? 'col-md-2' }}">
    <label class="form-label small fw-bold text-muted mb-1">Dari Tanggal</label>
    <input type="date" name="tanggal_mulai" class="form-control {{ $inputClass ?? '' }}" value="{{ request('tanggal_mulai') }}">
</div>
<div class="{{ $colClass ?? 'col-md-2' }}">
    <label class="form-label small fw-bold text-muted mb-1">Sampai Tanggal</label>
    <input type="date" name="tanggal_selesai" class="form-control {{ $inputClass ?? '' }}" value="{{ request('tanggal_selesai') }}">
</div>
