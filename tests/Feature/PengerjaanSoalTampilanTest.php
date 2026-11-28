<?php

namespace Tests\Feature;

use App\Models\AlatTes;
use App\Models\GridInputPeserta;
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

    public function test_panduan_dan_halaman_kraepelin_mengikuti_pengaturan(): void
    {
        $krp = AlatTes::where('kode', 'KRP')->firstOrFail();
        $krp->update(['durasi_total_menit' => 60, 'batas_waktu_per_soal_aktif' => true, 'batas_waktu_per_soal_detik' => 20]);
        $peserta = User::where('tipe_akun', 'kandidat')->where('status', 'aktif')->firstOrFail();
        $sesi = SesiTes::create(['nama_sesi' => 'SESI_KRP', 'status' => 'Aktif', 'tanggal_mulai' => today(),
            'tanggal_selesai' => today()->addDay(), 'jumlah_peserta' => 1, 'jumlah_selesai' => 0]);
        PesertaSesiTes::create(['user_id' => $peserta->id, 'sesi_tes_id' => $sesi->id, 'status_pengerjaan' => 'Belum Mengerjakan'])
            ->alatTes()->attach($krp->id);
        $kolom = $krp->soal()->count();
        $angka = explode(',', $krp->soal()->orderBy('nomor')->value('teks_soal'));

        $this->actingAs($peserta)->get("/peserta/tes/{$sesi->id}/panduan-kraepelin")->assertOk()
            ->assertSee("{$kolom} kolom")
            ->assertSee((count($angka) - 1) . ' penjumlahan per kolom')
            ->assertSee('20 detik per kolom')
            ->assertSee('Jawaban tidak bisa dihapus')
            ->assertSee('data-panduan-form', false);

        $this->actingAs($peserta)->post("/peserta/tes/{$sesi->id}/panduan-kraepelin/mulai");
        $res = $this->actingAs($peserta)->get("/peserta/tes/{$sesi->id}/kraepelin")->assertOk()
            // Dibaca script kirim() untuk ganti kolom via AJAX
            ->assertSee(['id="k-state"', 'id="form-kraepelin"', 'data-per-kolom="1"', 'data-detik-per-kolom="20"', 'data-kolom-selesai="0"'], false)
            ->assertSee("Kolom 1 dari {$kolom}");

        $this->actingAs($peserta)->post("/peserta/tes/{$sesi->id}/kraepelin", [
            'alat_tes_id' => $krp->id, 'kolom_ke' => 1, 'angka' => $angka, 'jawaban' => [0 => ($angka[0] + $angka[1]) % 10],
        ])->assertRedirect("/peserta/tes/{$sesi->id}/kraepelin");
        $this->actingAs($peserta)->get("/peserta/tes/{$sesi->id}/kraepelin")
            ->assertSee('data-kolom-selesai="1"', false)->assertSee("Kolom 2 dari {$kolom}");
    }

    public function test_simpan_kolom_kraepelin_menilai_dari_angka_server_bukan_request(): void
    {
        $krp = AlatTes::where('kode', 'KRP')->firstOrFail();
        $peserta = User::where('tipe_akun', 'kandidat')->where('status', 'aktif')->firstOrFail();
        $sesi = SesiTes::create(['nama_sesi' => 'SESI_KRP_TAMPER', 'status' => 'Aktif', 'tanggal_mulai' => today(),
            'tanggal_selesai' => today()->addDay(), 'jumlah_peserta' => 1, 'jumlah_selesai' => 0]);
        PesertaSesiTes::create(['user_id' => $peserta->id, 'sesi_tes_id' => $sesi->id, 'status_pengerjaan' => 'Belum Mengerjakan'])
            ->alatTes()->attach($krp->id);
        $angka = array_map('intval', explode(',', $krp->soal()->where('nomor', 1)->value('teks_soal')));
        $salah = ($angka[0] + $angka[1] + 1) % 10;
        // Payload palsu: angka diubah supaya jawaban salah tampak benar
        $palsu = $angka;
        $palsu[0] = 0;
        $palsu[1] = $salah;

        $this->actingAs($peserta)->post("/peserta/tes/{$sesi->id}/kraepelin", [
            'alat_tes_id' => $krp->id, 'kolom_ke' => 1, 'angka' => $palsu, 'jawaban' => [0 => $salah],
        ])->assertRedirect("/peserta/tes/{$sesi->id}/kraepelin");

        $baris = GridInputPeserta::where(['user_id' => $peserta->id, 'sesi_tes_id' => $sesi->id, 'kolom_ke' => 1, 'baris_ke' => 1])->firstOrFail();
        $this->assertFalse((bool) $baris->is_benar);
        $this->assertSame(($angka[0] + $angka[1]) % 10, (int) $baris->jawaban_benar);

        // Kolom yang tidak ada ditolak, tidak tersimpan
        $this->actingAs($peserta)->post("/peserta/tes/{$sesi->id}/kraepelin", [
            'alat_tes_id' => $krp->id, 'kolom_ke' => 9999, 'jawaban' => [0 => 1],
        ])->assertRedirect("/peserta/tes/{$sesi->id}/kraepelin");
        $this->assertFalse(GridInputPeserta::where(['sesi_tes_id' => $sesi->id, 'kolom_ke' => 9999])->exists());
    }

    public function test_kraepelin_kirim_kolom_berikut_di_awal_dan_kolom_kosong_tetap_maju(): void
    {
        $krp = AlatTes::where('kode', 'KRP')->firstOrFail();
        $krp->update(['durasi_total_menit' => 60, 'batas_waktu_per_soal_aktif' => true, 'batas_waktu_per_soal_detik' => 15]);
        $peserta = User::where('tipe_akun', 'kandidat')->where('status', 'aktif')->firstOrFail();
        $sesi = SesiTes::create(['nama_sesi' => 'SESI_KRP2', 'status' => 'Aktif', 'tanggal_mulai' => today(),
            'tanggal_selesai' => today()->addDay(), 'jumlah_peserta' => 1, 'jumlah_selesai' => 0]);
        PesertaSesiTes::create(['user_id' => $peserta->id, 'sesi_tes_id' => $sesi->id, 'status_pengerjaan' => 'Belum Mengerjakan'])
            ->alatTes()->attach($krp->id);
        $kolom2 = $krp->soal()->where('nomor', 2)->value('teks_soal');
        $this->actingAs($peserta)->post("/peserta/tes/{$sesi->id}/panduan-kraepelin/mulai");

        // Browser butuh angka kolom 2 sebelum kolom 1 dikirim, agar bisa pindah tanpa jeda
        $this->actingAs($peserta)->get("/peserta/tes/{$sesi->id}/kraepelin")
            ->assertSee('data-kolom-berikut="2"', false)
            ->assertSee("data-angka-berikut='" . json_encode(array_map('intval', explode(',', $kolom2))) . "'", false);

        // Kolom 1 dikirim kosong (waktu habis tanpa isian): server tetap maju ke kolom 2, sama seperti browser
        $this->actingAs($peserta)->post("/peserta/tes/{$sesi->id}/kraepelin", ['alat_tes_id' => $krp->id, 'kolom_ke' => 1])
            ->assertRedirect("/peserta/tes/{$sesi->id}/kraepelin");
        $this->actingAs($peserta)->get("/peserta/tes/{$sesi->id}/kraepelin")
            ->assertSee('data-kolom-ke="2"', false)->assertSee('data-kolom-berikut="3"', false);
    }

    public function test_panduan_dan_soal_papi_dengan_timer_per_soal(): void
    {
        AlatTes::where('kode', 'PAP')->update(['durasi_total_menit' => 30, 'batas_waktu_per_soal_aktif' => true, 'batas_waktu_per_soal_detik' => 15]);
        $peserta = User::where('tipe_akun', 'kandidat')->where('status', 'aktif')->firstOrFail();
        $pap = AlatTes::where('kode', 'PAP')->firstOrFail();
        $sesi = SesiTes::create(['nama_sesi' => 'SESI_PAPI', 'status' => 'Aktif', 'tanggal_mulai' => today(),
            'tanggal_selesai' => today()->addDay(), 'jumlah_peserta' => 1, 'jumlah_selesai' => 0]);
        PesertaSesiTes::create(['user_id' => $peserta->id, 'sesi_tes_id' => $sesi->id, 'status_pengerjaan' => 'Belum Mengerjakan'])
            ->alatTes()->attach($pap->id);
        $jumlah = $pap->soal()->count();
        $maks = (int) ceil(min(30 * 60, $jumlah * 15) / 60);

        $this->actingAs($peserta)->get("/peserta/tes/{$sesi->id}/panduan-papi")->assertOk()
            ->assertSee("{$jumlah} soal")->assertSee('15 detik per soal')->assertSee("Maks. {$maks} menit")
            ->assertSee('Hanya maju')->assertSee('data-panduan-form', false);

        $this->actingAs($peserta)->post("/peserta/tes/{$sesi->id}/panduan-papi/mulai");
        $this->actingAs($peserta)->get("/peserta/tes/{$sesi->id}")->assertOk()
            ->assertSee('data-timer-per-soal="1"', false)
            ->assertSee('Waktu soal ini')
            ->assertSee('Nomor hanya penanda')
            ->assertDontSee('?step=', false)       // nomor soal tidak bisa diklik
            ->assertDontSee('?prev=1', false);     // tidak ada tombol Sebelumnya
    }

    private function sesiIst(): array
    {
        $peserta = User::where('tipe_akun', 'kandidat')->where('status', 'aktif')->whereHas('profilKandidat')->firstOrFail();
        $peserta->profilKandidat->update(['tanggal_lahir' => '2000-01-01']);
        $ist = AlatTes::where('kode', 'IST')->firstOrFail();
        $sesi = SesiTes::create(['nama_sesi' => 'SESI_IST', 'status' => 'Aktif', 'tanggal_mulai' => today(),
            'tanggal_selesai' => today()->addDay(), 'jumlah_peserta' => 1, 'jumlah_selesai' => 0]);
        PesertaSesiTes::create(['user_id' => $peserta->id, 'sesi_tes_id' => $sesi->id, 'status_pengerjaan' => 'Belum Mengerjakan'])
            ->alatTes()->attach($ist->id);

        return [$peserta, $sesi, $ist];
    }

    public function test_panduan_subtes_ist_memakai_jumlah_dan_durasi_dari_db(): void
    {
        [$peserta, $sesi, $ist] = $this->sesiIst();
        \App\Models\DimensiAlatTes::where('alat_tes_id', $ist->id)->where('kode_dimensi', 'RA')->update(['durasi_detik' => 330]);

        $this->actingAs($peserta)->get("/peserta/tes/{$sesi->id}")->assertRedirect("/peserta/tes/{$sesi->id}/panduan-ist/SE");
        $this->actingAs($peserta)->get("/peserta/tes/{$sesi->id}/panduan-ist/SE")->assertOk()
            ->assertSee('IST · Subtes 1 dari 9')->assertSee('20 soal')->assertSee('7 menit')
            ->assertSee('Mulai Subtes SE')->assertSee('data-panduan-form', false);

        // RA diisi dengan mengetik angka (isian_angka), bukan mencentang digit
        $this->actingAs($peserta)->get("/peserta/tes/{$sesi->id}/panduan-ist/RA")->assertOk()
            ->assertSee('5 menit 30 detik')->assertSee('Ketik jawaban berupa angka')->assertDontSee('centang');
    }

    public function test_subtes_me_ada_panduan_dan_opsi_berlabel_kelompok(): void
    {
        [$peserta, $sesi] = $this->sesiIst();

        $this->actingAs($peserta)->get("/peserta/tes/{$sesi->id}/hafalan-me")->assertOk()
            ->assertSeeInOrder(['Cara Mengerjakan', 'Aturan Subtes ME', 'Tampilkan Daftar Kata', 'QUINTET']);

        $k = fn ($n) => "pengerjaan_tes.sesi_{$sesi->id}.{$n}";
        $html = $this->actingAs($peserta)->withSession([$k('kode_alat_tes_aktif') => 'IST', $k('current_step') => 156, $k('me_hafalan_selesai') => true])
            ->get("/peserta/tes/{$sesi->id}")->assertOk()->assertSee('Subtes ME')->assertSee('dari 20')->assertSee('0 terjawab · 20 belum')->getContent();
        // Urutan soal ME diacak dan jumlah opsinya 4–5 huruf, jadi cek bentuknya, bukan huruf tertentu
        preg_match_all('/data-pintasan="([A-E])"/', $html, $huruf);
        $this->assertGreaterThanOrEqual(4, count($huruf[1]));
        foreach ($huruf[1] as $h) {
            $this->assertStringContainsString(ucfirst(strtolower(\App\Http\Controllers\PengerjaanTesController::HAFALAN_ME[$h][0])), $html);
        }

        // Daftar kata tidak bisa dibuka lagi setelah fase hafalan
        $this->actingAs($peserta)->get("/peserta/tes/{$sesi->id}/hafalan-me")->assertRedirect("/peserta/tes/{$sesi->id}");
    }
}
