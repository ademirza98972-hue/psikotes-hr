<?php
namespace Tests\Feature;
use App\Models\PesertaSesiTes;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;
/** Laporan cetak/PDF untuk pembaca HR: tanpa istilah internal (file patokan, norma, rumus, subtes, RW/SW). */
class LaporanTanpaIstilahInternalTest extends TestCase
{
    use DatabaseTransactions;

    public function test_laporan_tanpa_istilah_internal(): void
    {
        $this->actingAs(User::where('email', 'superadmin@psikotes-hr.test')->firstOrFail());
        $terlarang = ['.xls', 'Patokan', 'Norma pendidikan', 'norma usia', 'kelompok norma', 'Subtes', 'regresi', 'Rumus', 'RW', 'SW ', 'Sofware', 'Satzerg', 'Mixed', 'Jumlah Dimensi', 'Durasi Aktual', 'Mentally', 'Panker', 'Janker', 'Tianker', 'Hanker', 'Sum of', 'Kolom ke-'];
        // Satu peserta selesai dari tiap sesi (mencakup IST, EPPS, PAPI, Kraepelin)
        $peserta = PesertaSesiTes::where('status_pengerjaan', 'Selesai')->get()->unique('sesi_tes_id');
        $this->assertGreaterThanOrEqual(3, $peserta->count());
        foreach ($peserta as $p) {
            $url = "/admin/hasil-tes/{$p->sesi_tes_id}/{$p->user_id}";
            $html = $this->get($url . '/print')->assertOk()->getContent();
            $teks = strip_tags(preg_replace('#<(script|style)[^>]*>.*?</\1>#s', '', $html));
            foreach ($terlarang as $kata) { $this->assertStringNotContainsString($kata, $teks, "$url: $kata"); }
            $this->get($url . '/pdf')->assertOk();
        }

        // layar detail admin tetap menampilkan info norma & peringatan
        $krp = PesertaSesiTes::where('status_pengerjaan', 'Selesai')->whereHas('alatTes', fn ($q) => $q->where('kode', 'KRP'))->with('user')->firstOrFail();
        ($krp->user->dataKaryawan ?? $krp->user->profilKandidat)->update(['pendidikan_terakhir' => '']);
        $this->get("/admin/hasil-tes/{$krp->sesi_tes_id}/{$krp->user_id}")->assertOk()->assertSee('Perlu dilengkapi')->assertSee('kelompok sarjana');

        // Peserta IST berusia 20 tahun saat tes → norma usia muda
        $muda = PesertaSesiTes::where('status_pengerjaan', 'Selesai')->whereHas('alatTes', fn ($q) => $q->where('kode', 'IST'))
            ->whereHas('user.profilKandidat', fn ($q) => $q->where('tanggal_lahir', '>', now()->subYears(21)))->firstOrFail();
        $this->get("/admin/hasil-tes/{$muda->sesi_tes_id}/{$muda->user_id}")->assertOk()->assertSee('Melengkapi Kalimat')->assertSee('kelompok usia 19–20');
    }
}
