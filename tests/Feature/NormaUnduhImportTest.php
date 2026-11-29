<?php

namespace Tests\Feature;

use App\Models\AlatTes;
use App\Models\NormaKonversi;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class NormaUnduhImportTest extends TestCase
{
    use DatabaseTransactions;

    private function isiNorma(int $alatId): array
    {
        return NormaKonversi::where('alat_tes_id', $alatId)->orderBy('id')->get()
            ->map(fn ($n) => [$n->dimensi_id, $n->kelompok_segmen, $n->tahap, (float) $n->skor_mentah_min, (float) $n->skor_mentah_max, (float) $n->skor_hasil])
            ->sort()->values()->all();
    }

    public function test_norma_diunduh_lalu_diimport_ulang_tetap_sama_termasuk_format_excel_indonesia(): void
    {
        $this->actingAs(User::where('email', 'superadmin@psikotes-hr.test')->firstOrFail());
        $krp = AlatTes::where('kode', 'KRP')->firstOrFail();
        $asli = $this->isiNorma($krp->id);
        $this->assertNotEmpty($asli);

        $this->get("/admin/alat-tes/{$krp->id}/norma")->assertOk()->assertSee('Norma berasal dari buku manual tes')->assertSee('Unduh CSV');
        $csv = $this->get("/admin/alat-tes/{$krp->id}/norma/unduh")->assertOk()->streamedContent();
        $this->assertStringStartsWith("sep=,\ndimensi_kode,kelompok_segmen,tahap", $csv);

        // Import ulang file unduhan apa adanya, mengganti norma lama
        $this->post("/admin/alat-tes/{$krp->id}/norma", ['file_csv' => UploadedFile::fake()->createWithContent('norma.csv', $csv), 'hapus_lama' => 1])
            ->assertSessionHasNoErrors();
        $this->assertSame($asli, $this->isiNorma($krp->id));

        // Disimpan ulang dari Excel setelan Indonesia: BOM, pemisah ";", desimal koma
        $excel = "\xEF\xBB\xBF" . collect(explode("\n", trim($csv)))->slice(1)
            ->map(fn ($b) => implode(';', array_map(fn ($v) => str_replace('.', ',', $v), str_getcsv($b))))->implode("\r\n");
        $this->post("/admin/alat-tes/{$krp->id}/norma", ['file_csv' => UploadedFile::fake()->createWithContent('norma.csv', $excel), 'hapus_lama' => 1])
            ->assertSessionHasNoErrors();
        $this->assertSame($asli, $this->isiNorma($krp->id));
    }
}
