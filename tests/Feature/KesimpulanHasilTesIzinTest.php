<?php

namespace Tests\Feature;

use App\Models\PesertaSesiTes;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/** Kesimpulan & rekomendasi HR hanya diisi pemegang izin hasil_tes.review; HR Viewer hanya melihat. */
class KesimpulanHasilTesIzinTest extends TestCase
{
    use DatabaseTransactions;

    private function peran(string $nama): User
    {
        return User::whereHas('peran', fn ($q) => $q->where('nama_peran', $nama))->where('status', 'aktif')->firstOrFail();
    }

    public function test_hr_viewer_hanya_melihat_admin_hr_bisa_mengisi(): void
    {
        $p = PesertaSesiTes::where('status_pengerjaan', 'Selesai')->firstOrFail();
        $p->update(['rekomendasi_hr' => 'dipertimbangkan', 'catatan_hr' => 'Catatan awal']);
        $url = "/admin/hasil-tes/{$p->sesi_tes_id}/{$p->user_id}";

        $this->actingAs($this->peran('HR Viewer'));
        $this->get($url)->assertOk()->assertSee('Catatan awal')->assertSee('Dipertimbangkan')->assertDontSee('Simpan kesimpulan');
        $this->post("{$url}/catatan", ['rekomendasi_hr' => 'disarankan', 'catatan_hr' => 'diubah viewer'])->assertForbidden();
        $this->assertSame('dipertimbangkan', $p->fresh()->rekomendasi_hr);

        $this->actingAs($this->peran('Admin HR'));
        $this->get($url)->assertOk()->assertSee('Simpan kesimpulan');
        $this->post("{$url}/catatan", ['rekomendasi_hr' => 'disarankan', 'catatan_hr' => 'Lanjut wawancara'])->assertRedirect();
        $this->assertSame('disarankan', $p->fresh()->rekomendasi_hr);
    }
}
