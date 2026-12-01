<?php

namespace Tests\Feature;

use App\Models\ArsipPendayagunaan;
use App\Models\ArsipPendistribusian;
use App\Models\MasterAkunAmil;
use App\Models\Opd;
use App\Models\PenerimaanOpd;
use App\Models\PenerimaanPengumpulan;
use App\Models\PenerimaanZakatFitrah;
use App\Models\Role;
use App\Models\TransaksiAmil;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TableSummaryTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): User
    {
        $role = Role::create(['name' => 'admin', 'display_name' => 'Admin Sistem']);

        return User::factory()->create(['role_id' => $role->id, 'is_active' => true]);
    }

    public function test_delapan_skenario_ringkasan_bidang_1_penerimaan_dan_infak(): void
    {
        $admin = $this->createAdmin();
        $year = (int) date('Y');

        // Buat 18 transaksi di Bidang 1 agar pagination aktif (15 per halaman -> halaman 2 berisi 3 baris)
        for ($i = 1; $i <= 18; $i++) {
            $day = str_pad((string) $i, 2, '0', STR_PAD_LEFT);
            $isTerikat = $i <= 5;
            PenerimaanPengumpulan::create([
                'tanggal_penerimaan' => "{$year}-05-{$day}",
                'nomor_bukti' => "ZIS-{$i}",
                'keterangan' => $isTerikat ? "Donasi Bencana {$i}" : "Zakat Rutin {$i}",
                'jumlah_zakat' => $isTerikat ? 0 : 100000,
                'jumlah_infak' => $isTerikat ? 0 : 50000,
                'jumlah_infak_terikat' => $isTerikat ? 200000 : 0,
                'total_penerimaan' => $isTerikat ? 200000 : 150000,
                'jumlah_muzaki' => 1,
                'created_by' => $admin->id,
            ]);
        }

        // Data Bidang 2 & 3 tidak boleh tercampur ke total Bidang 1
        ArsipPendistribusian::create([
            'sub_kategori' => 'paket_logistik',
            'program_rkat' => 'kemanusiaan',
            'nomor_arsip' => 'DIST-ISOLASI-01',
            'nama_kegiatan' => 'Distribusi Uji',
            'tanggal_kegiatan' => "{$year}-05-10",
            'status_proposal' => 'selesai',
            'asnaf' => 'fakir',
            'nama_penerima_kelompok' => 'Kelompok Uji',
            'jumlah_kk_jiwa' => 5,
            'total_anggaran' => 9999999,
            'sumber_dana' => 'baznas',
        ]);

        $akun = MasterAkunAmil::create([
            'kode_akun' => '1101-KAS',
            'nama_akun' => 'Kas Amil',
            'saldo_awal' => 0,
            'is_active' => true,
        ]);
        TransaksiAmil::create([
            'master_akun_amil_id' => $akun->id,
            'tanggal' => "{$year}-05-10",
            'jenis_transaksi' => 'debit',
            'nominal' => 8888888,
            'deskripsi' => 'Kas Amil Uji',
            'created_by' => $admin->id,
        ]);

        // Total Bidang 1 Penerimaan: (5 * 200.000) + (13 * 150.000) = 1.000.000 + 1.950.000 = 2.950.000 (18 penerimaan)
        $this->actingAs($admin);

        // Skenario 1: Halaman dibuka tanpa filter tambahan
        $this->get(route('bidang1.penerimaan.index', ['tahun' => $year]))
            ->assertOk()
            ->assertSee('Rp2.950.000')
            ->assertSee('18 Penerimaan');

        // Skenario 7: Berpindah halaman pagination (halaman 2) tetap menampilkan total seluruh 18 hasil
        $this->get(route('bidang1.penerimaan.index', ['tahun' => $year, 'page' => 2]))
            ->assertOk()
            ->assertSee('Rp2.950.000')
            ->assertSee('18 Penerimaan');

        // Skenario 2: Pencarian kata kunci ("Donasi Bencana" -> 5 * 200.000 = Rp1.000.000, 5 Penerimaan)
        $this->get(route('bidang1.penerimaan.index', ['tahun' => $year, 'search' => 'Donasi Bencana']))
            ->assertOk()
            ->assertSee('Rp1.000.000')
            ->assertSee('5 Penerimaan');

        // Skenario 3: Filter rentang tanggal (05-04 s/d 05-07 -> item 4,5 = 2*200rb + item 6,7 = 2*150rb = Rp700.000, 4 Penerimaan)
        $this->get(route('bidang1.penerimaan.index', [
            'tahun' => $year,
            'tanggal_mulai' => "{$year}-05-04",
            'tanggal_selesai' => "{$year}-05-07",
        ]))
            ->assertOk()
            ->assertSee('Rp700.000')
            ->assertSee('4 Penerimaan');

        // Skenario 4: Filter kategori di Infak (jenis = terikat -> 5 * 200.000 = Rp1.000.000, 5 Penerimaan)
        $this->get(route('bidang1.infak.index', ['tahun' => $year, 'jenis' => 'terikat']))
            ->assertOk()
            ->assertSee('Rp1.000.000')
            ->assertSee('5 Penerimaan');

        // Skenario 5: Kombinasi filter (search = 'Zakat Rutin' + rentang 05-10 s/d 05-12 -> item 10,11,12 = 3 * 150.000 = Rp450.000, 3 Penerimaan)
        $this->get(route('bidang1.penerimaan.index', [
            'tahun' => $year,
            'search' => 'Zakat Rutin',
            'tanggal_mulai' => "{$year}-05-10",
            'tanggal_selesai' => "{$year}-05-12",
        ]))
            ->assertOk()
            ->assertSee('Rp450.000')
            ->assertSee('3 Penerimaan');

        // Skenario 6: Filter dihapus / reset -> kembali ke total default Rp2.950.000 & 18 Penerimaan
        $this->get(route('bidang1.penerimaan.index', ['tahun' => $year]))
            ->assertOk()
            ->assertSee('Rp2.950.000')
            ->assertSee('18 Penerimaan');

        // Skenario 8: Tidak ada data transaksi -> Rp0 dan 0 Penerimaan
        $this->get(route('bidang1.penerimaan.index', ['tahun' => $year - 4]))
            ->assertOk()
            ->assertSee('Rp0')
            ->assertSee('0 Penerimaan');
    }

    public function test_ringkasan_bidang_1_opd_fitrah_dan_pelaporan(): void
    {
        $admin = $this->createAdmin();
        $year = (int) date('Y');

        $opd = Opd::create(['name' => 'Dinas Sosial', 'code' => 'DINSOS']);
        PenerimaanOpd::create([
            'opd_id' => $opd->id,
            'tanggal_setor' => "{$year}-04-05",
            'bulan' => 4,
            'tahun' => $year,
            'nama_pegawai' => 'ASN Satu',
            'penghasilan_kotor' => 5000000,
            'potongan_zakat' => 125000,
            'potongan_infak' => 25000,
            'total_potongan' => 150000,
        ]);
        PenerimaanOpd::create([
            'opd_id' => $opd->id,
            'tanggal_setor' => "{$year}-04-20",
            'bulan' => 4,
            'tahun' => $year,
            'nama_pegawai' => 'ASN Dua',
            'penghasilan_kotor' => 4000000,
            'potongan_zakat' => 100000,
            'potongan_infak' => 0,
            'total_potongan' => 100000,
        ]);

        PenerimaanZakatFitrah::create([
            'tanggal' => "{$year}-04-10",
            'tahun_masehi' => $year,
            'nama_upz_muzaki' => 'UPZ Masjid Agung',
            'jenis_sumber' => 'kelurahan',
            'jumlah_jiwa' => 10,
            'bentuk_zakat' => 'uang',
            'nominal_uang' => 450000,
            'jumlah_beras_kg' => 0,
        ]);

        $this->actingAs($admin);

        $this->get(route('bidang1.opd.index', ['tahun' => $year]))
            ->assertOk()
            ->assertSee('Rp250.000')
            ->assertSee('2 Penerimaan');

        $this->get(route('bidang1.opd.index', [
            'tahun' => $year,
            'tanggal_mulai' => "{$year}-04-15",
            'tanggal_selesai' => "{$year}-04-30",
        ]))
            ->assertOk()
            ->assertSee('Rp100.000')
            ->assertSee('1 Penerimaan');

        $this->get(route('bidang1.fitrah.index', ['tahun' => $year]))
            ->assertOk()
            ->assertSee('Rp450.000')
            ->assertSee('1 Penerimaan');

        $this->get(route('bidang1.pelaporan-pengumpulan.index', ['tahun' => $year]))
            ->assertOk()
            ->assertSee('Rp700.000')
            ->assertSee('3 Penerimaan');
    }

    public function test_ringkasan_bidang_2_distribusi_dayaguna_dan_mustahik(): void
    {
        $admin = $this->createAdmin();
        $year = (int) date('Y');

        for ($i = 1; $i <= 17; $i++) {
            $day = str_pad((string) $i, 2, '0', STR_PAD_LEFT);
            ArsipPendistribusian::create([
                'sub_kategori' => $i <= 5 ? 'rlhb' : 'paket_logistik',
                'program_rkat' => 'kemanusiaan',
                'nomor_arsip' => "DIST-{$i}",
                'nama_kegiatan' => $i <= 5 ? "Bedah Rumah {$i}" : "Logistik {$i}",
                'tanggal_kegiatan' => "{$year}-06-{$day}",
                'status_proposal' => $i <= 10 ? 'selesai' : 'masuk',
                'asnaf' => 'fakir',
                'nama_penerima_kelompok' => "Penerima {$i}",
                'jumlah_kk_jiwa' => 1,
                'total_anggaran' => $i <= 5 ? 1000000 : 200000,
                'sumber_dana' => 'baznas',
            ]);
        }

        ArsipPendayagunaan::create([
            'sub_kategori' => 'ekonomi',
            'program_rkat' => 'ekonomi',
            'nomor_arsip' => 'DAYA-1',
            'status_proposal' => 'selesai',
            'nama_program' => 'Z-Mart UMKM',
            'nama_mustahik_lembaga' => 'Usaha Berkah',
            'jenis_bantuan' => 'Modal Usaha',
            'tanggal_kegiatan' => "{$year}-06-12",
            'tanggal_penyerahan' => "{$year}-06-12",
            'asnaf' => 'miskin',
            'nominal_bantuan' => 3500000,
            'jumlah_penerima' => 1,
        ]);

        // Data Bidang 1 tidak boleh tercampur ke Bidang 2
        PenerimaanPengumpulan::create([
            'tanggal_penerimaan' => "{$year}-06-10",
            'nomor_bukti' => 'B1-ISOLASI',
            'keterangan' => 'Penerimaan B1',
            'jumlah_zakat' => 5000000,
            'jumlah_infak' => 0,
            'jumlah_infak_terikat' => 0,
            'total_penerimaan' => 5000000,
            'jumlah_muzaki' => 1,
        ]);

        // Total Distribusi = (5 * 1.000.000) + (12 * 200.000) = 5.000.000 + 2.400.000 = 7.400.000 (17 Penerimaan)
        $this->actingAs($admin);

        // Halaman 1 & Halaman 2 Distribusi (Bidang 2)
        $this->get(route('bidang2.data-master.index', ['modul' => 'pendistribusian', 'table_id' => 'form_input']))
            ->assertOk()
            ->assertSee('Rp7.400.000')
            ->assertSee('17 Penerimaan');

        $this->get(route('bidang2.data-master.index', ['modul' => 'pendistribusian', 'table_id' => 'form_input', 'page' => 2]))
            ->assertOk()
            ->assertSee('Rp7.400.000')
            ->assertSee('17 Penerimaan');

        // Filter kategori + rentang tanggal di Distribusi (rlhb + 06-01..06-03 -> 3 * 1.000.000 = Rp3.000.000, 3 Penerimaan)
        $this->get(route('bidang2.data-master.index', [
            'modul' => 'pendistribusian',
            'table_id' => 'form_input',
            'sub_kategori' => 'rlhb',
            'tanggal_mulai' => "{$year}-06-01",
            'tanggal_selesai' => "{$year}-06-03",
        ]))
            ->assertOk()
            ->assertSee('Rp3.000.000')
            ->assertSee('3 Penerimaan');

        // Halaman Dayaguna
        $this->get(route('bidang2.data-master.index', ['modul' => 'pendayagunaan', 'table_id' => 'form_input']))
            ->assertOk()
            ->assertSee('Rp3.500.000')
            ->assertSee('1 Penerimaan');

        // Halaman Data Master Mustahik (gabungan 17 Distribusi + 1 Dayaguna = Rp10.900.000, 18 Penerimaan)
        $this->get(route('bidang2.mustahik.index'))
            ->assertOk()
            ->assertSee('Rp10.900.000')
            ->assertSee('18 Penerimaan');
    }

    public function test_ringkasan_bidang_3_amil_memisahkan_penerimaan_dan_pengeluaran(): void
    {
        $admin = $this->createAdmin();
        $year = (int) date('Y');

        $akun = MasterAkunAmil::create([
            'kode_akun' => '1101-BSI',
            'nama_akun' => 'BSI Operasional Amil',
            'saldo_awal' => 0,
            'is_active' => true,
        ]);

        // Buat 12 transaksi Debit (Penerimaan) @ Rp100.000 = Rp1.200.000
        // dan 6 transaksi Kredit (Pengeluaran) @ Rp50.000 = Rp300.000
        // Total keseluruhan = 18 transaksi (pagination 15/hal), Total Nominal = Rp1.500.000, Jumlah Penerimaan = 12 Penerimaan
        for ($i = 1; $i <= 18; $i++) {
            $day = str_pad((string) $i, 2, '0', STR_PAD_LEFT);
            $isDebit = $i <= 12;
            TransaksiAmil::create([
                'master_akun_amil_id' => $akun->id,
                'tanggal' => "{$year}-07-{$day}",
                'jenis_transaksi' => $isDebit ? 'debit' : 'kredit',
                'nominal' => $isDebit ? 100000 : 50000,
                'deskripsi' => $isDebit ? "Hak Amil {$i}" : "Operasional ATK {$i}",
                'kode_rkat' => $isDebit ? 'RKAT-IN' : 'RKAT-OUT',
                'created_by' => $admin->id,
            ]);
        }

        $this->actingAs($admin);

        // Tanpa filter & halaman 2 pagination: tetap Rp1.500.000 dan 12 Penerimaan
        $this->get(route('bidang3.amil.index', ['tahun' => $year]))
            ->assertOk()
            ->assertSee('Rp1.500.000')
            ->assertSee('12 Penerimaan');

        $this->get(route('bidang3.amil.index', ['tahun' => $year, 'page' => 2]))
            ->assertOk()
            ->assertSee('Rp1.500.000')
            ->assertSee('12 Penerimaan');

        // Filter jenis_transaksi = 'kredit' -> Total Nominal Rp300.000, Jumlah Penerimaan = 0 Penerimaan!
        $this->get(route('bidang3.amil.index', ['tahun' => $year, 'jenis_transaksi' => 'kredit']))
            ->assertOk()
            ->assertSee('Rp300.000')
            ->assertSee('0 Penerimaan');

        // Filter rentang tanggal 07-11..07-14 (item 11,12 debit = 200rb; item 13,14 kredit = 100rb -> Total Rp300.000, 2 Penerimaan)
        $this->get(route('bidang3.amil.index', [
            'tahun' => $year,
            'tanggal_mulai' => "{$year}-07-11",
            'tanggal_selesai' => "{$year}-07-14",
        ]))
            ->assertOk()
            ->assertSee('Rp300.000')
            ->assertSee('2 Penerimaan');

        // Pencarian tidak cocok -> Rp0 dan 0 Penerimaan
        $this->get(route('bidang3.amil.index', ['tahun' => $year, 'search' => 'TIDAK_ADA_DATA']))
            ->assertOk()
            ->assertSee('Rp0')
            ->assertSee('0 Penerimaan');
    }

    public function test_ringkasan_bidang_3_infak_terikat_masuk_dan_keluar(): void
    {
        $admin = $this->createAdmin();
        $year = (int) date('Y');

        PenerimaanPengumpulan::create([
            'tanggal_penerimaan' => "{$year}-08-05",
            'nomor_bukti' => 'IT-01',
            'keterangan' => 'Donasi Palestina',
            'jumlah_zakat' => 0,
            'jumlah_infak' => 0,
            'jumlah_infak_terikat' => 2500000,
            'total_penerimaan' => 2500000,
            'jumlah_muzaki' => 1,
        ]);

        PenerimaanPengumpulan::create([
            'tanggal_penerimaan' => "{$year}-08-12",
            'nomor_bukti' => 'IT-02',
            'keterangan' => 'Donasi Bencana Banjir',
            'jumlah_zakat' => 0,
            'jumlah_infak' => 0,
            'jumlah_infak_terikat' => 1500000,
            'total_penerimaan' => 1500000,
            'jumlah_muzaki' => 1,
        ]);

        ArsipPendistribusian::create([
            'sub_kategori' => 'kemanusiaan_bencana',
            'program_rkat' => 'kemanusiaan',
            'nomor_arsip' => 'SALUR-IT-01',
            'nama_kegiatan' => 'Penyaluran Infak Terikat Banjir',
            'tanggal_kegiatan' => "{$year}-08-15",
            'tanggal_penyaluran' => "{$year}-08-15",
            'status_proposal' => 'selesai',
            'asnaf' => 'miskin',
            'nama_penerima_kelompok' => 'Warga Terdampak',
            'jumlah_kk_jiwa' => 20,
            'total_anggaran' => 1000000,
            'sumber_dana' => 'infak_terikat',
        ]);

        $this->actingAs($admin);

        // Tanpa filter: Masuk Rp4.000.000 (2 Penerimaan), Keluar Rp1.000.000 (1 Penyaluran, 0 Penerimaan)
        $this->get(route('bidang3.infak-terikat.index', ['tahun' => $year]))
            ->assertOk()
            ->assertSee('Rp4.000.000')
            ->assertSee('2 Penerimaan')
            ->assertSee('Rp1.000.000')
            ->assertSee('1 Penyaluran');

        // Filter peruntukan = 'Donasi Palestina' -> Masuk Rp2.500.000 & 1 Penerimaan
        $this->get(route('bidang3.infak-terikat.index', ['tahun' => $year, 'peruntukan' => 'Donasi Palestina']))
            ->assertOk()
            ->assertSee('Rp2.500.000')
            ->assertSee('1 Penerimaan');
    }
}
