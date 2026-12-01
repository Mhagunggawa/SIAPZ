<?php

namespace App\Http\Controllers\Bidang3;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use App\Models\PenerimaanPengumpulan;
use App\Models\ArsipPendistribusian;
use App\Models\ArsipPendayagunaan;
use App\Models\ArsipDataMaster;
use App\Models\ActivityLog;
use App\Support\TransactionSummaryHelper;

class InfakTerikatController extends Controller
{
    public function index(Request $request)
    {
        $tahun = (int) $request->get('tahun', date('Y'));
        $bulan = $request->get('bulan');
        $hasDateRange = TransactionSummaryHelper::parseDate($request->query('tanggal_mulai')) !== null
            || TransactionSummaryHelper::parseDate($request->query('tanggal_selesai')) !== null;

        // 1. Penerimaan Infak Terikat dari Bidang 1
        $queryMasuk = PenerimaanPengumpulan::where('jumlah_infak_terikat', '>', 0);
        TransactionSummaryHelper::applyDateFilter($queryMasuk, $request, 'tanggal_penerimaan', $tahun, $bulan);

        $peruntukanOptions = (clone $queryMasuk)->pluck('keterangan')
            ->filter()
            ->unique()
            ->sort()
            ->values();

        if ($request->filled('peruntukan')) {
            $queryMasuk->where('keterangan', $request->peruntukan);
        }

        if ($request->filled('search')) {
            $s = $request->search;
            $queryMasuk->where(function($q) use ($s) {
                $q->where('nomor_bukti', 'like', "%{$s}%")
                  ->orWhere('keterangan', 'like', "%{$s}%");
            });
        }

        $summaryMasuk = TransactionSummaryHelper::summarizeQuery($queryMasuk, 'jumlah_infak_terikat');
        $totalMasuk = $summaryMasuk['total_nominal'];
        $mutasiMasuk = $queryMasuk->latest('tanggal_penerimaan')->paginate(15, ['*'], 'page_masuk')->withQueryString();

        // 2. Penyaluran Dana Terikat dari Bidang 2 (Pendistribusian + Pendayagunaan, selaras dengan AsnafController)
        $queryDist = $hasDateRange
            ? ArsipPendistribusian::query()
                ->where(function ($q) {
                    $q->where('status_proposal', 'selesai')
                      ->orWhere('sub_kategori', 'rlhb')
                      ->orWhereRaw('LOWER(nama_kegiatan) LIKE ?', ['%rlhb%'])
                      ->orWhereRaw("LOWER(COALESCE(nama_bencana, '')) LIKE ?", ['%rlhb%'])
                      ->orWhereRaw('LOWER(nama_kegiatan) LIKE ?', ['%rumah layak huni%']);
                })
            : ArsipPendistribusian::forBidang3($tahun, $bulan);

        $queryDist->where(function ($q) {
            $q->where('sumber_dana', 'like', '%terikat%')
              ->orWhere('keterangan', 'like', '%terikat%')
              ->orWhere('nama_kegiatan', 'like', '%terikat%');
        });

        $queryDaya = ArsipPendayagunaan::where('status_proposal', 'selesai')
            ->when(!$hasDateRange, function ($q) use ($tahun, $bulan) {
                $q->whereYear('tanggal_penyerahan', $tahun)
                  ->when($bulan, fn ($sq) => $sq->whereMonth('tanggal_penyerahan', $bulan));
            })
            ->where(function ($q) {
                $q->where('catatan', 'like', '%terikat%')
                  ->orWhere('nama_program', 'like', '%terikat%');
            });

        if ($request->filled('search_keluar')) {
            $sk = $request->search_keluar;
            $queryDist->where(function ($q) use ($sk) {
                $q->where('nomor_arsip', 'like', "%{$sk}%")
                  ->orWhere('nama_kegiatan', 'like', "%{$sk}%")
                  ->orWhere('nama_penerima_kelompok', 'like', "%{$sk}%");
            });
            $queryDaya->where(function ($q) use ($sk) {
                $q->where('nomor_arsip', 'like', "%{$sk}%")
                  ->orWhere('nama_program', 'like', "%{$sk}%")
                  ->orWhere('nama_mustahik_lembaga', 'like', "%{$sk}%");
            });
        }

        $distItems = $queryDist->get()->map(fn ($r) => (object) [
            'id'                     => $r->id,
            'source'                 => 'pendistribusian',
            'nomor_arsip'            => $r->nomor_arsip,
            'tanggal_penyaluran'     => $r->tanggal_penyaluran ?? $r->tanggal_kegiatan,
            'nama_kegiatan'          => $r->nama_kegiatan,
            'lokasi_kegiatan'        => $r->lokasi_kegiatan,
            'nama_penerima_kelompok' => $r->nama_penerima_kelompok,
            'jumlah_kk_jiwa'         => (int) $r->jumlah_kk_jiwa,
            'total_anggaran'         => (float) $r->total_anggaran,
        ]);

        $dayaItems = $queryDaya->get()->map(fn ($r) => (object) [
            'id'                     => $r->id,
            'source'                 => 'pendayagunaan',
            'nomor_arsip'            => $r->nomor_arsip,
            'tanggal_penyaluran'     => $r->tanggal_penyerahan ?? $r->tanggal_kegiatan,
            'nama_kegiatan'          => $r->nama_program,
            'lokasi_kegiatan'        => $r->lokasi,
            'nama_penerima_kelompok' => $r->nama_mustahik_lembaga,
            'jumlah_kk_jiwa'         => (int) $r->jumlah_penerima,
            'total_anggaran'         => (float) $r->nominal_bantuan,
        ]);

        $keluarAll = $distItems->concat($dayaItems)
            ->when($hasDateRange, fn ($col) => $col->filter(fn ($item) => TransactionSummaryHelper::matchesDateRange($item->tanggal_penyaluran, $request)))
            ->sortByDesc(fn ($item) => ($item->tanggal_penyaluran?->format('Y-m-d') ?? '0000-00-00') . '-' . str_pad((string) $item->id, 10, '0', STR_PAD_LEFT))
            ->values();

        $totalKeluar = (float) $keluarAll->sum('total_anggaran');
        $summaryKeluar = [
            'total_nominal' => $totalKeluar,
            'jumlah_penerimaan' => 0,
            'jumlah_transaksi' => $keluarAll->count(),
        ];
        $perPage = 15;
        $currentPage = Paginator::resolveCurrentPage('page_keluar');
        $mutasiKeluar = new LengthAwarePaginator(
            $keluarAll->forPage($currentPage, $perPage)->values(),
            $keluarAll->count(),
            $perPage,
            $currentPage,
            [
                'path'     => $request->url(),
                'query'    => $request->query(),
                'pageName' => 'page_keluar',
            ]
        );

        $saldoTerikat = $totalMasuk - $totalKeluar;
        $flexiTables = ArsipDataMaster::where('scope', 'bidang3_infak_terikat')->latest()->get();

        ActivityLog::record('view', 'bidang_3', null, "Melihat buku pembantu infak terikat Tahun {$tahun}");

        return view('bidang3.infak-terikat.index', compact(
            'tahun',
            'bulan',
            'peruntukanOptions',
            'mutasiMasuk',
            'totalMasuk',
            'summaryMasuk',
            'mutasiKeluar',
            'totalKeluar',
            'summaryKeluar',
            'saldoTerikat',
            'flexiTables'
        ));
    }
}
