<?php

namespace App\Http\Controllers\Bidang4;

use App\Http\Controllers\ArsipFileController;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\ArsipDisposisi;
use App\Models\ArsipDokumenAdministrasi;
use App\Models\ArsipSuratKeluar;
use App\Models\ArsipSuratMasuk;
use Illuminate\Http\Request;

class RecycleBinController extends Controller
{
    private function resolveType(string $type): array
    {
        return match ($type) {
            'surat_masuk' => [
                'model'     => ArsipSuratMasuk::class,
                'label'     => 'Surat Masuk',
                'file_col'  => 'file_surat',
                'name_attr' => 'nomor_surat',
            ],
            'surat_keluar' => [
                'model'     => ArsipSuratKeluar::class,
                'label'     => 'Surat Keluar',
                'file_col'  => 'file_surat',
                'name_attr' => 'nomor_surat',
            ],
            'disposisi' => [
                'model'     => ArsipDisposisi::class,
                'label'     => 'Lembar Disposisi',
                'file_col'  => 'file_lembar_disposisi',
                'name_attr' => 'nomor_surat_rujukan',
            ],
            'dokumen' => [
                'model'     => ArsipDokumenAdministrasi::class,
                'label'     => 'Dokumen SK & SOP',
                'file_col'  => 'file_dokumen',
                'name_attr' => 'judul_dokumen',
            ],
            default => abort(404),
        };
    }

    public function index(Request $request)
    {
        $jenis = (string) $request->get('jenis', 'all');
        $search = trim((string) $request->get('search', ''));
        $searchLower = mb_strtolower($search);

        $items = collect();

        // 1. Surat Masuk
        $smTrashed = ArsipSuratMasuk::onlyTrashed()->latest('deleted_at')->get();
        foreach ($smTrashed as $sm) {
            $items->push([
                'type'       => 'surat_masuk',
                'type_label' => 'Surat Masuk',
                'badge_cls'  => 'bg-success-subtle text-success border-success-subtle',
                'icon'       => 'bi-inbox-fill',
                'id'         => $sm->id,
                'number'     => $sm->nomor_surat,
                'title'      => $sm->perihal,
                'party'      => 'Pengirim: ' . $sm->pengirim,
                'date'       => $sm->tanggal_diterima ? $sm->tanggal_diterima->format('d/m/Y') : '-',
                'deleted_at' => $sm->deleted_at,
                'file_path'  => $sm->file_surat,
            ]);
        }

        // 2. Surat Keluar
        $skTrashed = ArsipSuratKeluar::onlyTrashed()->latest('deleted_at')->get();
        foreach ($skTrashed as $sk) {
            $items->push([
                'type'       => 'surat_keluar',
                'type_label' => 'Surat Keluar',
                'badge_cls'  => 'bg-primary-subtle text-primary border-primary-subtle',
                'icon'       => 'bi-send-check-fill',
                'id'         => $sk->id,
                'number'     => $sk->nomor_surat,
                'title'      => $sk->perihal,
                'party'      => 'Tujuan: ' . $sk->tujuan,
                'date'       => $sk->tanggal_surat ? $sk->tanggal_surat->format('d/m/Y') : '-',
                'deleted_at' => $sk->deleted_at,
                'file_path'  => $sk->file_surat,
            ]);
        }

        // 3. Disposisi
        $dpTrashed = ArsipDisposisi::onlyTrashed()->latest('deleted_at')->get();
        foreach ($dpTrashed as $dp) {
            $items->push([
                'type'       => 'disposisi',
                'type_label' => 'Lembar Disposisi',
                'badge_cls'  => 'bg-warning-subtle text-dark border-warning-subtle',
                'icon'       => 'bi-journal-check',
                'id'         => $dp->id,
                'number'     => $dp->nomor_surat_rujukan ?: ('DISP-' . $dp->id),
                'title'      => $dp->perihal ?: $dp->catatan_instruksi,
                'party'      => $dp->pemberi_disposisi . ' → ' . $dp->tujuan_disposisi,
                'date'       => $dp->tanggal_disposisi ? $dp->tanggal_disposisi->format('d/m/Y') : '-',
                'deleted_at' => $dp->deleted_at,
                'file_path'  => $dp->file_lembar_disposisi,
            ]);
        }

        // 4. Dokumen Administrasi (SK & SOP)
        $dkTrashed = ArsipDokumenAdministrasi::onlyTrashed()->latest('deleted_at')->get();
        foreach ($dkTrashed as $dk) {
            $items->push([
                'type'       => 'dokumen',
                'type_label' => 'Dokumen SK & SOP',
                'badge_cls'  => 'bg-info-subtle text-info-emphasis border-info-subtle',
                'icon'       => 'bi-file-earmark-text-fill',
                'id'         => $dk->id,
                'number'     => $dk->nomor_dokumen ?: ('DOK-' . $dk->id),
                'title'      => $dk->judul_dokumen,
                'party'      => 'Kategori: ' . strtoupper((string) $dk->kategori_dokumen),
                'date'       => $dk->tanggal_dokumen ? $dk->tanggal_dokumen->format('d/m/Y') : ('Tahun ' . $dk->tahun),
                'deleted_at' => $dk->deleted_at,
                'file_path'  => $dk->file_dokumen,
            ]);
        }

        $counts = [
            'all'          => $items->count(),
            'surat_masuk'  => $smTrashed->count(),
            'surat_keluar' => $skTrashed->count(),
            'disposisi'    => $dpTrashed->count(),
            'dokumen'      => $dkTrashed->count(),
        ];

        if ($jenis !== 'all' && isset($counts[$jenis])) {
            $items = $items->where('type', $jenis);
        }

        if ($searchLower !== '') {
            $items = $items->filter(function ($it) use ($searchLower) {
                $haystack = mb_strtolower($it['number'] . ' ' . $it['title'] . ' ' . $it['party'] . ' ' . $it['type_label']);
                return str_contains($haystack, $searchLower);
            });
        }

        $items = $items->sortByDesc('deleted_at')->values();
        $isAdmin = $request->user()->isAdmin();

        return view('bidang4.recycle-bin.index', compact('items', 'counts', 'jenis', 'search', 'isAdmin'));
    }

