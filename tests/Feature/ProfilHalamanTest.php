<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfilHalamanTest extends TestCase
{
    use DatabaseTransactions;

    public function test_foto_profil_diperkecil_jadi_webp_dan_foto_lama_dihapus(): void
    {
        Storage::fake('public');
        $kandidat = User::where('tipe_akun', 'kandidat')->firstOrFail();
        Storage::disk('public')->put('foto-profil/lama.png', 'x');
        $kandidat->forceFill(['foto_profil' => 'foto-profil/lama.png'])->save();

        $this->actingAs($kandidat)->post('/profil/foto', ['foto_profil' => UploadedFile::fake()->image('kamera.png', 1600, 1200)])
            ->assertRedirect('/profil')->assertSessionHas('sukses');

        $baru = $kandidat->fresh()->foto_profil;
        $this->assertStringEndsWith('.webp', $baru);
        Storage::disk('public')->assertExists($baru);
        Storage::disk('public')->assertMissing('foto-profil/lama.png');
        [$w, $h, $tipe] = getimagesizefromstring(Storage::disk('public')->get($baru));
        $this->assertSame([400, 300, IMAGETYPE_WEBP], [$w, $h, $tipe]);
    }

    public function test_kandidat_lihat_data_diri_dan_bisa_ubah_no_hp(): void
    {
        $kandidat = User::where('tipe_akun', 'kandidat')->whereHas('profilKandidat.posisi')->with('profilKandidat.posisi')->firstOrFail();

        $this->actingAs($kandidat)->get('/profil')->assertOk()
            ->assertSee('Portal Peserta')
            ->assertSeeInOrder(['Data Diri', 'NIK KTP', $kandidat->profilKandidat->posisi->nama_posisi, 'name="no_hp"', 'Ubah Password'], false);

        $this->actingAs($kandidat)->put('/profil', ['no_hp' => '081234567890', 'tanggal_lahir' => '2000-01-31'])
            ->assertRedirect('/profil')->assertSessionHas('sukses');
        $this->assertSame('081234567890', $kandidat->profilKandidat->fresh()->no_hp);

        $this->actingAs($kandidat)->put('/profil', ['no_hp' => '0812', 'tanggal_lahir' => now()->addDay()->toDateString()])
            ->assertSessionHasErrors('tanggal_lahir');
    }

    public function test_karyawan_lihat_departemen_dan_peringatan_password_sementara(): void
    {
        $karyawan = User::where('tipe_akun', 'karyawan')->whereHas('dataKaryawan.departemen')->with('dataKaryawan.departemen')->firstOrFail();
        $karyawan->update(['must_change_password' => true]);

        $this->actingAs($karyawan)->get('/profil')->assertOk()
            ->assertSee('password sementara')
            ->assertSee('ID karyawan')
            ->assertSee($karyawan->dataKaryawan->departemen->nama_departemen);
    }

    public function test_admin_tidak_diberi_form_data_diri_yang_tidak_tersimpan(): void
    {
        $admin = User::where('email', 'superadmin@psikotes-hr.test')->firstOrFail();

        $this->actingAs($admin)->get('/profil')->assertOk()
            ->assertSee('Panel Admin')
            ->assertDontSee('name="no_hp"', false)
            ->assertSee('Ubah Password');

        $this->actingAs($admin)->put('/profil', ['no_hp' => '0812'])
            ->assertRedirect('/profil')->assertSessionHas('error')->assertSessionMissing('sukses');
    }
}
