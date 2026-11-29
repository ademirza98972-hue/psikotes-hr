<?php

namespace Tests\Feature;

use App\Models\AlatTes;
use App\Models\HasilSkorPeserta;
use App\Models\JawabanPeserta;
use App\Models\PesertaAlatTes;
use App\Models\PesertaSesiTes;
use App\Models\SesiTes;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Robot peserta: mengerjakan tes lewat HTTP seperti peserta asli, untuk peserta yang
 * ditugaskan alat tes berbeda-beda dalam satu sesi (hanya A, A + B, dst.).
 */
class AlurPengerjaanKombinasiTest extends TestCase
{
    use DatabaseTransactions;

    /** Sesi aktif hari ini + peserta baru dengan alat tes $kode (urutan = urutan pengerjaan). */
    private function siapkan(array $kode): array
    {
        $alat = AlatTes::whereIn('kode', $kode)->get()->keyBy('kode');
        $sesi = SesiTes::create(['nama_sesi' => 'Uji Alur ' . implode('+', $kode), 'tanggal_mulai' => now()->subDay(), 'tanggal_selesai' => now()->addDay(),
            'status' => 'Aktif', 'jumlah_peserta' => 1, 'jumlah_selesai' => 0]);
        $sesi->alatTes()->sync($alat->pluck('id'));

        $user = User::forceCreate(['name' => 'Peserta Uji Alur', 'email' => 'alur' . uniqid() . '@uji.test', 'password' => Hash::make('rahasia123'),
            'tipe_akun' => 'kandidat', 'peran_id' => \App\Models\Peran::where('nama_peran', 'Kandidat')->value('id'), 'status' => 'aktif']);
        $user->profilKandidat()->create(['no_hp' => '0812', 'jenis_kelamin' => 'L', 'pendidikan_terakhir' => 'S1', 'tanggal_lahir' => '1998-01-01',
            'nik_kandidat' => substr(str_pad((string) random_int(1, PHP_INT_MAX), 16, '7'), 0, 16)]);

        $peserta = PesertaSesiTes::create(['user_id' => $user->id, 'sesi_tes_id' => $sesi->id, 'status_pengerjaan' => 'Belum Mengerjakan']);
        foreach ($kode as $k) {
            PesertaAlatTes::create(['peserta_sesi_tes_id' => $peserta->id, 'alat_tes_id' => $alat[$k]->id]);
        }

        return [$sesi->id, $user, $peserta];
    }

    /**
     * Ikuti alur sampai halaman selesai (atau $berhenti mengembalikan true). Setiap halaman
     * dijawab seperti peserta: panduan → mulai, soal → pilih/isi jawaban, Kraepelin → isi kolom.
     */
    private function kerjakan(int $sesiId, ?callable $berhenti = null): string
    {
        $url = "/peserta/tes/{$sesiId}";
        for ($i = 0; $i < 2000; $i++) {
            $res = $this->get($url);
            if ($res->isRedirect()) {
                $url = $res->headers->get('Location');
                continue;
            }
            $this->assertSame(200, $res->getStatusCode(), "Halaman {$url} gagal dibuka");
            $path = parse_url($url, PHP_URL_PATH);
            if ($berhenti && $berhenti($path, $res)) {
                return $path;
            }

            $post = match (true) {
                str_ends_with($path, '/selesai') => null,
                (bool) preg_match('#/panduan-(epps|papi|kraepelin)$#', $path) => [$path . '/mulai', []],
                (bool) preg_match('#/panduan-ist/\w+$#', $path) => [$path . '/mulai', []],
                str_ends_with($path, '/hafalan-me') => ["/peserta/tes/{$sesiId}/hafalan-me-selesai", []],
                str_ends_with($path, '/kraepelin') => ["/peserta/tes/{$sesiId}/kraepelin", $this->isiKolom($res)],
                default => ["/peserta/tes/{$sesiId}/jawab", $this->isiSoal($res)],
            };
            if ($post === null) {
                return $path;
            }
            $kirim = $this->post($post[0], $post[1]);
            $this->assertTrue($kirim->isRedirect(), "POST {$post[0]} tidak mengalihkan (status {$kirim->getStatusCode()})");
            $url = $kirim->headers->get('Location');
        }
        $this->fail('Alur tidak pernah selesai (berputar-putar).');
    }

    private function isiSoal($res): array
    {
        $soal = $res->viewData('soal_data');
        if (in_array($soal['tipe_format'], ['isian_teks', 'isian_angka'], true)) {
            return ['soal_id' => $soal['id'], 'jawaban_teks' => '1'];
        }

        return ['soal_id' => $soal['id'], 'opsi_id' => $soal['opsi'][0]['id']];
    }

    private function isiKolom($res): array
    {
        $angka = $res->viewData('angka');
        $jawaban = [];
        for ($i = 0; $i < count($angka) - 1; $i++) {
            $jawaban[$i] = ($angka[$i] + $angka[$i + 1]) % 10;
        }

        return ['alat_tes_id' => $res->viewData('alatTesId'), 'kolom_ke' => $res->viewData('kolomAktif')['nomor'], 'jawaban' => $jawaban];
    }

