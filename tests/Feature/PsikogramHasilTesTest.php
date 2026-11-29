<?php

namespace Tests\Feature;

use App\Models\DimensiAlatTes;
use App\Models\HasilSkorPeserta;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PsikogramHasilTesTest extends TestCase
{
    use DatabaseTransactions;

    private function admin(): User
    {
        return User::where('email', 'superadmin@psikotes-hr.test')->firstOrFail();
    }

    /** [sesi, user] peserta selesai yang mengerjakan alat tes $kode. */
    private function peserta(string $kode): array
    {
        $p = \App\Models\PesertaSesiTes::where('status_pengerjaan', 'Selesai')
            ->whereHas('alatTes', fn ($q) => $q->where('kode', $kode))->orderBy('id')->firstOrFail();

        return [$p->sesi_tes_id, $p->user_id];
    }

    /** Pasang semua dimensi alat $kode yang diskor peserta ke satu bidang laporan. */
    private function pasangBidang(string $kode, int $sesi, int $user, string $bidang): \Illuminate\Support\Collection
    {
        $bidangId = DB::table('bidang_laporan')->insertGetId(['nama' => $bidang, 'urutan' => 1]);
        $dimensiIds = HasilSkorPeserta::where(['sesi_tes_id' => $sesi, 'user_id' => $user])
            ->whereHas('dimensi.alatTes', fn ($q) => $q->where('kode', $kode))
            ->pluck('dimensi_id')->unique();
        $this->assertNotEmpty($dimensiIds, "skor {$kode} {$sesi}/{$user}");
        DB::table('dimensi_bidang_laporan')->insert(
            $dimensiIds->map(fn ($id) => ['dimensi_id' => $id, 'bidang_laporan_id' => $bidangId])->all()
        );

        return $dimensiIds;
    }

    public function test_psikogram_tampil_bila_dimensi_punya_bidang_laporan(): void
    {
        $this->actingAs($this->admin());
        // Kraepelin: level norma macro Kurang sekali/Kurang/Sedang/Baik/Baik sekali
        [$sesi, $user] = $this->peserta('KRP');
        $dimensiIds = $this->pasangBidang('KRP', $sesi, $user, 'Sikap Kerja');

        $res = $this->get("/admin/hasil-tes/{$sesi}/{$user}")->assertOk();
        $aspek = collect($res->viewData('psikogram')['Sikap Kerja']);
        $this->assertCount($dimensiIds->count(), $aspek);
        // Kategori = level hasil skoring (Kurang sekali → R, Sedang → C)
        $singkat = ['Kurang sekali' => 'R', 'Kurang' => 'K', 'Sedang' => 'C', 'Baik' => 'B', 'Baik sekali' => 'BS'];
        $harapan = HasilSkorPeserta::with(['dimensi', 'level'])->where(['sesi_tes_id' => $sesi, 'user_id' => $user])->whereIn('dimensi_id', $dimensiIds)->get()
            ->mapWithKeys(fn ($h) => [$h->dimensi->nama_dimensi => $singkat[$h->level->label]])->sort()->all();
        $this->assertSame($harapan, $aspek->pluck('kategori_hasil', 'nama_dimensi')->sort()->all());
        $res->assertSee('Psikogram')->assertSee(DimensiAlatTes::find($dimensiIds->first())->nama_dimensi);
        $this->get("/admin/hasil-tes/{$sesi}/{$user}/print")->assertOk()->assertSee(DimensiAlatTes::find($dimensiIds->first())->nama_dimensi);
    }

    public function test_dimensi_tanpa_level_rkcb_tidak_dikarang_kategorinya(): void
    {
        $this->actingAs($this->admin());
        // EPPS: level Sangat Rendah…Sangat Tinggi, bukan R/K/C/B/BS
        [$sesi, $user] = $this->peserta('EPPS');
        $this->pasangBidang('EPPS', $sesi, $user, 'Kepribadian');

        $this->assertSame([], $this->get("/admin/hasil-tes/{$sesi}/{$user}")->assertOk()->viewData('psikogram')['Kepribadian']);
    }

    public function test_psikogram_kosong_tanpa_bidang_laporan(): void
    {
        $this->actingAs($this->admin());
        DB::table('dimensi_bidang_laporan')->delete();
        [$sesi, $user] = $this->peserta('KRP');

        $psikogram = $this->get("/admin/hasil-tes/{$sesi}/{$user}")->assertOk()->viewData('psikogram');
        $this->assertSame([], array_merge(...array_values($psikogram)));
    }
}
