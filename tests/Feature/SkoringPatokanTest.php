<?php

namespace Tests\Feature;

use App\Models\AlatTes;
use App\Models\ProfilKandidat;
use App\Models\User;
use App\Services\ScoringEngineService;
use Database\Seeders\EppsSoalSeeder;
use Database\Seeders\ISTSeeder;
use Database\Seeders\KraepelinNormaSeeder;
use Tests\TestCase;

/** Menjaga kunci & ambang skoring tetap sesuai file patokan (4 ALAT TES.zip). */
class SkoringPatokanTest extends TestCase
{
    public function test_kunci_epps_seimbang_seperti_epps_xls(): void
    {
        $hitung = [];
        foreach (EppsSoalSeeder::KUNCI as [$a, $b]) {
            foreach (array_filter([$a, $b]) as $kebutuhan) {
                $hitung[$kebutuhan] = ($hitung[$kebutuhan] ?? 0) + 1;
            }
        }

        $this->assertCount(225, EppsSoalSeeder::KUNCI);
        $this->assertCount(15, $hitung);
        $this->assertSame(array_fill_keys(array_keys($hitung), 28), $hitung); // 15 × 28 = 420 = 210 soal × 2 opsi
        $this->assertSame(['def', 'ach'], EppsSoalSeeder::KUNCI[2]);
        $this->assertSame([null, null], EppsSoalSeeder::KUNCI[1]);
        $this->assertCount(15, EppsSoalSeeder::PASANGAN_KONSISTENSI);
    }

    public function test_ambang_ist_dan_papi(): void
    {
        $this->assertSame(148.0, (float) ISTSeeder::NORMA_SW_KE_IQ[132]);
        $this->assertSame('Average (Rata-rata)', klasifikasi_iq(110));
        $this->assertSame('High Average (Di Atas Rata-rata)', klasifikasi_iq(110.5));
        $this->assertSame('Genius', klasifikasi_iq(140));
        $this->assertSame('Mentally Defective', klasifikasi_iq(65));

        $this->assertSame('SR', kategori_subtes_ist(80));
        $this->assertSame('R', kategori_subtes_ist(94));
        $this->assertSame('S', kategori_subtes_ist(99));
        $this->assertSame('C', kategori_subtes_ist(100));
        $this->assertSame('C', kategori_subtes_ist(104));
        $this->assertSame('Cukup', label_kategori_subtes_ist('C'));
        // Dominasi IST_Norma_Usia.xls W38: (GE+RA) vs (AN+ZR), selisih ≤ 10 Seimbang
        $this->assertSame('Seimbang', dominasi_ist(100, 100, 95, 95));
        $this->assertSame('Eksak', dominasi_ist(110, 100, 95, 104));
        $this->assertSame('Non Eksak', dominasi_ist(90, 90, 100, 91));
        $this->assertSame('T', kategori_subtes_ist(118));
        $this->assertSame('ST', kategori_subtes_ist(119));

        $this->assertSame('Mudah menyesuaikan diri', interpretasi_papi('Z', 6));
        $this->assertSame('Kemauan bekerja keras tinggi', interpretasi_papi('G', 5));
    }

