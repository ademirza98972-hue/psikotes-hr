<?php

namespace Tests\Feature;

use App\Models\Izin;
use App\Models\Peran;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PenggunaAdminHalamanTest extends TestCase
{
    use DatabaseTransactions;

    private function super(): User
    {
        return User::where('email', 'superadmin@psikotes-hr.test')->firstOrFail();
    }

    private function idPeran(string $nama): int
    {
        return Peran::where('nama_peran', $nama)->value('id');
    }

    /** Staf berperan custom yang hanya punya izin kelola admin & staff. */
    private function stafIt(): User
    {
        $peran = Peran::create(['nama_peran' => 'Staf IT Uji']);
        $peran->izin()->sync(Izin::whereIn('kode_izin', ['pengguna_admin.kelola', 'dashboard.lihat'])->pluck('id'));

        return User::create(['name' => 'Staf IT', 'email' => 'stafit@uji.test', 'password' => Hash::make('rahasia123'),
            'tipe_akun' => 'custom', 'peran_id' => $peran->id, 'status' => 'aktif']);
    }

    public function test_index_render_dan_tautan_lama_dialihkan(): void
    {
        $this->actingAs($this->super());
        $staf = User::where('email', 'rahmawati@jhonlin.test')->firstOrFail();

        $this->get('/admin/pengguna-admin')->assertOk()->assertSee('Rahmawati Putri');
        $this->get('/admin/pengguna-admin?status=nonaktif')->assertOk();
        $this->get('/admin/pengguna-admin/tambah')->assertRedirect(route('admin.pengguna-admin.index', ['tambah' => 1]));
        $this->get("/admin/pengguna-admin/{$staf->id}/ubah")->assertRedirect(route('admin.pengguna-admin.index', ['ubah' => $staf->id]));
    }

    public function test_email_yang_dipakai_akun_peserta_ditolak_validasi_bukan_500(): void
    {
        $this->actingAs($this->super());
        $karyawan = User::where('tipe_akun', 'karyawan')->firstOrFail();

        $this->from('/admin/pengguna-admin')->post('/admin/pengguna-admin', [
            'name' => 'Baru', 'email' => $karyawan->email, 'password' => 'rahasia123', 'password_confirmation' => 'rahasia123',
            'peran_id' => $this->idPeran('HR Viewer'), 'status' => 'aktif',
        ])->assertSessionHasErrors('email');
    }

    public function test_akun_sendiri_tidak_bisa_ganti_peran_atau_dinonaktifkan(): void
    {
        $super = $this->super();
        $this->actingAs($super);

        $this->patch("/admin/pengguna-admin/{$super->id}", [
            'name' => 'Super Admin Baru', 'email' => $super->email, 'peran_id' => $this->idPeran('HR Viewer'), 'status' => 'nonaktif',
        ])->assertSessionHasNoErrors();

        $super->refresh();
        $this->assertSame('Super Admin Baru', $super->name);
        $this->assertSame('aktif', $super->status);
        $this->assertSame('Super Admin', $super->peran->nama_peran);
    }

    public function test_non_super_admin_tidak_bisa_mengangkat_atau_mengubah_super_admin(): void
    {
        $it = $this->stafIt();
        $super = $this->super();
        $this->actingAs($it);

        // mengangkat diri sendiri: peran akun sendiri dikunci
        $this->patch("/admin/pengguna-admin/{$it->id}", ['name' => 'Staf IT', 'email' => $it->email, 'peran_id' => $super->peran_id, 'status' => 'aktif']);
        $this->assertSame('Staf IT Uji', $it->fresh()->peran->nama_peran);

        // mengangkat orang lain
        $hr = User::where('email', 'rahmawati@jhonlin.test')->firstOrFail();
        $this->patch("/admin/pengguna-admin/{$hr->id}", ['name' => $hr->name, 'email' => $hr->email, 'peran_id' => $super->peran_id, 'status' => 'aktif'])
            ->assertSessionHasErrors('peran_id');
        $this->post('/admin/pengguna-admin', ['name' => 'X', 'email' => 'x@uji.test', 'password' => 'rahasia123', 'password_confirmation' => 'rahasia123',
            'peran_id' => $super->peran_id, 'status' => 'aktif'])->assertSessionHasErrors('peran_id');

        // mengambil alih akun Super Admin
        $this->patch("/admin/pengguna-admin/{$super->id}", ['name' => $super->name, 'email' => $super->email, 'peran_id' => $super->peran_id,
            'status' => 'aktif', 'password' => 'diambilalih', 'password_confirmation' => 'diambilalih'])->assertSessionHas('error');
        $this->assertFalse(Hash::check('diambilalih', $super->fresh()->password));
        $this->patch("/admin/pengguna-admin/{$super->id}/toggle-status")->assertSessionHas('error');
        $this->delete("/admin/pengguna-admin/{$super->id}")->assertSessionHas('error');
        $this->assertSame('aktif', $super->fresh()->status);
    }

    public function test_super_admin_tetap_bisa_mengelola_staf(): void
    {
        $this->actingAs($this->super());
        $hr = User::where('email', 'rahmawati@jhonlin.test')->firstOrFail();

        $this->patch("/admin/pengguna-admin/{$hr->id}", ['name' => $hr->name, 'email' => $hr->email, 'peran_id' => $this->idPeran('HR Viewer'), 'status' => 'nonaktif'])
            ->assertSessionHasNoErrors();
        $hr->refresh();
        $this->assertSame(['HR Viewer', 'nonaktif'], [$hr->peran->nama_peran, $hr->status]);
    }
}
