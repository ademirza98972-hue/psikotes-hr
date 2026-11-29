<?php
namespace Tests\Feature;
use App\Models\User;
use Tests\TestCase;
/** Laporan cetak/PDF untuk pembaca HR: tanpa istilah internal (file patokan, norma, rumus, subtes, RW/SW). */
class LaporanTanpaIstilahInternalTest extends TestCase
{
    public function test_laporan_tanpa_istilah_internal(): void
    {
        $this->actingAs(User::where('email', 'superadmin@psikotes-hr.test')->firstOrFail());
        $terlarang = ['.xls', 'Patokan', 'Norma pendidikan', 'norma usia', 'kelompok norma', 'Subtes', 'regresi', 'Rumus', 'RW', 'SW ', 'Sofware', 'Satzerg', 'Mixed', 'Jumlah Dimensi', 'Durasi Aktual', 'Mentally', 'Panker', 'Janker', 'Tianker', 'Hanker', 'Sum of', 'Kolom ke-'];
        foreach (['/admin/hasil-tes/69/7', '/admin/hasil-tes/1/11', '/admin/hasil-tes/2/8', '/admin/hasil-tes/11/31'] as $url) {
            $html = $this->get($url . '/print')->assertOk()->getContent();
            $teks = strip_tags(preg_replace('#<(script|style)[^>]*>.*?</\1>#s', '', $html));
            foreach ($terlarang as $kata) { $this->assertStringNotContainsString($kata, $teks, "$url: $kata"); }
            $this->get($url . '/pdf')->assertOk();
        }
        // layar detail admin tetap menampilkan info norma & peringatan
        $this->get('/admin/hasil-tes/11/31')->assertOk()->assertSee('Perlu dilengkapi')->assertSee('kelompok sarjana');
        $this->get('/admin/hasil-tes/1/11')->assertOk()->assertSee('Melengkapi Kalimat')->assertSee('kelompok usia 19–20');
    }
}