    /** Norma Kraepelin = macro CommandButton1_Click Kraepelin.xls: "<=" inklusif, Tianker ">=". */
    public function test_norma_kraepelin_sesuai_macro(): void
    {
        $cari = function (string $faktor, string $kelompok, float $skor) {
            $kode = KraepelinNormaSeeder::KELOMPOK[$kelompok][$faktor];
            $x = round($skor, 4); // sama dengan ScoringEngineService::scoreGrid
            foreach (KraepelinNormaSeeder::rentang($faktor, $kode) as [$min, $max, $hasil]) {
                if ($min <= $x && $x <= $max) {
                    return KraepelinNormaSeeder::LEVEL[$hasil];
                }
            }
            return null;
        };

        // Panker SMA (kode 3): <= 12.483 Sedang, di atasnya Baik
        $this->assertSame('Sedang', $cari('KECEPATAN', 'SMA_L', 12.483));
        $this->assertSame('Baik', $cari('KECEPATAN', 'SMA_L', 12.4831));
        $this->assertSame('Baik sekali', $cari('KECEPATAN', 'SARJANA', 17.21));
        // Janker terbalik: kecil = baik
        $this->assertSame('Baik sekali', $cari('KEAJEGAN', 'SARJANA', 0.695));
        $this->assertSame('Kurang sekali', $cari('KEAJEGAN', 'SARJANA', 1.7781));
        // Hanker negatif
        $this->assertSame('Kurang sekali', $cari('KETAHANAN', 'SMK', -3.526));
        $this->assertSame('Kurang', $cari('KETAHANAN', 'SMK', -3.5259));
        // Tianker: SMA wanita (kode 6) >= 28 Kurang sekali, >= 4 Baik, < 4 Baik sekali
        $this->assertSame('Kurang sekali', $cari('KETELITIAN', 'SMA_P', 28));
        $this->assertSame('Kurang', $cari('KETELITIAN', 'SMA_P', 27));
        $this->assertSame('Baik', $cari('KETELITIAN', 'SMA_P', 4));
        $this->assertSame('Baik sekali', $cari('KETELITIAN', 'SMA_P', 3));
        $this->assertSame('Sedang', $cari('KETELITIAN', 'SMA_L', 7)); // SMA pria (kode 5): >= 7 Sedang

        // Tiap faktor & kelompok: rentang bersambung tanpa celah/tumpang tindih
        foreach (KraepelinNormaSeeder::KELOMPOK as $kelompok => $kodes) {
            foreach ($kodes as $faktor => $kode) {
                $baris = KraepelinNormaSeeder::rentang($faktor, $kode);
                $this->assertCount(5, $baris);
                for ($i = 1; $i < 5; $i++) {
                    $langkah = $faktor === 'KETELITIAN' ? 1 : 0.0001;
                    $this->assertEqualsWithDelta($baris[$i - 1][1] + $langkah, $baris[$i][0], 1e-9, "{$faktor} {$kelompok}");
                }
            }
        }
    }

    /** Persentil EPPS harus naik seiring skor mentah; salah ketik EPPS.xls (EppsNormaSeeder::KOREKSI) tidak boleh kembali. */
    public function test_norma_epps_naik_monoton_tanpa_salah_ketik(): void
    {
        $baris = array_map('str_getcsv', file(database_path('seeders/data/norma_epps_full.csv'), FILE_IGNORE_NEW_LINES));
        $kepala = array_shift($baris);
        $sebelum = [];
        foreach ($baris as $b) {
            $data = array_combine($kepala, $b);
            foreach (array_slice($kepala, 2) as $kode) {
                if ($data[$kode] === '') {
                    continue;
                }
                $kunci = $data['kode_kategori'] . $kode;
                $this->assertGreaterThanOrEqual($sebelum[$kunci] ?? 0, (int) $data[$kode], "kelompok {$data['kode_kategori']} {$kode} RS {$data['raw_score']}");
                $sebelum[$kunci] = (int) $data[$kode];
            }
        }
    }

