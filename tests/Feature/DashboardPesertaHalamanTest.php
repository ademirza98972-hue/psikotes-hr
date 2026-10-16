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
