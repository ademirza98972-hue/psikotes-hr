<?php

namespace Tests\Feature;

use App\Imports\DataKaryawanImport;
use App\Models\DataKaryawan;
use App\Models\Peran;
use App\Models\Posisi;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Indeks users.email, users.id_karyawan & data_karyawan.nik_karyawan berlaku global
 * (termasuk baris di Data Terhapus). Nilai milik akun terhapus harus ditolak validasi, bukan 500.
 */
class UnikTermasukDataTerhapusTest extends TestCase
{
    use DatabaseTransactions;

    private function admin(): User
    {
        return User::where('email', 'superadmin@psikotes-hr.test')->firstOrFail();
    }

    private function karyawanTerhapus(): DataKaryawan
    {
        $posisi = Posisi::firstOrFail();
        $user = User::create(['name' => 'Terhapus', 'email' => 'terhapus@uji.test', 'id_karyawan' => 'UJI-HAPUS-1',
            'password' => Hash::make('rahasia123'), 'tipe_akun' => 'karyawan',
            'peran_id' => Peran::where('nama_peran', 'Karyawan')->value('id'), 'status' => 'aktif']);
        $data = DataKaryawan::create(['nik_karyawan' => 'NIK-HAPUS-1', 'jenis_kelamin' => 'L',
            'departemen_id' => $posisi->departemen_id, 'posisi_id' => $posisi->id, 'user_id' => $user->id]);
        $user->delete();
        $data->delete();

        return $data;
    }

    private function isianKandidat(string $email): array
    {
        $posisi = Posisi::firstOrFail();

        return ['nama_kandidat' => 'Uji', 'name' => 'Uji', 'email' => $email, 'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123', 'no_hp' => '0812', 'jenis_kelamin' => 'L', 'tipe_akun' => 'kandidat',
            'pendidikan_terakhir' => 'S1', 'nik_kandidat' => '1234567890123456',
            'departemen' => $posisi->departemen_id, 'posisi_dilamar' => $posisi->id];
    }

    private function isianKaryawan(array $ganti): array
    {
        $posisi = Posisi::firstOrFail();

        return array_merge(['nama_karyawan' => 'Uji', 'id_karyawan' => 'UJI-BARU-1', 'nik_karyawan' => 'NIK-BARU-1',
            'jenis_kelamin' => 'L', 'tanggal_lahir' => '2000-01-01',
            'email' => '', 'departemen_id' => $posisi->departemen_id, 'posisi_id' => $posisi->id], $ganti);
    }

    public function test_registrasi_publik_dengan_email_terhapus_ditolak_validasi(): void
    {
        $this->karyawanTerhapus();

        $this->from('/daftar')->post('/daftar', $this->isianKandidat('terhapus@uji.test'))
            ->assertRedirect('/daftar')->assertSessionHasErrors('email');
    }

    public function test_tambah_dan_ubah_kandidat_dengan_email_terhapus_atau_milik_karyawan_ditolak(): void
    {
        $this->karyawanTerhapus();
        $this->actingAs($this->admin());
        $emailKaryawan = User::where('tipe_akun', 'karyawan')->whereNotNull('email')->value('email');

        foreach (['terhapus@uji.test', $emailKaryawan] as $email) {
            $this->from('/admin/data-kandidat')->post('/admin/data-kandidat', $this->isianKandidat($email))
                ->assertSessionHasErrors('email');
        }

        $kandidat = User::where('tipe_akun', 'kandidat')->firstOrFail();
        $this->from('/admin/data-kandidat')->patch("/admin/data-kandidat/{$kandidat->id}", $this->isianKandidat('terhapus@uji.test'))
            ->assertSessionHasErrors('email');
    }

    public function test_tambah_karyawan_dengan_id_nik_email_terhapus_ditolak(): void
    {
        $this->karyawanTerhapus();
        $this->actingAs($this->admin());

        foreach (['id_karyawan' => 'UJI-HAPUS-1', 'nik_karyawan' => 'NIK-HAPUS-1', 'email' => 'terhapus@uji.test'] as $kolom => $nilai) {
            $this->from('/admin/akun-karyawan')->post('/admin/akun-karyawan', $this->isianKaryawan([$kolom => $nilai]))
                ->assertSessionHasErrors($kolom);
        }
    }

    public function test_ubah_karyawan_dengan_id_nik_email_bentrok_ditolak(): void
    {
        $this->karyawanTerhapus();
        $this->actingAs($this->admin());
        $ada = DataKaryawan::with('user')->whereHas('user')->firstOrFail();
        $emailLain = User::where('id', '!=', $ada->user_id)->whereNotNull('email')->value('email');

        foreach (['id_karyawan' => 'UJI-HAPUS-1', 'nik_karyawan' => 'NIK-HAPUS-1', 'email' => $emailLain] as $kolom => $nilai) {
            $this->from('/admin/akun-karyawan')->patch("/admin/akun-karyawan/{$ada->id}", $this->isianKaryawan([$kolom => $nilai]))
                ->assertSessionHasErrors($kolom);
        }
    }

    public function test_import_excel_melewati_baris_yang_bentrok_tanpa_crash(): void
    {
        $this->karyawanTerhapus();
        $posisi = Posisi::with('departemen')->firstOrFail();
        $baris = fn (string $id, string $nik) => ['id_karyawan' => $id, 'nik' => $nik, 'nama_karyawan' => 'Impor',
            'departemen' => $posisi->departemen->nama_departemen, 'jabatan' => $posisi->nama_posisi, 'jenis_kelamin' => 'L'];

        $import = new DataKaryawanImport();
        $import->collection(collect([
            $baris('UJI-IMPOR-1', 'NIK-HAPUS-1'),   // NIK milik karyawan terhapus
            $baris('UJI-HAPUS-1', 'NIK-IMPOR-1'),   // ID milik akun terhapus
            $baris('UJI-IMPOR-2', 'NIK-IMPOR-2'),   // valid
        ]));

        $this->assertSame(1, $import->berhasil);
        $this->assertSame(['NIK-HAPUS-1', 'NIK-IMPOR-1'], $import->duplikat);
        $this->assertTrue(User::where('id_karyawan', 'UJI-IMPOR-2')->exists());
    }
}
