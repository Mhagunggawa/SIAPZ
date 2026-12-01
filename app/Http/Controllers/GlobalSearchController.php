<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Bidang2\ArsipDataMasterController;
use App\Models\ArsipDataMaster;
use App\Models\ArsipDataMasterBaris;
use App\Models\ArsipDisposisi;
use App\Models\ArsipDokumenAdministrasi;
use App\Models\ArsipPendayagunaan;
use App\Models\ArsipPendistribusian;
use App\Models\ArsipPerencanaanBidang1;
use App\Models\ArsipSuratKeluar;
use App\Models\ArsipSuratMasuk;
use App\Models\LaporanKeuanganArsip;
use App\Models\MasterAkunAmil;
use App\Models\Mustahik;
use App\Models\Muzaki;
use App\Models\Opd;
use App\Models\PenerimaanOpd;
use App\Models\PenerimaanPengumpulan;
use App\Models\PenerimaanZakatFitrah;
use App\Models\RkatTarget;
use App\Models\TransaksiAmil;
use App\Models\User;
use Illuminate\Http\Request;

class GlobalSearchController extends Controller
{
    /**
     * Tentukan daftar kode bidang ('1', '2', '3', '4') yang boleh dicari berdasarkan role pengguna.
     * - Admin & Ketua BAZNAS: Semua Bidang ('1', '2', '3', '4')
     * - Waka 1 & Pelaksana Bidang 1: Hanya Bidang '1'
     * - Waka 2 & Pelaksana Bidang 2: Hanya Bidang '2'
     * - Waka 3 & Pelaksana Bidang 3: Hanya Bidang '3'
     * - Pelaksana Administrasi: Hanya Bidang '4'
     */
    public static function allowedBidangsFor(?User $user): array
    {
        if (!$user || !$user->is_active) {
            return [];
        }

        if ($user->isAdmin() || $user->isKetua()) {
            return ['1', '2', '3', '4'];
        }

        $roleName = $user->role?->name ?? '';

        return match ($roleName) {
            'waka_1', 'pelaksana_pengumpulan', 'pelaksana_pelaporan_perencanaan' => ['1'],
            'waka_2', 'pelaksana_pendistribusian', 'pelaksana_pendayagunaan'     => ['2'],
            'waka_3', 'pelaksana_keuangan', 'pelaksana_pelaporan_keuangan'       => ['3'],
            'pelaksana_administrasi'                                             => ['4'],
            default                                                              => [],
        };
    }

