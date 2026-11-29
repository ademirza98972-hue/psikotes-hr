<?php

namespace Tests\Feature;

use App\Models\PesertaSesiTes;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Cek cepat sebelum demo: semua halaman terbuka tanpa error untuk tiap peran, termasuk semua laporan hasil tes. */
class SmokeSemuaHalamanTest extends TestCase
{
    use DatabaseTransactions;

    private function halamanAdmin(): array
    {
        $alat = DB::table('alat_tes')->whereNull('deleted_at')->pluck('id');
        $soal = DB::table('soal')->whereNull('deleted_at')->whereIn('alat_tes_id', $alat)->groupBy('alat_tes_id')->selectRaw('min(id) id')->pluck('id');
        $urls = ['/admin/dashboard', '/admin/aktivitas', '/admin/akun-karyawan', '/admin/akun-karyawan/template', '/admin/alat-tes', '/admin/bank-soal',
            '/admin/data-kandidat', '/admin/data-terhapus', '/admin/departemen', '/admin/hasil-tes', '/admin/hasil-tes?tab=peserta', '/admin/hasil-tes?tab=peserta&cari=a',
            '/admin/pengguna-admin', '/admin/penjadwalan-tes', '/admin/peran', '/admin/posisi', '/profil'];
        foreach ($alat as $id) {
            array_push($urls, "/admin/alat-tes/{$id}/dimensi", "/admin/alat-tes/{$id}/norma", "/admin/bank-soal?alat_tes_id={$id}", "/admin/bank-soal/tambah/{$id}");
        }
        foreach ($soal as $id) {
            $urls[] = "/admin/bank-soal/{$id}/edit";
        }
        foreach (DB::table('sesi_tes')->whereNull('deleted_at')->pluck('id') as $id) {
            array_push($urls, "/admin/penjadwalan-tes/{$id}", "/admin/hasil-tes?sesi={$id}");
        }

        return $urls;
    }

    public function test_super_admin_semua_halaman_dan_laporan_terbuka(): void
    {
        $this->actingAs(User::where('email', 'superadmin@psikotes-hr.test')->firstOrFail());
        foreach ($this->halamanAdmin() as $url) {
            $this->assertSame(200, $this->get($url)->getStatusCode(), $url);
        }

        foreach (PesertaSesiTes::all() as $p) {
            $url = "/admin/hasil-tes/{$p->sesi_tes_id}/{$p->user_id}";
            $this->assertSame(200, $this->get($url)->getStatusCode(), $url);
            if ($p->status_pengerjaan === 'Selesai') {
                $this->assertSame(200, $this->get("{$url}/print")->getStatusCode(), "{$url}/print");
                $this->get("{$url}/pdf")->assertOk()->assertHeader('content-type', 'application/pdf');
            }
        }
    }

    public function test_admin_hr_dan_hr_viewer_tidak_pernah_error(): void
    {
        foreach (['Admin HR', 'HR Viewer'] as $peran) {
            $this->actingAs(User::whereHas('peran', fn ($q) => $q->where('nama_peran', $peran))->where('status', 'aktif')->firstOrFail());
            foreach ($this->halamanAdmin() as $url) {
                $status = $this->get($url)->getStatusCode();
                $this->assertContains($status, [200, 302, 403], "{$peran} {$url}: {$status}");
            }
            $this->get('/admin/hasil-tes')->assertOk();
            $p = PesertaSesiTes::where('status_pengerjaan', 'Selesai')->firstOrFail();
            $this->get("/admin/hasil-tes/{$p->sesi_tes_id}/{$p->user_id}")->assertOk();
        }
    }

    public function test_halaman_peserta_terbuka(): void
    {
        $belum = PesertaSesiTes::where('status_pengerjaan', 'Belum Mengerjakan')
            ->whereHas('sesiTes', fn ($q) => $q->where('status', 'Aktif'))->with('user')->firstOrFail();
        $selesai = PesertaSesiTes::where('status_pengerjaan', 'Selesai')->with('user')->firstOrFail();

        // Kandidat demo login dengan email + password demo
        $this->post('/login', ['identifier' => $belum->user->email, 'password' => \Database\Seeders\DataDemoSeeder::PASSWORD])
            ->assertRedirect(route('peserta.dashboard'));
        auth()->logout();

        foreach ([$belum->user, $selesai->user] as $user) {
            $this->actingAs($user);
            foreach (['/peserta/dashboard', '/peserta/panduan', '/profil'] as $url) {
                $this->assertSame(200, $this->get($url)->getStatusCode(), "{$user->name} {$url}");
            }
        }
        $this->actingAs($belum->user)->get("/peserta/tes/{$belum->sesi_tes_id}/instruksi")->assertOk();
        // Peserta tidak boleh membuka panel admin; halaman error berbahasa Indonesia
        $this->get('/admin/dashboard')->assertStatus(403)->assertSee('Akses ditolak');
        $this->get('/halaman-tidak-ada')->assertNotFound()->assertSee('Halaman tidak ditemukan');
    }
}
