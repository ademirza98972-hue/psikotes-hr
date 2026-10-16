<?php

namespace Tests\Feature;

use App\Models\AlatTes;
use App\Models\PesertaSesiTes;
use App\Models\SesiTes;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class DashboardPesertaHalamanTest extends TestCase
{
    use DatabaseTransactions;

    public function test_sesi_dikelompokkan_dan_diurutkan_sesuai_status(): void
    {
        $peserta = User::where('tipe_akun', 'kandidat')->where('status', 'aktif')->firstOrFail();
        PesertaSesiTes::where('user_id', $peserta->id)->delete();
        $alat = AlatTes::firstOrFail();

        $buat = function (string $nama, string $status, $mulai, $selesai, string $pengerjaan) use ($peserta, $alat) {
            $sesi = SesiTes::create(['nama_sesi' => $nama, 'status' => $status, 'tanggal_mulai' => $mulai,
                'tanggal_selesai' => $selesai, 'jumlah_peserta' => 1, 'jumlah_selesai' => 0]);
            PesertaSesiTes::create(['user_id' => $peserta->id, 'sesi_tes_id' => $sesi->id, 'status_pengerjaan' => $pengerjaan])
                ->alatTes()->attach($alat->id);
        };

        $buat('SESI_LONGGAR', 'Aktif', today()->subDay(), today()->addDays(10), 'Belum Mengerjakan');
        $buat('SESI_MENDESAK', 'Aktif', today()->subDay(), today()->addDay(), 'Sedang Berjalan');
        $buat('SESI_NANTI', 'Aktif', today()->addDays(3), today()->addDays(5), 'Belum Mengerjakan');
        $buat('SESI_TUNTAS', 'Aktif', today()->subDays(3), today()->addDay(), 'Selesai');
        $buat('SESI_LEWAT', 'Aktif', today()->subDays(5), today()->subDay(), 'Belum Mengerjakan');
        $buat('SESI_DRAFT', 'Draft', today(), today()->addDay(), 'Belum Mengerjakan');

        $this->actingAs($peserta)->get('/peserta/dashboard')->assertOk()
            ->assertSeeInOrder(['Lanjutkan Tes', 'Perlu Dikerjakan', 'SESI_MENDESAK', 'Berakhir 1 hari lagi',
                'SESI_LONGGAR', 'Sisa 10 hari', 'SESI_NANTI', 'Dibuka dalam 3 hari', 'Riwayat Tes'])
            ->assertSeeInOrder(['Riwayat Tes', 'SESI_TUNTAS', 'Selesai'])
            ->assertSeeInOrder(['Riwayat Tes', 'SESI_LEWAT', 'Tidak selesai'])
            ->assertSee('1 dari 5 sesi')
            ->assertSee('1 di antaranya berakhir dalam 2 hari')
            ->assertSee($alat->kode)
            ->assertDontSee('SESI_DRAFT');
    }

    public function test_panduan_tampilkan_aturan_dan_hanya_alat_tes_aktif(): void
    {
        $peserta = User::where('tipe_akun', 'kandidat')->where('status', 'aktif')->firstOrFail();
        $aktif = AlatTes::where('is_aktif', true)->firstOrFail();
        $nonaktif = AlatTes::where('id', '!=', $aktif->id)->firstOrFail();
        $nonaktif->update(['is_aktif' => false, 'nama' => 'ALAT_NONAKTIF']);

        $this->actingAs($peserta)->get('/peserta/panduan')->assertOk()
            ->assertSeeInOrder(['Alur Pengerjaan', 'Aturan Selama Tes', 'Wajib layar penuh', 'Jenis Tes', $aktif->nama])
            ->assertDontSee('ALAT_NONAKTIF');
    }

    public function test_instruksi_mengikuti_pengaturan_alat_tes_admin(): void
    {
        $peserta = User::where('tipe_akun', 'kandidat')->where('status', 'aktif')->firstOrFail();
        $epps = AlatTes::where('kode', 'EPPS')->firstOrFail();
        $pap = AlatTes::where('kode', 'PAP')->firstOrFail();
        $epps->update(['durasi_total_menit' => 45, 'batas_waktu_per_soal_aktif' => false]);
        // 90 soal x 10 dtk = 15 menit < batas total 30 menit -> yang berlaku 15 menit
        $pap->update(['durasi_total_menit' => 30, 'batas_waktu_per_soal_aktif' => true, 'batas_waktu_per_soal_detik' => 10]);

        $sesi = SesiTes::create(['nama_sesi' => 'SESI_INSTRUKSI', 'status' => 'Aktif', 'tanggal_mulai' => today(),
            'tanggal_selesai' => today()->addDay(), 'jumlah_peserta' => 1, 'jumlah_selesai' => 0]);
        PesertaSesiTes::create(['user_id' => $peserta->id, 'sesi_tes_id' => $sesi->id, 'status_pengerjaan' => 'Belum Mengerjakan'])
            ->alatTes()->attach([$epps->id, $pap->id]);

        $this->actingAs($peserta)->get("/peserta/tes/{$sesi->id}/instruksi")->assertOk()
            ->assertSeeInOrder(['EPPS', $epps->soal()->count() . ' soal', 'Maks. 45 menit', 'Boleh kembali ke soal sebelumnya',
                'PAP', $pap->soal()->count() . ' soal', 'Maks. 15 menit', '10 detik per soal', 'Tidak bisa kembali'])
            ->assertSee('maks. 60 menit total')
            ->assertSee('window.tukarHalamanTes', false)
            ->assertDontSee('50 soal');

        $this->actingAs($peserta)->get("/peserta/tes/{$sesi->id}/panduan-epps")->assertOk()
            ->assertSee($epps->soal()->count() . ' soal')
            ->assertSee('Batas waktu 45 menit')
            ->assertSee('Boleh kembali')
            ->assertSee('data-panduan-form', false)
            ->assertSee('window.tukarHalamanTes', false);
    }

    public function test_tanpa_sesi_tampil_kosong(): void
    {
        $peserta = User::where('tipe_akun', 'kandidat')->where('status', 'aktif')->firstOrFail();
        PesertaSesiTes::where('user_id', $peserta->id)->delete();

        $this->actingAs($peserta)->get('/peserta/dashboard')->assertOk()
            ->assertSee('Belum ada tes yang ditugaskan')
            ->assertSee('Belum ada riwayat tes')
            ->assertDontSee('Mulai Tes');
    }
}
