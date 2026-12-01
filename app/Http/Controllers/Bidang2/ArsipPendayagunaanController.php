<?php

namespace App\Http\Controllers\Bidang2;

use App\Http\Controllers\ArsipFileController;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\ArsipPendayagunaan;
use App\Models\MasterCategory;
use App\Models\ActivityLog;
use App\Models\ArsipLampiranFile;
use Illuminate\Support\Facades\DB;

class ArsipPendayagunaanController extends Controller
{
    public function index(Request $request)
    {
        $params = array_merge(['modul' => 'pendayagunaan'], $request->all());
        if ($request->filled('status_proposal') && !$request->filled('table_id')) {
            $params['table_id'] = 'form_input';
        }

        return redirect()->route('bidang2.data-master.index', $params);
    }

    public function create(Request $request)
    {
        $defaultSub = $request->get('sub_kategori', 'ekonomi');
        $programList = MasterCategory::whereIn('group', ['program_ekonomi', 'program_kesehatan', 'program_pendidikan'])->where('is_active', true)->get();
        $bantuanEkonomiList = MasterCategory::where('group', 'jenis_bantuan_ekonomi')->where('is_active', true)->get();

        return view('bidang2.pendayagunaan.create', compact('defaultSub', 'programList', 'bantuanEkonomiList'));
    }

    private function findDuplicateNikRecords(string $nik, int $tahun, ?int $excludeId = null)
    {
        $query = ArsipPendayagunaan::where('nik', $nik)
            ->where(function ($q) use ($tahun) {
                $q->whereYear('tanggal_penyerahan', $tahun)
                  ->orWhere(function ($sq) use ($tahun) {
                      $sq->whereNull('tanggal_penyerahan')->whereYear('tanggal_kegiatan', $tahun);
                  })
                  ->orWhereYear('tanggal_kegiatan', $tahun);
            });

        if ($excludeId) {
            $query->where('id', '!=', $excludeId);
        }

        return $query->orderByDesc('tanggal_kegiatan')->get();
    }

    public function checkNik(Request $request)
    {
        $nik = trim((string) $request->query('nik', ''));
        if ($nik === '') {
            return response()->json(['exists' => false, 'records' => []]);
        }

        $tahun = (int) ($request->query('tahun') ?: date('Y'));
        $excludeId = $request->filled('exclude_id') ? (int) $request->query('exclude_id') : null;

        $records = $this->findDuplicateNikRecords($nik, $tahun, $excludeId)->map(function (ArsipPendayagunaan $r) {
            $tgl = $r->tanggal_penyerahan ?: $r->tanggal_kegiatan ?: $r->created_at;
            return [
                'id'                    => $r->id,
                'nomor_arsip'           => $r->nomor_arsip,
                'nama_mustahik_lembaga' => $r->nama_mustahik_lembaga,
                'nama_program'          => $r->nama_program,
                'jenis_bantuan'         => $r->jenis_bantuan,
                'nominal_bantuan'       => number_format((float) $r->nominal_bantuan, 0, ',', '.'),
                'tanggal_formatted'     => $tgl ? $tgl->format('d/m/Y') : '-',
                'tanggal_indo'          => $tgl ? $tgl->isoFormat('D MMMM Y') : '-',
                'tahun'                 => $tgl ? $tgl->format('Y') : (string) date('Y'),
            ];
        })->values();

        return response()->json([
            'exists'  => $records->isNotEmpty(),
            'tahun'   => $tahun,
            'records' => $records,
        ]);
    }

