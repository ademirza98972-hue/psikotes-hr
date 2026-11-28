<?php

namespace Tests\Feature;

use App\Models\Izin;
use App\Models\Peran;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class PeranHalamanTest extends TestCase
{
    use DatabaseTransactions;

    private function admin(): User
    {
        return User::where('email', 'superadmin@psikotes-hr.test')->firstOrFail();
    }

    private function ubah(Peran $peran, array $data): \Illuminate\Testing\TestResponse
    {
        return $this->from('/admin/peran')->patch("/admin/peran/{$peran->id}", $data + [
            'nama_peran' => $peran->nama_peran, 'deskripsi' => $peran->deskripsi,
        ]);
    }

    public function test_index_render_dan_tautan_lama_dialihkan(): void
    {
        $this->actingAs($this->admin());
        $peran = Peran::where('nama_peran', 'Admin HR')->firstOrFail();

        $this->get('/admin/peran')->assertOk()->assertSee('Admin HR')->assertSee('Kelola alat tes');
        $this->get('/admin/peran/tambah')->assertRedirect(route('admin.peran.index', ['tambah' => 1]));
        $this->get("/admin/peran/{$peran->id}/ubah")->assertRedirect(route('admin.peran.index', ['ubah' => $peran->id]));
    }

    public function test_simpan_ulang_peran_tidak_mencabut_izin_kelola_alat_tes(): void
    {
        $this->actingAs($this->admin());
        $hr = Peran::with('izin')->where('nama_peran', 'Admin HR')->firstOrFail();
        $sebelum = $hr->izin->pluck('id')->sort()->values()->all();
        $this->assertContains('kategori_tes.kelola', $hr->izin->pluck('kode_izin'));

        $this->ubah($hr, ['izin' => $sebelum])->assertSessionHasNoErrors();

        $this->assertSame($sebelum, $hr->fresh()->izin->pluck('id')->sort()->values()->all());
    }

    public function test_peran_peserta_bisa_diubah_tanpa_izin_dan_izin_dipaksa_kosong(): void
    {
        $this->actingAs($this->admin());
        $kandidat = Peran::where('nama_peran', 'Kandidat')->firstOrFail();

        $this->ubah($kandidat, ['deskripsi' => 'Pelamar kerja'])->assertSessionHasNoErrors();
        $this->ubah($kandidat, ['izin' => [Izin::where('kode_izin', 'hasil_tes.lihat')->value('id')]])->assertSessionHasNoErrors();

        $this->assertSame(0, $kandidat->fresh()->izin()->count());
    }

    public function test_nama_peran_sistem_tidak_bisa_diganti_atau_dihapus(): void
    {
        $this->actingAs($this->admin());
        $super = Peran::with('izin')->where('nama_peran', 'Super Admin')->firstOrFail();

        $this->ubah($super, ['nama_peran' => 'Pemilik', 'izin' => [Izin::where('kode_izin', 'dashboard.lihat')->value('id')]]);
        $super->refresh();
        $this->assertSame('Super Admin', $super->nama_peran);
        $this->assertContains('peran.kelola', $super->izin->pluck('kode_izin'));

        $karyawan = Peran::where('nama_peran', 'Karyawan')->firstOrFail();
        $this->delete("/admin/peran/{$karyawan->id}")->assertSessionHas('error');
        $this->assertNotSoftDeleted($karyawan);
    }

    public function test_nama_peran_di_data_terhapus_ditolak_validasi_bukan_500(): void
    {
        $this->actingAs($this->admin());
        $izin = [Izin::where('kode_izin', 'dashboard.lihat')->value('id')];
        Peran::create(['nama_peran' => 'Peran Terhapus Uji'])->delete();
        $lain = Peran::create(['nama_peran' => 'Peran Aktif Uji']);
        $lain->izin()->sync($izin);

        $this->from('/admin/peran')->post('/admin/peran', ['nama_peran' => 'Peran Terhapus Uji', 'izin' => $izin])->assertSessionHasErrors('nama_peran');
        $this->ubah($lain, ['nama_peran' => 'Peran Terhapus Uji', 'izin' => $izin])->assertSessionHasErrors('nama_peran');
    }

    public function test_peran_admin_biasa_tetap_wajib_punya_izin(): void
    {
        $this->actingAs($this->admin());
        $hr = Peran::where('nama_peran', 'Admin HR')->firstOrFail();

        $this->ubah($hr, [])->assertSessionHasErrors('izin');
    }
}
