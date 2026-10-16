<?php

namespace Tests\Feature;

use App\Models\PesertaSesiTes;
use App\Models\SesiTes;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class HasilTesHalamanTest extends TestCase
{
    use DatabaseTransactions;

    private function admin(): User
    {
        return User::where('email', 'superadmin@psikotes-hr.test')->firstOrFail();
    }

    public function test_index_per_sesi_hanya_memuat_peserta_sesi_terpilih(): void
    {
        $this->actingAs($this->admin());

        foreach (SesiTes::all() as $sesi) {
            $peserta = $this->get("/admin/hasil-tes?sesi={$sesi->id}")->assertOk()->viewData('peserta');
            $this->assertSame(
                PesertaSesiTes::where('sesi_tes_id', $sesi->id)->whereHas('user')->pluck('id')->sort()->values()->all(),
                $peserta->pluck('id')->sort()->values()->all(),
                "sesi {$sesi->id}"
            );
        }
    }

    public function test_index_per_peserta_dikelompokkan_per_akun(): void
    {
        $this->actingAs($this->admin());

        $per = $this->get('/admin/hasil-tes?tab=peserta')->assertOk()->viewData('perPeserta');
        $this->assertSame($per->count(), $per->pluck('user.id')->unique()->count());
        $this->assertSame(
            PesertaSesiTes::whereHas('user')->whereHas('sesiTes')->count(),
            $per->sum(fn ($x) => $x['sesi']->count())
        );

        $nama = $per->first()['user']->name;
        $cari = $this->get('/admin/hasil-tes?tab=peserta&cari=' . urlencode($nama))->viewData('perPeserta');
        $this->assertTrue($cari->every(fn ($x) => str_contains(strtolower($x['user']->name . $x['user']->email), strtolower($nama))));
    }

    public function test_detail_semua_peserta_selesai_render_dan_bukan_peserta_404(): void
    {
        $this->actingAs($this->admin());

        foreach (PesertaSesiTes::where('status_pengerjaan', 'Selesai')->whereHas('user')->whereHas('sesiTes')->get() as $p) {
            $this->get("/admin/hasil-tes/{$p->sesi_tes_id}/{$p->user_id}")->assertOk();
        }

        $p = PesertaSesiTes::firstOrFail();
        $bukan = User::whereNotIn('id', PesertaSesiTes::where('sesi_tes_id', $p->sesi_tes_id)->select('user_id'))->firstOrFail();
        $this->get("/admin/hasil-tes/{$p->sesi_tes_id}/{$bukan->id}")->assertNotFound();
        $this->post("/admin/hasil-tes/{$p->sesi_tes_id}/{$bukan->id}/catatan", ['catatan_hr' => 'x'])->assertNotFound();
    }

    public function test_simpan_catatan(): void
    {
        $this->actingAs($this->admin());
        $p = PesertaSesiTes::where('status_pengerjaan', 'Selesai')->firstOrFail();

        $this->post("/admin/hasil-tes/{$p->sesi_tes_id}/{$p->user_id}/catatan", ['catatan_hr' => 'Disarankan lanjut wawancara.'])
            ->assertRedirect(route('admin.hasil-tes.detail', [$p->sesi_tes_id, $p->user_id]));
        $this->assertSame('Disarankan lanjut wawancara.', $p->fresh()->catatan_hr);
    }
}