    public function store(Request $request)
    {
        $request->merge([
            'nominal_bantuan' => ArsipPendistribusianController::parseCurrencyInput($request->input('nominal_bantuan')),
        ]);
        $data = $request->validate([
            'sub_kategori' => 'required|in:ekonomi,kesehatan_preventif,pendidikan',
            'program_rkat' => 'required|in:kemanusiaan,pendidikan,kesehatan,ekonomi,dakwah_advokasi',
            'jenis_program_id' => 'required|exists:master_categories,id',
            'nomor_arsip' => 'required|string|max:100|unique:arsip_pendayagunaan,nomor_arsip',
            'status_proposal' => 'required|in:masuk,disetujui,proses,selesai',
            'nama_program' => 'required|string|max:255',
            'nama_mustahik_lembaga' => 'required|string|max:255',
            'nik' => 'nullable|string|max:30',
            'telepon' => 'nullable|string|max:30',
            'alamat' => 'nullable|string',
            'lokasi' => 'nullable|string|max:255',
            'jenis_bantuan' => 'required|string|max:255',
            'tanggal_kegiatan' => 'required|date',
            'tanggal_laporan_masuk' => 'nullable|date',
            'tanggal_penyerahan' => 'required_if:status_proposal,selesai|nullable|date',
            'asnaf' => 'required|in:fakir,miskin,muallaf,riqab,gharimin,fisabilillah,ibnu_sabil,amil',
            'nominal_bantuan' => 'required|numeric|min:0',
            'jumlah_penerima' => 'required|integer|min:1',
            'catatan' => 'nullable|string',
            'file_dokumen' => 'nullable|file|mimes:pdf,doc,docx,xls,xlsx,jpg,jpeg,png|max:15360',
            'file_foto_usaha' => 'nullable|image|mimes:jpg,jpeg,png|max:10240',
            'lampiran_tambahan' => 'nullable|array|max:20',
            'lampiran_tambahan.*' => 'file|mimes:pdf,doc,docx,xls,xlsx,jpg,jpeg,png|max:15360',
        ]);

        $nikClean = trim((string) ($data['nik'] ?? ''));
        if ($nikClean !== '') {
            $refDate = !empty($data['tanggal_penyerahan']) ? $data['tanggal_penyerahan'] : $data['tanggal_kegiatan'];
            $tahun = (int) date('Y', strtotime($refDate));
            $duplicates = $this->findDuplicateNikRecords($nikClean, $tahun);
            if ($duplicates->isNotEmpty()) {
                $first = $duplicates->first();
                $tgl = $first->tanggal_penyerahan ?: $first->tanggal_kegiatan ?: $first->created_at;
                $tglStr = $tgl ? $tgl->format('d/m/Y') : '-';
                return back()
                    ->withInput()
                    ->withErrors([
                        'nik' => "Tidak dapat menyimpan data. NIK {$nikClean} sudah pernah mendapatkan bantuan di tahun {$tahun} pada tanggal {$tglStr} ({$first->nama_program}).",
                    ]);
            }
        }

        $data['created_by'] = auth()->id();

        if ($request->hasFile('file_dokumen')) {
            $file = $request->file('file_dokumen');
            $filename = 'DOC_PDY_' . time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '', $file->getClientOriginalName());
            $data['file_dokumen'] = $file->storeAs('arsip/bidang2/pendayagunaan', $filename, ArsipFileController::DISK);
        }

