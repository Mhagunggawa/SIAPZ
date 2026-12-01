<?php

namespace App\Http\Controllers\Bidang1;

use App\Http\Controllers\ArsipFileController;
use App\Http\Controllers\Bidang2\ArsipDataMasterController;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\KonfirmasiMuzaki;
use App\Models\Muzaki;
use App\Models\PenerimaanPengumpulan;
use App\Models\ActivityLog;
use Illuminate\Support\Facades\Storage;

class KonfirmasiMuzakiController extends Controller
{
    public function index(Request $request)
    {
        return redirect()->route('bidang1.penerimaan.index');
    }

    public function create(Request $request)
    {
        $muzakis = Muzaki::orderBy('name')->get();
        $penerimaans = PenerimaanPengumpulan::latest('tanggal_penerimaan')->take(100)->get();
        $selectedMuzakiId = $request->get('muzaki_id');
        $selectedPenerimaanId = $request->get('penerimaan_id');

        $redirectTo = $selectedMuzakiId
            ? route('bidang1.muzaki.show', $selectedMuzakiId)
            : (ArsipDataMasterController::safeRedirect(url()->previous()) ?: '');
        if ($redirectTo === url()->current()) {
            $redirectTo = '';
        }

        return view('bidang1.konfirmasi.create', compact('muzakis', 'penerimaans', 'selectedMuzakiId', 'selectedPenerimaanId', 'redirectTo'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'muzaki_id' => 'required|exists:muzaki,id',
            'penerimaan_id' => 'nullable|exists:penerimaan_pengumpulan,id',
            'tanggal_konfirmasi' => 'required|date',
            'nomor_bukti' => 'required|string|max:100',
            'media_konfirmasi' => 'required|in:whatsapp,email,cetak_langsung,surat',
            'status' => 'required|in:terkirim,tertunda,gagal',
            'catatan' => 'nullable|string',
            'file_kuitansi' => 'nullable|file|mimes:pdf,doc,docx,xls,xlsx,jpg,jpeg,png|max:10240',
        ]);

        $data['created_by'] = auth()->id();

        if ($request->hasFile('file_kuitansi')) {
            $file = $request->file('file_kuitansi');
            $filename = 'KUITANSI_' . time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '', $file->getClientOriginalName());
            $data['file_kuitansi'] = $file->storeAs('arsip/bidang1/kuitansi', $filename, ArsipFileController::DISK);
        }

        $konfirmasi = KonfirmasiMuzaki::create($data);
        $muzakiName = Muzaki::find($data['muzaki_id'])?->name ?? 'Muzaki';

        ActivityLog::record(
            'create',
            'bidang_1',
            (string) $konfirmasi->id,
            "Mencatat konfirmasi kuitansi No. {$konfirmasi->nomor_bukti} kepada {$muzakiName} (Status: {$konfirmasi->status})"
        );

        $safeRedirect = ArsipDataMasterController::safeRedirect($request->input('redirect_to'));
        $targetUrl = $safeRedirect ?: route('bidang1.muzaki.show', $konfirmasi->muzaki_id);

        return redirect($targetUrl)->with('success', 'Catatan konfirmasi kuitansi muzaki berhasil disimpan.');
    }

    public function edit(KonfirmasiMuzaki $konfirmasi)
    {
        $muzakis = Muzaki::orderBy('name')->get();
        $penerimaans = PenerimaanPengumpulan::latest('tanggal_penerimaan')->take(50)->get();
        $redirectTo = ArsipDataMasterController::safeRedirect(url()->previous())
            ?: route('bidang1.muzaki.show', $konfirmasi->muzaki_id);
        if ($redirectTo === url()->current()) {
            $redirectTo = route('bidang1.muzaki.show', $konfirmasi->muzaki_id);
        }

        return view('bidang1.konfirmasi.edit', compact('konfirmasi', 'muzakis', 'penerimaans', 'redirectTo'));
    }

    public function update(Request $request, KonfirmasiMuzaki $konfirmasi)
    {
        $data = $request->validate([
            'muzaki_id' => 'required|exists:muzaki,id',
            'penerimaan_id' => 'nullable|exists:penerimaan_pengumpulan,id',
            'tanggal_konfirmasi' => 'required|date',
            'nomor_bukti' => 'required|string|max:100',
            'media_konfirmasi' => 'required|in:whatsapp,email,cetak_langsung,surat',
            'status' => 'required|in:terkirim,tertunda,gagal',
            'catatan' => 'nullable|string',
            'file_kuitansi' => 'nullable|file|mimes:pdf,doc,docx,xls,xlsx,jpg,jpeg,png|max:10240',
        ]);

        if ($request->hasFile('file_kuitansi')) {
            ArsipFileController::delete($konfirmasi->file_kuitansi);
            $file = $request->file('file_kuitansi');
            $filename = 'KUITANSI_' . time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '', $file->getClientOriginalName());
            $data['file_kuitansi'] = $file->storeAs('arsip/bidang1/kuitansi', $filename, ArsipFileController::DISK);
        }

        $konfirmasi->update($data);

        ActivityLog::record(
            'update',
            'bidang_1',
            (string) $konfirmasi->id,
            "Memperbarui konfirmasi kuitansi No. {$konfirmasi->nomor_bukti}"
        );

        $safeRedirect = ArsipDataMasterController::safeRedirect($request->input('redirect_to'));
        $targetUrl = $safeRedirect ?: route('bidang1.muzaki.show', $konfirmasi->muzaki_id);

        return redirect($targetUrl)->with('success', 'Catatan konfirmasi kuitansi berhasil diperbarui.');
    }

    public function destroy(KonfirmasiMuzaki $konfirmasi)
    {
        $no = $konfirmasi->nomor_bukti;

        ArsipFileController::delete($konfirmasi->file_kuitansi);

        $konfirmasi->delete();

        ActivityLog::record('delete', 'bidang_1', (string) $konfirmasi->id, "Menghapus catatan konfirmasi kuitansi No. {$no}");

        return back()->with('success', 'Catatan konfirmasi kuitansi berhasil dihapus.');
    }
}