    private function cekHasil(int $sesiId, User $user, array $kode): void
    {
        $this->assertSame('Selesai', PesertaSesiTes::where(['sesi_tes_id' => $sesiId, 'user_id' => $user->id])->value('status_pengerjaan'));
        foreach (AlatTes::whereIn('kode', ['IST', 'EPPS', 'PAP', 'KRP'])->get() as $a) {
            $ada = HasilSkorPeserta::where(['sesi_tes_id' => $sesiId, 'user_id' => $user->id, 'alat_tes_id' => $a->id])->exists();
            $this->assertSame(in_array($a->kode, $kode, true), $ada, "Skor {$a->kode} " . ($ada ? 'muncul padahal tidak ditugaskan' : 'tidak ada'));
            if (! in_array($a->kode, $kode, true)) {
                continue;
            }
            // Benar-benar dikerjakan, bukan hanya diskor kosong
            $dikerjakan = $a->kode === 'KRP'
                ? \App\Models\HasilKolomGrid::where(['sesi_tes_id' => $sesiId, 'user_id' => $user->id, 'alat_tes_id' => $a->id])->count()
                : JawabanPeserta::where(['sesi_tes_id' => $sesiId, 'user_id' => $user->id])->whereHas('soal', fn ($q) => $q->where('alat_tes_id', $a->id))->count();
            $this->assertSame($a->soal()->count(), $dikerjakan, "{$a->kode} tidak dikerjakan sampai selesai");
        }
    }

    public static function kombinasi(): array
    {
        return [
            'PAPI saja' => [['PAP']],
            'Kraepelin saja' => [['KRP']],
            'EPPS saja' => [['EPPS']],
            'IST saja' => [['IST']],
            'Kraepelin lalu PAPI' => [['KRP', 'PAP']],
            'Kraepelin lalu IST' => [['KRP', 'IST']],
            'IST lalu Kraepelin' => [['IST', 'KRP']],
            'EPPS lalu PAPI' => [['EPPS', 'PAP']],
            'Empat alat tes' => [['EPPS', 'PAP', 'KRP', 'IST']],
        ];
    }

    #[DataProvider('kombinasi')]
    public function test_peserta_menyelesaikan_semua_alat_tes_yang_ditugaskan(array $kode): void
    {
        [$sesiId, $user] = $this->siapkan($kode);
        $this->actingAs($user);

        $this->assertStringEndsWith('/selesai', $this->kerjakan($sesiId));
        $this->cekHasil($sesiId, $user, $kode);
    }

    public function test_waktu_epps_habis_jawaban_tersimpan_dan_lanjut_ke_kraepelin(): void
    {
        [$sesiId, $user] = $this->siapkan(['EPPS', 'KRP']);
        $this->actingAs($user);
        $dijawab = 0;
        $this->kerjakan($sesiId, function ($path) use (&$dijawab) {
            return ! str_contains($path, 'panduan') && $dijawab++ >= 10;
        });
        $terisi = JawabanPeserta::where(['user_id' => $user->id, 'sesi_tes_id' => $sesiId])->whereNotNull('opsi_dipilih_id')->count();
        $this->assertSame(10, $terisi);

        // Waktu total EPPS habis: browser memanggil timeout-sesi
        $this->post("/peserta/tes/{$sesiId}/timeout-sesi")->assertRedirect();
        $this->assertSame(10, JawabanPeserta::where(['user_id' => $user->id, 'sesi_tes_id' => $sesiId])->whereNotNull('opsi_dipilih_id')->count(),
            'Jawaban yang sudah diisi hilang saat waktu habis');

        // Lanjut ke Kraepelin, bukan langsung selesai
        $this->assertStringEndsWith('/selesai', $this->kerjakan($sesiId));
        $this->cekHasil($sesiId, $user, ['EPPS', 'KRP']);
    }

    public function test_waktu_alat_tes_habis_saat_halaman_dibuka_ulang_tidak_menutup_alat_tes_berikutnya(): void
    {
        [$sesiId, $user] = $this->siapkan(['PAP', 'KRP']);
        $this->actingAs($user);
        $this->kerjakan($sesiId, fn ($path) => ! str_contains($path, 'panduan'));

        $this->travel(31)->minutes();   // durasi PAPI 30 menit
        $this->assertStringEndsWith('/selesai', $this->kerjakan($sesiId));
        $this->cekHasil($sesiId, $user, ['PAP', 'KRP']);
    }

    public function test_kraepelin_setelah_ist_tetap_mendapat_waktu_penuh(): void
    {
        [$sesiId, $user] = $this->siapkan(['IST', 'KRP']);
        $this->actingAs($user);
        // Membuka tes mencatat waktu mulai peserta (saat IST dimulai); timer Kraepelin harus tetap dihitung sejak Kraepelin dimulai
        $this->get("/peserta/tes/{$sesiId}");
        $this->assertNotNull(PesertaSesiTes::where(['sesi_tes_id' => $sesiId, 'user_id' => $user->id])->value('waktu_mulai'));

        $this->travel(80)->minutes();   // IST memakan waktu lebih lama dari durasi Kraepelin
        $berhenti = fn ($path) => str_ends_with($path, '/kraepelin');
        $this->assertStringEndsWith('/kraepelin', $this->kerjakan($sesiId, $berhenti));
        $this->assertGreaterThan(0, $this->get("/peserta/tes/{$sesiId}/kraepelin")->viewData('sisaDetikKeseluruhan'));
    }

    public function test_waktu_subtes_terakhir_ist_habis_tidak_error(): void
    {
        [$sesiId, $user] = $this->siapkan(['IST', 'PAP']);
        $this->actingAs($user);
        // Kerjakan sampai soal pertama subtes ME, lalu biarkan waktunya habis
        $this->kerjakan($sesiId, fn ($path, $res) => ($res->original->getData()['kode_subtes_timer'] ?? null) === 'ME');
        $this->travel(30)->minutes();

        $this->assertStringEndsWith('/selesai', $this->kerjakan($sesiId));
        $this->cekHasil($sesiId, $user, ['IST', 'PAP']);
    }
}