        if ($request->hasFile('file_foto_usaha')) {
            $file = $request->file('file_foto_usaha');
            $filename = 'FOTO_USAHA_' . time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '', $file->getClientOriginalName());
            $data['file_foto_usaha'] = $file->storeAs('arsip/bidang2/foto', $filename, ArsipFileController::DISK);
        }

        $arsip = ArsipPendayagunaan::create($data);

        ArsipLampiranFile::storeUploads($request, $arsip, 'pendayagunaan');

        ActivityLog::record(
            'create',
            'bidang_2',
            (string) $arsip->id,
            "Mengarsipkan program pendayagunaan No. {$arsip->nomor_arsip} ({$arsip->nama_program}) kepada {$arsip->nama_mustahik_lembaga} senilai Rp " . number_format($arsip->nominal_bantuan, 0, ',', '.')
        );

        return redirect()->route('bidang2.data-master.index', ['modul' => 'pendayagunaan'])->with('success', 'Arsip program pendayagunaan berhasil disimpan.');
    }

    public function show(ArsipPendayagunaan $pendayagunaan)
    {
        $arsip = $pendayagunaan->load('jenisProgram', 'creator', 'lampiranFiles');
        return view('bidang2.pendayagunaan.show', compact('arsip'));
    }

    public function edit(ArsipPendayagunaan $pendayagunaan)
    {
        $arsip = $pendayagunaan;
        $programList = MasterCategory::whereIn('group', ['program_ekonomi', 'program_kesehatan', 'program_pendidikan'])->where('is_active', true)->get();
        $bantuanEkonomiList = MasterCategory::where('group', 'jenis_bantuan_ekonomi')->where('is_active', true)->get();

        return view('bidang2.pendayagunaan.edit', compact('arsip', 'programList', 'bantuanEkonomiList'));
    }

    public function update(Request $request, ArsipPendayagunaan $pendayagunaan)
    {
        $arsip = $pendistribusian = $pendayagunaan;

        $request->merge([
            'nominal_bantuan' => ArsipPendistribusianController::parseCurrencyInput($request->input('nominal_bantuan')),
        ]);

        $data = $request->validate([
            'sub_kategori' => 'required|in:ekonomi,kesehatan_preventif,pendidikan',
            'program_rkat' => 'required|in:kemanusiaan,pendidikan,kesehatan,ekonomi,dakwah_advokasi',
            'jenis_program_id' => 'required|exists:master_categories,id',
            'nomor_arsip' => 'required|string|max:100|unique:arsip_pendayagunaan,nomor_arsip,' . $arsip->id,
            'status_proposal' => 'required|in:masuk,disetujui,proses,selesai',
            'nama_program' => 'required|string|max:255',
            'nama_mustahik_lembaga' => 'required|string|max:255',
            'nik' => 'nullable|string|max:30',
            'telepon' => 'nullable|string|max:30',
            'alamat' => 'nullable|string',
            'lokasi' => 'nullable|string|max:255',
            'jenis_bantuan' => 'required|string|max:255',
            'tanggal_kegiatan' => 'required|date',
            'tanggal_laporan_masuk' => 'nullable|date',
            'tanggal_penyerahan' => 'required_if:status_proposal,selesai|nullable|date',
            'asnaf' => 'required|in:fakir,miskin,muallaf,riqab,gharimin,fisabilillah,ibnu_sabil,amil',
            'nominal_bantuan' => 'required|numeric|min:0',
            'jumlah_penerima' => 'required|integer|min:1',
            'catatan' => 'nullable|string',
            'file_dokumen' => 'nullable|file|mimes:pdf,doc,docx,xls,xlsx,jpg,jpeg,png|max:15360',
            'file_foto_usaha' => 'nullable|image|mimes:jpg,jpeg,png|max:10240',
            'lampiran_tambahan' => 'nullable|array|max:20',
            'lampiran_tambahan.*' => 'file|mimes:pdf,doc,docx,xls,xlsx,jpg,jpeg,png|max:15360',
        ]);

        if ($request->hasFile('file_dokumen')) {
            ArsipFileController::delete($arsip->file_dokumen);
            $file = $request->file('file_dokumen');
            $filename = 'DOC_PDY_' . time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '', $file->getClientOriginalName());
            $data['file_dokumen'] = $file->storeAs('arsip/bidang2/pendayagunaan', $filename, ArsipFileController::DISK);
        }

        if ($request->hasFile('file_foto_usaha')) {
            ArsipFileController::delete($arsip->file_foto_usaha);
            $file = $request->file('file_foto_usaha');
            $filename = 'FOTO_USAHA_' . time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '', $file->getClientOriginalName());
            $data['file_foto_usaha'] = $file->storeAs('arsip/bidang2/foto', $filename, ArsipFileController::DISK);
        }

        $arsip->update($data);
        ArsipLampiranFile::storeUploads($request, $arsip, 'pendayagunaan');

        ActivityLog::record(
            'update',
            'bidang_2',
            (string) $arsip->id,
            "Memperbarui arsip pendayagunaan No. {$arsip->nomor_arsip}"
        );

        return redirect()->route('bidang2.data-master.index', ['modul' => 'pendayagunaan'])->with('success', 'Arsip pendayagunaan berhasil diperbarui.');
    }

    public function destroy(ArsipPendayagunaan $pendayagunaan)
    {
        $arsip = $pendayagunaan;
        $no = $arsip->nomor_arsip;
        $arsipId = (string) $arsip->id;

        DB::transaction(function () use ($arsip) {
            $filesToDelete = array_filter([$arsip->file_dokumen, $arsip->file_foto_usaha]);
            $lampiran = ArsipLampiranFile::whereIn('parent_type', ['pendayagunaan', 'spj_word_dayaguna', 'word_pendayagunaan'])
                ->where('parent_id', $arsip->id);
            foreach ((clone $lampiran)->pluck('file_path')->filter() as $p) {
                $filesToDelete[] = $p;
            }
            $lampiran->delete();
            $arsip->delete();

            DB::afterCommit(static function () use ($filesToDelete): void {
                foreach ($filesToDelete as $filePath) {
                    ArsipFileController::delete($filePath);
                }
            });
        });

        ActivityLog::record('delete', 'bidang_2', $arsipId, "Menghapus arsip pendayagunaan No. {$no}");

        return redirect()->route('bidang2.data-master.index', ['modul' => 'pendayagunaan'])->with('success', 'Arsip pendayagunaan berhasil dihapus.');
    }
}
