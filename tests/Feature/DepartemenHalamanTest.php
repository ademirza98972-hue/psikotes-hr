<?php

namespace Tests\Feature;

use App\Models\DataKaryawan;
use App\Models\Departemen;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class DepartemenHalamanTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::where('email', 'superadmin@psikotes-hr.test')->firstOrFail());
    }

    public function test_index_render_dengan_jumlah_posisi_dan_karyawan(): void
    {
        $daftar = $this->get('/admin/departemen?per_page=100')->assertOk()->viewData('departemen');
        $d = $daftar->firstWhere('posisi_count', '>', 0);

        $this->assertSame($d->posisi()->count(), $d->posisi_count);
        $this->assertSame(DataKaryawan::where('departemen_id', $d->id)->count(), $d->data_karyawan_count);
    }

    public function test_ganti_nama_ke_nama_departemen_terhapus_ditolak_validasi_bukan_500(): void
    {
        $terhapus = Departemen::create(['nama_departemen' => 'Dept Terhapus Uji']);
        $terhapus->delete();
        $d = Departemen::create(['nama_departemen' => 'Dept Aktif Uji']);

        $this->from('/admin/departemen')->patch("/admin/departemen/{$d->id}", ['nama_departemen' => 'Dept Terhapus Uji'])
            ->assertSessionHasErrors('nama_departemen');
        $this->patch("/admin/departemen/{$d->id}", ['nama_departemen' => 'Dept Aktif Uji'])->assertSessionHasNoErrors();
    }

    public function test_departemen_yang_masih_dipakai_karyawan_tidak_bisa_dihapus(): void
    {
        $d = Departemen::create(['nama_departemen' => 'Dept Berkaryawan Uji']);
        DataKaryawan::query()->limit(1)->update(['departemen_id' => $d->id]);

        $this->delete("/admin/departemen/{$d->id}")->assertSessionHas('error');
        $this->assertNotSoftDeleted($d);

        $kosong = Departemen::create(['nama_departemen' => 'Dept Kosong Uji']);
        $this->delete("/admin/departemen/{$kosong->id}")->assertRedirect();
        $this->assertSoftDeleted($kosong);
    }
}