    public function search(Request $request)
    {
        $user = $request->user();
        $allowedBidangs = self::allowedBidangsFor($user);

        $q = trim((string) $request->query('q', ''));
        $filterBidang = trim((string) $request->query('bidang', 'all'));

        if ($q === '' || empty($allowedBidangs)) {
            return response()->json([
                'query'           => $q,
                'allowed_bidangs' => $allowedBidangs,
                'results'         => [],
                'counts'          => ['all' => 0, '1' => 0, '2' => 0, '3' => 0, '4' => 0],
            ]);
        }

        // Kumpulkan dari seluruh bidang yang diizinkan agar angka badge jumlah per bidang selalu akurat,
        // lalu saring hasil akhir jika pengguna memilih tab bidang tertentu.
        $activeBidangs = $allowedBidangs;

        $roleName = $user->role?->name ?? '';
        $results = [];
        $like = '%' . $q . '%';

        // =====================================================================
        // BIDANG 1: PENGUMPULAN
        // =====================================================================
        if (in_array('1', $activeBidangs, true)) {
            // 1. Data Master Muzaki
            $muzakis = Muzaki::where(function ($sub) use ($like) {
                $sub->where('name', 'like', $like)
                    ->orWhere('npwz', 'like', $like)
                    ->orWhere('nik', 'like', $like)
                    ->orWhere('phone', 'like', $like)
                    ->orWhere('address', 'like', $like);
            })->limit(8)->get();

            foreach ($muzakis as $m) {
                $results[] = [
                    'bidang'       => '1',
                    'bidang_label' => 'Bidang 1: Pengumpulan',
                    'kategori'     => 'Data Master Muzaki',
                    'icon'         => 'bi-person-vcard-fill',
                    'title'        => $m->name,
                    'subtitle'     => 'NPWZ: ' . ($m->npwz ?: '-') . ' • NIK: ' . ($m->nik ?: '-') . ' • Tipe: ' . ucfirst($m->type),
                    'meta'         => $m->phone ?: ($m->address ?: 'Muzaki Terdaftar'),
                    'url'          => route('bidang1.muzaki.index', ['search' => $m->name]),
                ];
            }

            if ($roleName !== 'pelaksana_pelaporan_perencanaan') {
                // 2. Penerimaan ZIS Bulanan
                $penerimaans = PenerimaanPengumpulan::where(function ($sub) use ($like) {
                    $sub->where('nomor_bukti', 'like', $like)
                        ->orWhere('keterangan', 'like', $like);
                })->latest('tanggal_penerimaan')->limit(6)->get();

                foreach ($penerimaans as $p) {
                    $results[] = [
                        'bidang'       => '1',
                        'bidang_label' => 'Bidang 1: Pengumpulan',
                        'kategori'     => 'Penerimaan ZIS Bulanan',
                        'icon'         => 'bi-wallet2',
                        'title'        => $p->keterangan ?: ('Bukti: ' . $p->nomor_bukti),
                        'subtitle'     => 'No. Bukti: ' . $p->nomor_bukti . ' • Total: Rp ' . number_format((float) $p->total_penerimaan, 0, ',', '.'),
                        'meta'         => $p->tanggal_penerimaan ? $p->tanggal_penerimaan->format('d/m/Y') : '-',
                        'url'          => route('bidang1.penerimaan.index', ['search' => $p->nomor_bukti]),
                    ];
                }

                // 3. Potongan ZIS OPD & Master OPD
                $penerimaanOpds = PenerimaanOpd::with('opd')
                    ->where(function ($sub) use ($like) {
                        $sub->where('nama_pegawai', 'like', $like)
                            ->orWhere('keterangan', 'like', $like)
                            ->orWhereHas('opd', fn ($oq) => $oq->where('name', 'like', $like));
                    })->latest('tanggal_setor')->limit(6)->get();

                foreach ($penerimaanOpds as $po) {
                    $opdName = $po->opd?->name ?? 'OPD';
                    $title = $po->nama_pegawai ? ($po->nama_pegawai . ' (' . $opdName . ')') : $opdName;
                    $results[] = [
                        'bidang'       => '1',
                        'bidang_label' => 'Bidang 1: Pengumpulan',
                        'kategori'     => 'Potongan ZIS OPD',
                        'icon'         => 'bi-building-check',
                        'title'        => $title,
                        'subtitle'     => 'Total Potongan: Rp ' . number_format((float) $po->total_potongan, 0, ',', '.') . ($po->keterangan ? ' • ' . $po->keterangan : ''),
                        'meta'         => $po->tanggal_setor ? $po->tanggal_setor->format('d/m/Y') : ($po->bulan . '/' . $po->tahun),
                        'url'          => route('bidang1.opd.index', ['search' => $po->nama_pegawai ?: $opdName]),
                    ];
                }

                $opds = Opd::where('name', 'like', $like)
                    ->orWhere('code', 'like', $like)
                    ->orWhere('contact_person', 'like', $like)
                    ->limit(5)->get();

                foreach ($opds as $opd) {
                    $results[] = [
                        'bidang'       => '1',
                        'bidang_label' => 'Bidang 1: Pengumpulan',
                        'kategori'     => 'Instansi OPD',
                        'icon'         => 'bi-building',
                        'title'        => $opd->name,
                        'subtitle'     => 'Kode: ' . ($opd->code ?: '-') . ' • Kontak: ' . ($opd->contact_person ?: '-'),
                        'meta'         => $opd->phone ?: 'OPD Kota Gorontalo',
                        'url'          => route('bidang1.opd.index', ['search' => $opd->name]),
                    ];
                }

                // 4. Zakat Fitrah
                $fitrahs = PenerimaanZakatFitrah::where(function ($sub) use ($like) {
                    $sub->where('nama_upz_muzaki', 'like', $like)
                        ->orWhere('lokasi', 'like', $like)
                        ->orWhere('keterangan', 'like', $like);
                })->latest('tanggal')->limit(6)->get();

                foreach ($fitrahs as $f) {
                    $results[] = [
                        'bidang'       => '1',
                        'bidang_label' => 'Bidang 1: Pengumpulan',
                        'kategori'     => 'Zakat Fitrah',
                        'icon'         => 'bi-moon-stars-fill',
                        'title'        => $f->nama_upz_muzaki,
                        'subtitle'     => 'Nominal: Rp ' . number_format((float) $f->nominal_uang, 0, ',', '.') . ' • Jiwa: ' . $f->jumlah_jiwa . ($f->lokasi ? ' • ' . $f->lokasi : ''),
                        'meta'         => $f->tanggal ? $f->tanggal->format('d/m/Y') : (string) $f->tahun_masehi,
                        'url'          => route('bidang1.fitrah.index', ['search' => $f->nama_upz_muzaki]),
                    ];
                }
            }

            if ($roleName !== 'pelaksana_pengumpulan') {
                // 5. Perencanaan Bidang 1
                $perencanaans = ArsipPerencanaanBidang1::where('judul_dokumen', 'like', $like)
                    ->orWhere('keterangan', 'like', $like)
                    ->limit(5)->get();

                foreach ($perencanaans as $pr) {
                    $results[] = [
                        'bidang'       => '1',
                        'bidang_label' => 'Bidang 1: Pengumpulan',
                        'kategori'     => 'Rencana & Laporan B1',
                        'icon'         => 'bi-journal-bookmark-fill',
                        'title'        => $pr->judul_dokumen,
                        'subtitle'     => 'Target: Rp ' . number_format((float) $pr->target_pengumpulan, 0, ',', '.') . ($pr->keterangan ? ' • ' . $pr->keterangan : ''),
                        'meta'         => 'Tahun ' . $pr->tahun,
                        'url'          => route('bidang1.perencanaan.index', ['search' => $pr->judul_dokumen]),
                    ];
                }
            }
        }

        // =====================================================================
        // BIDANG 2: PENDISTRIBUSIAN & PENDAYAGUNAAN
        // =====================================================================
        if (in_array('2', $activeBidangs, true)) {
            // 1. Arsip Pendistribusian
            if ($roleName !== 'pelaksana_pendayagunaan') {
                $distribusis = ArsipPendistribusian::where(function ($sub) use ($like) {
                    $sub->where('nama_penerima_kelompok', 'like', $like)
                        ->orWhere('nomor_arsip', 'like', $like)
                        ->orWhere('nama_kegiatan', 'like', $like)
                        ->orWhere('nama_bencana', 'like', $like)
                        ->orWhere('program_manual', 'like', $like)
                        ->orWhere('lokasi_kegiatan', 'like', $like)
                        ->orWhere('alamat', 'like', $like);
                })->latest('tanggal_kegiatan')->limit(8)->get();

                foreach ($distribusis as $d) {
                    $results[] = [
                        'bidang'       => '2',
                        'bidang_label' => 'Bidang 2: Distribusi & Dayaguna',
                        'kategori'     => 'Arsip Pendistribusian',
                        'icon'         => 'bi-box2-heart-fill',
                        'title'        => $d->nama_penerima_kelompok,
                        'subtitle'     => $d->nama_kegiatan . ' • No: ' . $d->nomor_arsip . ' • Rp ' . number_format((float) $d->total_anggaran, 0, ',', '.'),
                        'meta'         => $d->tanggal_kegiatan ? $d->tanggal_kegiatan->format('d/m/Y') : '-',
                        'url'          => route('bidang2.data-master.index', ['modul' => 'pendistribusian', 'table_id' => 'form_input', 'search' => $d->nama_penerima_kelompok]),
                    ];
                }
            }

            // 2. Arsip Pendayagunaan
            if ($roleName !== 'pelaksana_pendistribusian') {
                $dayagunas = ArsipPendayagunaan::where(function ($sub) use ($like) {
                    $sub->where('nama_mustahik_lembaga', 'like', $like)
                        ->orWhere('nik', 'like', $like)
                        ->orWhere('nomor_arsip', 'like', $like)
                        ->orWhere('nama_program', 'like', $like)
                        ->orWhere('jenis_bantuan', 'like', $like)
                        ->orWhere('lokasi', 'like', $like)
                        ->orWhere('alamat', 'like', $like);
                })->latest('tanggal_kegiatan')->limit(8)->get();

                foreach ($dayagunas as $dy) {
                    $results[] = [
                        'bidang'       => '2',
                        'bidang_label' => 'Bidang 2: Distribusi & Dayaguna',
                        'kategori'     => 'Arsip Pendayagunaan',
                        'icon'         => 'bi-graph-up-arrow',
                        'title'        => $dy->nama_mustahik_lembaga . ($dy->nik ? ' (NIK: ' . $dy->nik . ')' : ''),
                        'subtitle'     => $dy->nama_program . ' (' . $dy->jenis_bantuan . ') • Rp ' . number_format((float) $dy->nominal_bantuan, 0, ',', '.'),
                        'meta'         => $dy->tanggal_kegiatan ? $dy->tanggal_kegiatan->format('d/m/Y') : '-',
                        'url'          => route('bidang2.data-master.index', ['modul' => 'pendayagunaan', 'table_id' => 'form_input', 'search' => $dy->nama_mustahik_lembaga]),
                    ];
                }
            }

            // 3. Data Master Mustahik
            try {
                $mustahiks = Mustahik::where(function ($sub) use ($like) {
                    $sub->where('nama', 'like', $like)
                        ->orWhere('nik', 'like', $like)
                        ->orWhere('no_kk', 'like', $like)
                        ->orWhere('nomor_kartu', 'like', $like)
                        ->orWhere('alamat', 'like', $like)
                        ->orWhere('kelurahan', 'like', $like)
                        ->orWhere('kecamatan', 'like', $like);
                })->limit(6)->get();

                foreach ($mustahiks as $ms) {
                    $results[] = [
                        'bidang'       => '2',
                        'bidang_label' => 'Bidang 2: Distribusi & Dayaguna',
                        'kategori'     => 'Data Master Mustahik',
                        'icon'         => 'bi-people-fill',
                        'title'        => $ms->nama . ($ms->nik ? ' (NIK: ' . $ms->nik . ')' : ''),
                        'subtitle'     => 'Asnaf: ' . ucfirst((string) $ms->asnaf) . ' • Alamat: ' . ($ms->alamat ?: ($ms->kelurahan ?: '-')),
                        'meta'         => $ms->telepon ?: 'Mustahik',
                        'url'          => route('bidang2.mustahik.index', ['search' => $ms->nama]),
                    ];
                }
            } catch (\Throwable $e) {
            }
        }

        // =====================================================================
        // BIDANG 3: KEUANGAN & PELAPORAN
        // =====================================================================
        if (in_array('3', $activeBidangs, true)) {
            // 1. Transaksi Kas & Bank Amil
            $transaksis = TransaksiAmil::with('akunAmil')
                ->where(function ($sub) use ($like) {
                    $sub->where('deskripsi', 'like', $like)
                        ->orWhere('kode_rkat', 'like', $like)
                        ->orWhereHas('akunAmil', fn ($aq) => $aq->where('nama_akun', 'like', $like)->orWhere('kode_akun', 'like', $like));
                })->latest('tanggal')->limit(6)->get();

            foreach ($transaksis as $tr) {
                $results[] = [
                    'bidang'       => '3',
                    'bidang_label' => 'Bidang 3: Keuangan & RKAT',
                    'kategori'     => 'Buku Kas & Bank Amil',
                    'icon'         => 'bi-bank2',
                    'title'        => $tr->deskripsi,
                    'subtitle'     => ($tr->akunAmil?->nama_akun ?? 'Akun Amil') . ' • ' . strtoupper($tr->jenis_transaksi) . ' Rp ' . number_format((float) $tr->nominal, 0, ',', '.'),
                    'meta'         => $tr->tanggal ? $tr->tanggal->format('d/m/Y') : '-',
                    'url'          => route('bidang3.amil.index'),
                ];
            }

            // 2. Master Akun Amil
            $akuns = MasterAkunAmil::where('nama_akun', 'like', $like)
                ->orWhere('kode_akun', 'like', $like)
                ->orWhere('nomor_rekening', 'like', $like)
                ->limit(4)->get();

            foreach ($akuns as $ak) {
                $results[] = [
                    'bidang'       => '3',
                    'bidang_label' => 'Bidang 3: Keuangan & RKAT',
                    'kategori'     => 'Rekening / Akun Amil',
                    'icon'         => 'bi-credit-card-2-front-fill',
                    'title'        => $ak->nama_akun . ' (' . $ak->kode_akun . ')',
                    'subtitle'     => 'No. Rek: ' . ($ak->nomor_rekening ?: '-') . ' • Saldo Awal: Rp ' . number_format((float) $ak->saldo_awal, 0, ',', '.'),
                    'meta'         => 'Akun Amil',
                    'url'          => route('bidang3.amil.index'),
                ];
            }

            // 3. Laporan Keuangan Arsip & RKAT Target
            $laporans = LaporanKeuanganArsip::where('judul_laporan', 'like', $like)
                ->orWhere('catatan', 'like', $like)
                ->orWhere('periode_tahun', 'like', $like)
                ->limit(5)->get();

            foreach ($laporans as $lp) {
                $results[] = [
                    'bidang'       => '3',
                    'bidang_label' => 'Bidang 3: Keuangan & RKAT',
                    'kategori'     => 'Laporan Keuangan Resmi',
                    'icon'         => 'bi-file-earmark-spreadsheet-fill',
                    'title'        => $lp->judul_laporan,
                    'subtitle'     => 'Jenis: ' . strtoupper(str_replace('_', ' ', $lp->jenis_laporan)) . ($lp->catatan ? ' • ' . $lp->catatan : ''),
                    'meta'         => 'Tahun ' . $lp->periode_tahun,
                    'url'          => route('bidang3.laporan.index', ['tahun' => $lp->periode_tahun]),
                ];
            }

            $rkats = RkatTarget::where('tahun', 'like', $like)
                ->orWhere('keterangan', 'like', $like)
                ->limit(3)->get();

            foreach ($rkats as $rk) {
                $results[] = [
                    'bidang'       => '3',
                    'bidang_label' => 'Bidang 3: Keuangan & RKAT',
                    'kategori'     => 'Target RKAT',
                    'icon'         => 'bi-clipboard2-data-fill',
                    'title'        => 'Target RKAT Tahun ' . $rk->tahun,
                    'subtitle'     => $rk->keterangan ?: 'Rencana Kerja dan Anggaran Tahunan BAZNAS',
                    'meta'         => 'RKAT ' . $rk->tahun,
                    'url'          => route('bidang3.rkat.index', ['tahun' => $rk->tahun]),
                ];
            }
        }

        // =====================================================================
        // BIDANG 4: ADMINISTRASI & PERSURATAN
        // =====================================================================
        if (in_array('4', $activeBidangs, true)) {
            // 1. Surat Masuk
            $suratMasuks = ArsipSuratMasuk::where(function ($sub) use ($like) {
                $sub->where('nomor_surat', 'like', $like)
                    ->orWhere('pengirim', 'like', $like)
                    ->orWhere('perihal', 'like', $like)
                    ->orWhere('keterangan', 'like', $like);
            })->latest('tanggal_surat')->limit(6)->get();

            foreach ($suratMasuks as $sm) {
                $results[] = [
                    'bidang'       => '4',
                    'bidang_label' => 'Bidang 4: Administrasi',
                    'kategori'     => 'Arsip Surat Masuk',
                    'icon'         => 'bi-inbox-fill',
                    'title'        => $sm->perihal,
                    'subtitle'     => 'Pengirim: ' . $sm->pengirim . ' • No. Surat: ' . $sm->nomor_surat,
                    'meta'         => $sm->tanggal_surat ? $sm->tanggal_surat->format('d/m/Y') : '-',
                    'url'          => route('bidang4.surat-masuk.index', ['search' => $sm->nomor_surat]),
                ];
            }

            // 2. Surat Keluar
            $suratKeluars = ArsipSuratKeluar::where(function ($sub) use ($like) {
                $sub->where('nomor_surat', 'like', $like)
                    ->orWhere('tujuan', 'like', $like)
                    ->orWhere('perihal', 'like', $like)
                    ->orWhere('keterangan', 'like', $like);
            })->latest('tanggal_surat')->limit(6)->get();

            foreach ($suratKeluars as $sk) {
                $results[] = [
                    'bidang'       => '4',
                    'bidang_label' => 'Bidang 4: Administrasi',
                    'kategori'     => 'Arsip Surat Keluar',
                    'icon'         => 'bi-send-check-fill',
                    'title'        => $sk->perihal,
                    'subtitle'     => 'Tujuan: ' . $sk->tujuan . ' • No. Surat: ' . $sk->nomor_surat,
                    'meta'         => $sk->tanggal_surat ? $sk->tanggal_surat->format('d/m/Y') : '-',
                    'url'          => route('bidang4.surat-keluar.index', ['search' => $sk->nomor_surat]),
                ];
            }

            // 3. Disposisi
            $disposisis = ArsipDisposisi::where(function ($sub) use ($like) {
                $sub->where('nomor_surat_rujukan', 'like', $like)
                    ->orWhere('pemberi_disposisi', 'like', $like)
                    ->orWhere('tujuan_disposisi', 'like', $like)
                    ->orWhere('perihal', 'like', $like)
                    ->orWhere('catatan_instruksi', 'like', $like);
            })->latest('tanggal_disposisi')->limit(6)->get();

            foreach ($disposisis as $dp) {
                $results[] = [
                    'bidang'       => '4',
                    'bidang_label' => 'Bidang 4: Administrasi',
                    'kategori'     => 'Lembar Disposisi',
                    'icon'         => 'bi-journal-check',
                    'title'        => $dp->perihal ?: ('Disposisi kepada ' . $dp->tujuan_disposisi),
                    'subtitle'     => 'Dari: ' . $dp->pemberi_disposisi . ' → ' . $dp->tujuan_disposisi . ' • No: ' . ($dp->nomor_surat_rujukan ?: '-'),
                    'meta'         => $dp->tanggal_disposisi ? $dp->tanggal_disposisi->format('d/m/Y') : '-',
                    'url'          => route('bidang4.disposisi.index', ['search' => $dp->nomor_surat_rujukan ?: $dp->tujuan_disposisi]),
                ];
            }

            // 4. Dokumen SK & SOP
            $dokumens = ArsipDokumenAdministrasi::where(function ($sub) use ($like) {
                $sub->where('judul_dokumen', 'like', $like)
                    ->orWhere('nomor_dokumen', 'like', $like)
                    ->orWhere('deskripsi', 'like', $like);
            })->latest('tanggal_dokumen')->limit(6)->get();

            foreach ($dokumens as $dk) {
                $results[] = [
                    'bidang'       => '4',
                    'bidang_label' => 'Bidang 4: Administrasi',
                    'kategori'     => 'Dokumen SK & SOP',
                    'icon'         => 'bi-file-earmark-text-fill',
                    'title'        => $dk->judul_dokumen,
                    'subtitle'     => 'Kategori: ' . strtoupper($dk->kategori_dokumen) . ' • No: ' . ($dk->nomor_dokumen ?: '-'),
                    'meta'         => $dk->tanggal_dokumen ? $dk->tanggal_dokumen->format('d/m/Y') : ('Tahun ' . $dk->tahun),
                    'url'          => route('bidang4.dokumen.index', ['search' => $dk->judul_dokumen]),
                ];
            }
        }

        // =====================================================================
        // TABEL FLEKSIBEL (ArsipDataMaster & ArsipDataMasterBaris) SESUAI BIDANG
        // =====================================================================
        $matchingRows = ArsipDataMasterBaris::with('arsip')
            ->whereRaw('LOWER(CAST(data AS CHAR)) LIKE ?', ['%' . mb_strtolower($q) . '%'])
            ->limit(25)
            ->get();

        foreach ($matchingRows as $baris) {
            $tabel = $baris->arsip;
            if (!$tabel) {
                continue;
            }
            $bCode = ArsipDataMasterController::resolveBidangCode($tabel->scope, $tabel->bidang);
            if (!in_array($bCode, $activeBidangs, true)) {
                continue;
            }

            // Filter sub-role Bidang 2 jika pelaksana hanya mengurus salah satu modul
            if ($bCode === '2') {
                if ($roleName === 'pelaksana_pendistribusian' && $tabel->scope === 'pendayagunaan') {
                    continue;
                }
                if ($roleName === 'pelaksana_pendayagunaan' && $tabel->scope === 'pendistribusian') {
                    continue;
                }
            }

            $rowData = is_array($baris->data) ? $baris->data : [];
            $matchedPairs = [];
            $primaryTitle = '';

            foreach ($rowData as $colKey => $colVal) {
                if (str_starts_with((string) $colKey, '_') || is_array($colVal)) {
                    continue;
                }
                $valStr = trim((string) $colVal);
                if ($valStr === '' || $valStr === '-') {
                    continue;
                }
                if ($primaryTitle === '' && preg_match('/(nama|penerima|mustahik|muzaki|pegawai|judul|perihal|kegiatan|uraian)/i', (string) $colKey)) {
                    $primaryTitle = $valStr;
                }
                if (str_contains(mb_strtolower($valStr), mb_strtolower($q))) {
                    $matchedPairs[] = $colKey . ': ' . $valStr;
                } elseif (count($matchedPairs) < 3) {
                    $matchedPairs[] = $colKey . ': ' . $valStr;
                }
            }

            if ($primaryTitle === '') {
                foreach ($rowData as $colKey => $colVal) {
                    if (!str_starts_with((string) $colKey, '_') && !is_array($colVal) && trim((string) $colVal) !== '') {
                        $primaryTitle = trim((string) $colVal);
                        break;
                    }
                }
            }

            $bidangLabelMap = [
                '1' => 'Bidang 1: Pengumpulan',
                '2' => 'Bidang 2: Distribusi & Dayaguna',
                '3' => 'Bidang 3: Keuangan & RKAT',
                '4' => 'Bidang 4: Administrasi',
            ];

            $scopeStr = (string) $tabel->scope;
            if (str_starts_with($scopeStr, 'berkas_program_')) {
                $progKey = str_replace('berkas_program_', '', $scopeStr);
                $targetUrl = route('bidang2.berkas-program.index', [
                    'program'  => $progKey,
                    'table_id' => $tabel->id,
                    'search'   => $q,
                ]);
            } else {
                $targetUrl = route('bidang2.data-master.index', [
                    'modul'    => $tabel->scope ?: 'pendistribusian',
                    'table_id' => $tabel->id,
                    'search'   => $q,
                ]);
            }

            $results[] = [
                'bidang'       => $bCode,
                'bidang_label' => $bidangLabelMap[$bCode] ?? ('Bidang ' . $bCode),
                'kategori'     => 'Tabel Arsip: ' . $tabel->nama_tabel,
                'icon'         => 'bi-table',
                'title'        => $primaryTitle ?: ('Baris #' . $baris->urutan),
                'subtitle'     => implode(' • ', array_slice($matchedPairs, 0, 3)),
                'meta'         => 'Baris #' . $baris->urutan,
                'url'          => $targetUrl,
            ];
        }

        // Hitung jumlah per bidang dari seluruh hasil yang diizinkan
        $counts = ['all' => count($results), '1' => 0, '2' => 0, '3' => 0, '4' => 0];
        foreach ($results as $item) {
            $b = $item['bidang'];
            if (isset($counts[$b])) {
                $counts[$b]++;
            }
        }

        // Saring hasil jika pengguna memilih filter bidang spesifik
        if ($filterBidang !== 'all' && in_array($filterBidang, $allowedBidangs, true)) {
            $filteredResults = array_values(array_filter($results, fn ($r) => $r['bidang'] === $filterBidang));
        } else {
            $filteredResults = $results;
        }

        return response()->json([
            'query'           => $q,
            'allowed_bidangs' => $allowedBidangs,
            'active_filter'   => ($filterBidang !== 'all' && in_array($filterBidang, $allowedBidangs, true)) ? $filterBidang : (count($allowedBidangs) > 1 ? 'all' : $allowedBidangs[0]),
            'results'         => array_slice($filteredResults, 0, 50),
            'counts'          => $counts,
        ]);
    }
}
