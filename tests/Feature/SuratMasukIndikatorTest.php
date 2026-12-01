<?php

namespace Tests\Feature;

use App\Models\ArsipSuratMasuk;
use App\Models\Role;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SuratMasukIndikatorTest extends TestCase
{
    use RefreshDatabase;

    private function createBidang4User(): User
    {
        $role = Role::create([
            'name' => 'pelaksana_administrasi',
            'display_name' => 'Pelaksana Administrasi (Bidang 4)',
        ]);

        return User::factory()->create([
            'role_id' => $role->id,
            'is_active' => true,
        ]);
    }

    public function test_tujuh_skenario_perhitungan_indikator_dan_tanggal_masa_depan(): void
    {
        $timezone = config('app.timezone', 'Asia/Makassar');
        $today = CarbonImmutable::create(2026, 6, 15, 10, 0, 0, $timezone);
        $this->travelTo($today);

        $scenarios = [
            'Skenario 1 (Hari ini)' => [
                'offset_days' => 0,
                'expected_hari' => 0,
                'expected_warna' => 'hijau',
                'expected_label' => 'Baru',
                'expected_keterangan' => 'Baru / Sesuai Waktu',
                'expected_badge' => 'badge-selesai',
            ],
            'Skenario 2 (2 hari lalu)' => [
                'offset_days' => -2,
                'expected_hari' => 2,
                'expected_warna' => 'hijau',
                'expected_label' => 'Baru',
                'expected_keterangan' => 'Baru / Sesuai Waktu',
                'expected_badge' => 'badge-selesai',
            ],
            'Skenario 3 (3 hari lalu)' => [
                'offset_days' => -3,
                'expected_hari' => 3,
                'expected_warna' => 'kuning',
                'expected_label' => 'Menunggu 3–7 Hari',
                'expected_keterangan' => 'Menunggu 3–7 Hari',
                'expected_badge' => 'badge-menunggu',
            ],
            'Skenario 4 (5 hari lalu)' => [
                'offset_days' => -5,
                'expected_hari' => 5,
                'expected_warna' => 'kuning',
                'expected_label' => 'Menunggu 3–7 Hari',
                'expected_keterangan' => 'Menunggu 3–7 Hari',
                'expected_badge' => 'badge-menunggu',
            ],
            'Skenario 5 (7 hari lalu)' => [
                'offset_days' => -7,
                'expected_hari' => 7,
                'expected_warna' => 'kuning',
                'expected_label' => 'Menunggu 3–7 Hari',
                'expected_keterangan' => 'Menunggu 3–7 Hari',
                'expected_badge' => 'badge-menunggu',
            ],
            'Skenario 6 (8 hari lalu)' => [
                'offset_days' => -8,
                'expected_hari' => 8,
                'expected_warna' => 'merah',
                'expected_label' => 'Segera Tindak Lanjut',
                'expected_keterangan' => 'Segera Tindak Lanjut',
                'expected_badge' => 'badge-ditolak',
            ],
            'Skenario 7 (10 hari lalu)' => [
                'offset_days' => -10,
                'expected_hari' => 10,
                'expected_warna' => 'merah',
                'expected_label' => 'Segera Tindak Lanjut',
                'expected_keterangan' => 'Segera Tindak Lanjut',
                'expected_badge' => 'badge-ditolak',
            ],
            'Tanggal masa depan tidak bernilai negatif' => [
                'offset_days' => 4,
                'expected_hari' => 0,
                'expected_warna' => 'hijau',
                'expected_label' => 'Baru',
                'expected_keterangan' => 'Baru / Sesuai Waktu',
                'expected_badge' => 'badge-selesai',
            ],
        ];

        foreach ($scenarios as $name => $case) {
            $surat = new ArsipSuratMasuk([
                'tanggal_diterima' => $today->addDays($case['offset_days'])->toDateString(),
            ]);

            $indikator = $surat->indikator_keterlambatan;

            $this->assertSame($case['expected_hari'], $indikator['hari'], $name);
            $this->assertSame($case['expected_warna'], $indikator['warna'], $name);
            $this->assertSame($case['expected_label'], $indikator['label'], $name);
            $this->assertSame($case['expected_keterangan'], $indikator['keterangan'], $name);
            $this->assertSame($case['expected_badge'], $indikator['badge_class'], $name);
            $this->assertGreaterThanOrEqual(0, $surat->hari_sejak_diterima, $name);
        }
    }

    public function test_perhitungan_indikator_mengikuti_zona_waktu_aplikasi(): void
    {
        // 2026-06-15 20:00 UTC = 2026-06-16 04:00 Asia/Makassar (WITA)
        $utcTime = Carbon::create(2026, 6, 15, 20, 0, 0, 'UTC');
        $this->travelTo($utcTime);

        // Diterima 2026-06-13 -> menurut WITA (2026-06-16) selisihnya 3 hari (Kuning), bukan 2 hari (UTC)
        $surat = new ArsipSuratMasuk([
            'tanggal_diterima' => '2026-06-13',
        ]);

        $indikator = $surat->indikator_keterlambatan;

        $this->assertSame(3, $indikator['hari']);
        $this->assertSame('kuning', $indikator['warna']);
        $this->assertSame('Menunggu 3–7 Hari', $indikator['label']);
    }

    public function test_halaman_daftar_dan_detail_surat_masuk_menampilkan_indikator_dinamis(): void
    {
        $timezone = config('app.timezone', 'Asia/Makassar');
        $today = CarbonImmutable::create(2026, 6, 15, 9, 0, 0, $timezone);
        $this->travelTo($today);

        $user = $this->createBidang4User();

        $suratBaru = ArsipSuratMasuk::create([
            'nomor_surat' => 'SM-HIJAU-01',
            'tanggal_surat' => $today->subDays(2)->toDateString(),
            'tanggal_diterima' => $today->subDays(2)->toDateString(),
            'pengirim' => 'Baznas Provinsi',
            'perihal' => 'Undangan Rapat',
            'created_by' => $user->id,
        ]);

        $suratKuning = ArsipSuratMasuk::create([
            'nomor_surat' => 'SM-KUNING-01',
            'tanggal_surat' => $today->subDays(5)->toDateString(),
            'tanggal_diterima' => $today->subDays(5)->toDateString(),
            'pengirim' => 'Mustahik A',
            'perihal' => 'Proposal Bantuan Usaha',
            'created_by' => $user->id,
        ]);

        $suratMerah = ArsipSuratMasuk::create([
            'nomor_surat' => 'SM-MERAH-01',
            'tanggal_surat' => $today->subDays(8)->toDateString(),
            'tanggal_diterima' => $today->subDays(8)->toDateString(),
            'pengirim' => 'Mustahik B',
            'perihal' => 'Proposal Bantuan Pendidikan',
            'created_by' => $user->id,
        ]);

        $response = $this->actingAs($user)
            ->get(route('bidang4.surat-masuk.index', ['tahun' => 2026]));

        $response->assertOk()
            ->assertSee('Status Keterlambatan')
            ->assertSee('SM-HIJAU-01')
            ->assertSee('Baru')
            ->assertSee('2 hari sejak diterima')
            ->assertSee('SM-KUNING-01')
            ->assertSee('Menunggu 3–7 Hari')
            ->assertSee('5 hari sejak diterima')
            ->assertSee('SM-MERAH-01')
            ->assertSee('Segera Tindak Lanjut')
            ->assertSee('8 hari sejak diterima');

        // Cek halaman detail menampilkan indikator surat tersebut
        $this->get(route('bidang4.surat-masuk.show', $suratMerah))
            ->assertOk()
            ->assertSee('Status Keterlambatan')
            ->assertSee('Segera Tindak Lanjut')
            ->assertSee('8 hari sejak diterima');

        // Hari berikutnya (16 Juni): suratBaru (13 Juni) otomatis berubah menjadi 3 hari (Kuning)
        $this->travelTo($today->addDay());

        $this->get(route('bidang4.surat-masuk.index', ['tahun' => 2026, 'search' => 'SM-HIJAU-01']))
            ->assertOk()
            ->assertSee('Menunggu 3–7 Hari')
            ->assertSee('3 hari sejak diterima')
            ->assertDontSee('Segera Tindak Lanjut');

        // Mengubah tanggal_diterima ke hari ini otomatis mengembalikan ke Hijau - Baru
        $this->put(route('bidang4.surat-masuk.update', $suratBaru), [
            'nomor_surat' => $suratBaru->nomor_surat,
            'tanggal_surat' => $today->addDay()->toDateString(),
            'tanggal_diterima' => $today->addDay()->toDateString(),
            'pengirim' => $suratBaru->pengirim,
            'perihal' => $suratBaru->perihal,
        ])->assertRedirect(route('bidang4.surat-masuk.index'));

        $this->get(route('bidang4.surat-masuk.index', ['tahun' => 2026, 'search' => 'SM-HIJAU-01']))
            ->assertOk()
            ->assertSee('Baru')
            ->assertSee('0 hari sejak diterima')
            ->assertDontSee('Menunggu 3–7 Hari');
    }
}