    /** Kelompok norma otomatis dari profil peserta (pengganti kode yang dipilih manual di Excel). */
    public function test_kelompok_norma_otomatis_dari_profil(): void
    {
        $engine = new ScoringEngineService;
        $peserta = fn (array $profil) => (new User)->setRelation('dataKaryawan', null)->setRelation('profilKandidat', new ProfilKandidat($profil));
        $epps = new AlatTes(['kode' => 'EPPS', 'format_dasar' => 'Forced Choice', 'pola_skoring' => 'forced_choice']);
        $krp = new AlatTes(['kode' => 'KRP', 'format_dasar' => 'Grid', 'pola_skoring' => 'grid']);
        $tes = \Carbon\Carbon::parse('2026-08-26');

        // EPPS Klasikal.xls: usia ≤ 20 → College Student (1 pria / 2 wanita), selebihnya General Adult (3 / 4)
        $this->assertSame('2', $engine->kelompokSegmen($peserta(['jenis_kelamin' => 'P', 'tanggal_lahir' => '2005-08-27']), $epps, $tes)); // 20 th
        $this->assertSame('1', $engine->kelompokSegmen($peserta(['jenis_kelamin' => 'L', 'tanggal_lahir' => '2005-08-27']), $epps, $tes));
        $this->assertSame('4', $engine->kelompokSegmen($peserta(['jenis_kelamin' => 'P', 'tanggal_lahir' => '2005-08-26']), $epps, $tes)); // tepat 21 th
        $this->assertSame('3', $engine->kelompokSegmen($peserta(['jenis_kelamin' => 'L']), $epps, $tes)); // tanpa tanggal lahir → dewasa

        // IST: ≤ 20 IST_Norma_Usia.xls (per tahun s.d. 18, lalu 19–20), ≥ 21 Sofware IST.xlsx
        $ist = new AlatTes(['kode' => 'IST', 'format_dasar' => 'Mixed', 'pola_skoring' => 'kognitif']);
        $this->assertSame('USIA_13_13', $engine->kelompokSegmen($peserta(['tanggal_lahir' => '2014-01-01']), $ist, $tes));
        $this->assertSame('USIA_17_17', $engine->kelompokSegmen($peserta(['tanggal_lahir' => '2009-01-01']), $ist, $tes));
        $this->assertSame('USIA_19_20', $engine->kelompokSegmen($peserta(['tanggal_lahir' => '2005-08-27']), $ist, $tes));
        $this->assertSame('USIA_21_25', $engine->kelompokSegmen($peserta(['tanggal_lahir' => '2005-08-26']), $ist, $tes));

        // Kraepelin: pendidikan + jenis kelamin; kosong → Sarjana (Case Else macro)
        $this->assertSame('SMA_P', $engine->kelompokSegmen($peserta(['jenis_kelamin' => 'P', 'pendidikan_terakhir' => 'SMA']), $krp));
        $this->assertSame('SMK', $engine->kelompokSegmen($peserta(['jenis_kelamin' => 'P', 'pendidikan_terakhir' => 'SMK']), $krp));
        $this->assertSame('D3_L', $engine->kelompokSegmen($peserta(['jenis_kelamin' => 'L', 'pendidikan_terakhir' => 'D3']), $krp));
        $this->assertSame('SARJANA', $engine->kelompokSegmen($peserta(['pendidikan_terakhir' => 'S2']), $krp));
        $this->assertSame('SARJANA', $engine->kelompokSegmen($peserta([]), $krp));
    }

    /** Norma IST usia ≤ 20 = salinan IST_Norma_Usia.xls (sel acak dicek ke Excel), monoton naik. */
    public function test_norma_ist_usia_muda_sesuai_ist_norma_usia(): void
    {
        $baris = array_map('str_getcsv', file(database_path('seeders/data/norma_ist_usia_muda.csv'), FILE_IGNORE_NEW_LINES));
        array_shift($baris);
        $peta = [];
        $sebelum = [];
        foreach ($baris as [$kelompok, $kode, $tahap, $rw, $sw]) {
            $peta["{$kelompok}|{$kode}|{$tahap}|{$rw}"] = (float) $sw;
            $kunci = "{$kelompok}|{$kode}|{$tahap}";
            $this->assertGreaterThanOrEqual($sebelum[$kunci] ?? 0, (float) $sw, "{$kunci} RW {$rw}");
            $sebelum[$kunci] = (float) $sw;
        }

        $this->assertCount(7, array_unique(array_column($baris, 0)));
        $this->assertSame(68.0, $peta['USIA_19_20|SE|1|0']);   // CJ6
        $this->assertSame(108.0, $peta['USIA_19_20|GE|1|21']); // CM27: GE skor mentah sampai 32
        $this->assertSame(128.0, $peta['USIA_18_18|GE|1|32']); // CC38
        $this->assertSame(84.0, $peta['USIA_19_20|IQ|1|54']);  // Gesamt AI100
        $this->assertSame(60.0, $peta['USIA_19_20|IQ|2|73']);  // kolom IQ AP119
    }

    /** Gambar soal IST FA/WU dari Alat Tes IST.pdf lengkap untuk setiap soal & opsi. */
    public function test_gambar_ist_fa_wu_lengkap(): void
    {
        $dir = database_path('seeders/data/ist-gambar');
        foreach (range(117, 156) as $n) {
            $this->assertFileExists($dir . '/' . ($n <= 136 ? 'fa-' : 'wu-') . $n . '.webp');
        }
        foreach (['fa-opsi1-', 'fa-opsi2-', 'wu-opsi-'] as $set) {
            foreach (str_split('abcde') as $h) {
                $this->assertFileExists("{$dir}/{$set}{$h}.webp");
            }
        }
    }
}
