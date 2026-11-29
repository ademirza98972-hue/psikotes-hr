<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DataDemoSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class SeederCekTest extends TestCase
{
    use DatabaseTransactions;

    public function test_data_demo_karyawan_bisa_login_dan_hasil_tes_lengkap(): void
    {
        $u = User::where('tipe_akun', 'karyawan')->where('status', 'aktif')->whereNotNull('id_karyawan')->with('dataKaryawan.posisi')->firstOrFail();
        $this->assertSame($u->dataKaryawan->departemen_id, $u->dataKaryawan->posisi->departemen_id);
        $this->post('/login', ['identifier' => $u->id_karyawan, 'password' => DataDemoSeeder::PASSWORD])
            ->assertRedirect(route('peserta.dashboard'));

        // Setiap peserta selesai punya skor untuk semua alat tes yang ditugaskan
        foreach (\App\Models\PesertaSesiTes::where('status_pengerjaan', 'Selesai')->with('alatTes')->get() as $p) {
            foreach ($p->alatTes as $alat) {
                $this->assertTrue(\App\Models\HasilSkorPeserta::where(['user_id' => $p->user_id, 'sesi_tes_id' => $p->sesi_tes_id, 'alat_tes_id' => $alat->id])->exists(),
                    "Peserta {$p->user_id} sesi {$p->sesi_tes_id} {$alat->kode} tanpa skor");
            }
        }
    }

    public function test_halaman_kandidat_dan_detail_hasil_render(): void
    {
        $admin = User::where('email', 'superadmin@psikotes-hr.test')->firstOrFail();
        $kandidat = User::where('tipe_akun', 'kandidat')->whereHas('profilKandidat')->firstOrFail();

        $this->actingAs($admin)->get('/admin/data-kandidat')->assertOk();
        $this->actingAs($admin)->get("/admin/data-kandidat/{$kandidat->id}/ubah")
            ->assertRedirect(route('admin.data-kandidat.index', ['ubah' => $kandidat->id]));
        $this->actingAs($admin)->get("/admin/data-kandidat?ubah={$kandidat->id}")->assertOk()->assertSee($kandidat->email);
        $this->actingAs($admin)->get('/admin/hasil-tes')->assertOk();
    }
}