    public function restore(Request $request, string $type, int $id)
    {
        abort_unless($request->user()->is_active && $request->user()->canEditBidang('4'), 403);

        $meta = $this->resolveType($type);
        $modelClass = $meta['model'];
        $record = $modelClass::onlyTrashed()->findOrFail($id);
        $name = $record->{$meta['name_attr']} ?: ('#' . $record->id);

        $record->restore();

        ActivityLog::record(
            'update',
            'bidang_4',
            (string) $record->id,
            "Memulihkan {$meta['label']} [{$name}] dari Kotak Sampah"
        );

        return back()->with('success', "{$meta['label']} [{$name}] berhasil dipulihkan kembali ke daftar utama.");
    }

    public function forceDelete(Request $request, string $type, int $id)
    {
        abort_unless(
            $request->user()->is_active && $request->user()->isAdmin(),
            403,
            'Hanya Admin yang dapat menghapus data secara permanen dari Kotak Sampah.'
        );

        $meta = $this->resolveType($type);
        $modelClass = $meta['model'];
        $record = $modelClass::onlyTrashed()->findOrFail($id);
        $name = $record->{$meta['name_attr']} ?: ('#' . $record->id);
        $fileCol = $meta['file_col'];

        if ($fileCol && !empty($record->{$fileCol})) {
            ArsipFileController::delete($record->{$fileCol});
        }

        $record->forceDelete();

        ActivityLog::record(
            'delete',
            'bidang_4',
            (string) $id,
            "Menghapus permanen {$meta['label']} [{$name}] dari Kotak Sampah"
        );

        return back()->with('success', "{$meta['label']} [{$name}] telah dihapus secara permanen dari sistem.");
    }

    public function emptyTrash(Request $request)
    {
        abort_unless(
            $request->user()->is_active && $request->user()->isAdmin(),
            403,
            'Hanya Admin yang dapat mengosongkan Kotak Sampah secara permanen.'
        );

        $jenis = (string) $request->input('jenis', 'all');
        $types = ($jenis !== 'all' && in_array($jenis, ['surat_masuk', 'surat_keluar', 'disposisi', 'dokumen'], true))
            ? [$jenis]
            : ['surat_masuk', 'surat_keluar', 'disposisi', 'dokumen'];

        $totalDeleted = 0;

        foreach ($types as $t) {
            $meta = $this->resolveType($t);
            $modelClass = $meta['model'];
            $fileCol = $meta['file_col'];

            $trashedRows = $modelClass::onlyTrashed()->get();
            foreach ($trashedRows as $row) {
                if ($fileCol && !empty($row->{$fileCol})) {
                    ArsipFileController::delete($row->{$fileCol});
                }
                $row->forceDelete();
                $totalDeleted++;
            }
        }

        if ($totalDeleted === 0) {
            return back()->with('info', 'Kotak Sampah sudah kosong.');
        }

        ActivityLog::record(
            'delete',
            'bidang_4',
            'RECYCLE_BIN',
            "Mengosongkan Kotak Sampah Bidang 4 ({$totalDeleted} data dihapus permanen)"
        );

        return back()->with('success', "Berhasil menghapus permanen {$totalDeleted} data dari Kotak Sampah.");
    }
}
