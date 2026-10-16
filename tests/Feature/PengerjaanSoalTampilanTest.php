<?php

namespace Tests\Feature;

use App\Models\AlatTes;
use App\Models\PesertaSesiTes;
use App\Models\SesiTes;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class PengerjaanSoalTampilanTest extends TestCase
{
    use DatabaseTransactions;

    public function test_halaman_soal_epps_punya_elemen_yang_dipakai_navigasi_ajax(): void
    {
        $peserta = User::where('tipe_akun', 'kandidat')->where('status', 'aktif')->firstOrFail();
        $epps = AlatTes::where('kode', 'EPPS')->firstOrFail();
        $sesi = SesiTes::create(['nama_sesi' => 'SESI_SOAL', 'status' => 'Aktif', 'tanggal_mulai' => today(),
            'tanggal_selesai' => today()->addDay(), 'jumlah_peserta' => 1, 'jumlah_selesai' => 0]);
        PesertaSesiTes::create(['user_id' => $peserta->id, 'sesi_tes_id' => $sesi->id, 'status_pengerjaan' => 'Belum Mengerjakan'])
            ->alatTes()->attach($epps->id);

        $this->actingAs($peserta)->post("/peserta/tes/{$sesi->id}/panduan-epps/mulai");
        $jumlah = $epps->soal()->count();

        $this->actingAs($peserta)->get("/peserta/tes/{$sesi->id}")->assertOk()
            // id & atribut ini dibaca script navigasi AJAX / monitor; jangan diubah tanpa menyesuaikan script
            ->assertSee(['id="soal-main"', 'id="nav-sidebar"', 'id="form-jawaban"', 'id="timer-expired-flag"', 'data-current', 'name="opsi_id"'], false)
            ->assertSeeInOrder(['Sisa waktu', "0</span> / {$jumlah} terjawab", 'Soal 1', "dari {$jumlah}", 'Pilih satu pernyataan', 'Selanjutnya', 'Daftar Soal', "0 terjawab · {$jumlah} belum"], false);
    }

    private function mulaiTes(string $kode): array
    {
        $peserta = User::where('tipe_akun', 'kandidat')->where('status', 'aktif')->firstOrFail();
        $alat = AlatTes::where('kode', $kode)->firstOrFail();
        $sesi = SesiTes::create(['nama_sesi' => 'SESI_PINDAH', 'status' => 'Aktif', 'tanggal_mulai' => today(),
            'tanggal_selesai' => today()->addDay(), 'jumlah_peserta' => 1, 'jumlah_selesai' => 0]);
        PesertaSesiTes::create(['user_id' => $peserta->id, 'sesi_tes_id' => $sesi->id, 'status_pengerjaan' => 'Belum Mengerjakan'])
            ->alatTes()->attach($alat->id);
        $this->actingAs($peserta)->post("/peserta/tes/{$sesi->id}/panduan-" . strtolower($kode === 'PAP' ? 'papi' : $kode) . '/mulai');
        $soal = $this->actingAs($peserta)->get("/peserta/tes/{$sesi->id}")->assertOk()->viewData('soal_data');

        return [$peserta, $sesi, $soal];
    }

    public function test_klik_nomor_soal_menyimpan_jawaban_lalu_membuka_soal_tujuan(): void
    {
        [$peserta, $sesi, $soal] = $this->mulaiTes('EPPS');
        $opsi = $soal['opsi'][1]['id'];

        $this->actingAs($peserta)->post("/peserta/tes/{$sesi->id}/jawab", ['soal_id' => $soal['id'], 'opsi_id' => $opsi, 'tujuan_step' => 5])
            ->assertRedirect("/peserta/tes/{$sesi->id}")->assertSessionMissing('error');
        $this->assertDatabaseHas('jawaban_peserta', ['user_id' => $peserta->id, 'sesi_tes_id' => $sesi->id, 'soal_id' => $soal['id'], 'opsi_dipilih_id' => $opsi]);
        $this->actingAs($peserta)->get("/peserta/tes/{$sesi->id}")->assertSee('Soal 6');

        // Belum memilih jawaban tetap boleh pindah, tanpa menyimpan apa pun
        $soal6 = $this->actingAs($peserta)->get("/peserta/tes/{$sesi->id}")->viewData('soal_data');
        $this->actingAs($peserta)->post("/peserta/tes/{$sesi->id}/jawab", ['soal_id' => $soal6['id'], 'tujuan_step' => 0])
            ->assertSessionMissing('error');
        $this->assertDatabaseMissing('jawaban_peserta', ['sesi_tes_id' => $sesi->id, 'soal_id' => $soal6['id']]);
        $this->actingAs($peserta)->get("/peserta/tes/{$sesi->id}")->assertSee('Soal 1')->assertSee('Sudah dijawab');
    }

    public function test_alat_tes_timer_per_soal_tidak_bisa_pindah_lewat_nomor(): void
    {
        AlatTes::where('kode', 'PAP')->update(['batas_waktu_per_soal_aktif' => true, 'batas_waktu_per_soal_detik' => 15]);
        [$peserta, $sesi, $soal] = $this->mulaiTes('PAP');

        $this->actingAs($peserta)->post("/peserta/tes/{$sesi->id}/jawab", ['soal_id' => $soal['id'], 'opsi_id' => $soal['opsi'][0]['id'], 'tujuan_step' => 5])
            ->assertSessionHas('error');
        $this->assertDatabaseMissing('jawaban_peserta', ['sesi_tes_id' => $sesi->id, 'soal_id' => $soal['id']]);
        $this->actingAs($peserta)->get("/peserta/tes/{$sesi->id}")->assertSee('Soal 1');
    }
}
