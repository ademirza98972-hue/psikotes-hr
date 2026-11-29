<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Norma Kraepelin per pendidikan, dari macro `CommandButton1_Click` di Kraepelin.xls
 * (folder "29 alat tes & SOP HRD"; macro hanya terbaca dengan olevba).
 *
 * Disimpan sebagai norma_konversi: skor mentah faktor → kode 1–5, lalu level_dimensi
 * memberi label kode itu (1 Kurang sekali … 5 Baik sekali). Kelompok = pendidikan peserta
 * (lihat ScoringEngineService::kelompokSegmen). Idempoten: norma & level KRP lama diganti.
 */
class KraepelinNormaSeeder extends Seeder
{
    public const LEVEL = [1 => 'Kurang sekali', 2 => 'Kurang', 3 => 'Sedang', 4 => 'Baik', 5 => 'Baik sekali'];

    /**
     * Batas per kode pendidikan macro, persis seperti di macro ('else' = Case Else).
     * Panker/Janker/Hanker: `Case Is <= batas` berurutan; Tianker: `Case Is >= batas` berurutan.
     */
    private const BATAS = [
        // Panker: <= → Kurang sekali, Kurang, Sedang, Baik; sisanya Baik sekali
        'KECEPATAN' => [
            1 => [7.56, 9.52, 12.91, 16.1],      // SMEA
            2 => [7.4, 9.71, 14.73, 16.63],      // STM
            3 => [8.257, 10.367, 12.483, 14.598], // SMA IPA-IPS
            4 => [6.708, 9.975, 12.723, 15.808], // Sarjana muda ilmu sosial
            5 => [8.115, 10.962, 13.361, 16.043], // Sarjana muda ilmu sosial (P)
            6 => [8.945, 11.404, 14.296, 16.495], // Sarjana muda ilmu eksakta
            7 => [9.592, 11.976, 14.361, 16.746], // Sarjana ilmu sosial
            'else' => [10.499, 12.735, 14.972, 17.209], // Sarjana ilmu eksakta
        ],
        // Janker (Average Deviation): <= → Baik sekali, Baik, Sedang, Kurang; sisanya Kurang sekali
        'KEAJEGAN' => [
            1 => [0.47, 0.907, 1.781, 2.218],    // SMEA
            2 => [0.565, 0.902, 1.576, 1.913],   // STM
            3 => [0.294, 0.966, 1.638, 2.31],    // SMA IPA-IPS
            4 => [0.794, 1.039, 1.347, 1.783],   // Sarjana muda IPA-IPS
            'else' => [0.695, 1.055, 1.417, 1.778], // Sarjana IPA-IPS
        ],
        // Hanker: <= → Kurang sekali, Kurang, Sedang, Baik; sisanya Baik sekali
        'KETAHANAN' => [
            1 => [-3.316, -1.476, 1.406, 2.664], // SMEA
            2 => [-3.526, -1.176, 0.654, 1.656], // STM
            3 => [-2.094, -0.698, 3.491, 6.283], // SMA IPA-IPS
            4 => [-2.955, -1.064, 0.681, 2.689], // Sarjana muda IPS (L)
            5 => [-3.439, -1.948, 0.223, 2.029], // Sarjana muda IPS (P)
            6 => [-3.412, -1.473, 0.279, 2.129], // Sarjana IPA
            'else' => [-1.951, -0.469, 1.014, 2.496], // Sarjana IPS
        ],
        // Tianker: >= → Kurang sekali, Kurang, Sedang, Baik; sisanya Baik sekali
        'KETELITIAN' => [
            1 => [34, 15, 5, 2],  // SMEA
            2 => [28, 11, 3, 1],  // STM
            3 => [25, 15, 10, 5], // SMA IPA
            4 => [23, 13, 8, 3],  // SMA IPS
            5 => [22, 13, 7, 3],  // SMA (L)
            6 => [28, 16, 10, 4], // SMA (P)
            7 => [22, 15, 3, 1],  // Sarjana muda IPA-IPS
            'else' => [23, 14, 3, 1], // Sarjana IPA-IPS
        ],
    ];

    /**
     * Kelompok pendidikan peserta → kode pendidikan macro per faktor. Tanpa jurusan:
     * SMK = STM, D1–D3 = Sarjana muda, S1+ = Case Else macro (juga default bila pendidikan kosong).
     */
    public const KELOMPOK = [
        'SMA_L'   => ['KECEPATAN' => 3, 'KEAJEGAN' => 3, 'KETAHANAN' => 3, 'KETELITIAN' => 5],
        'SMA_P'   => ['KECEPATAN' => 3, 'KEAJEGAN' => 3, 'KETAHANAN' => 3, 'KETELITIAN' => 6],
        'SMK'     => ['KECEPATAN' => 2, 'KEAJEGAN' => 2, 'KETAHANAN' => 2, 'KETELITIAN' => 2],
        'D3_L'    => ['KECEPATAN' => 4, 'KEAJEGAN' => 4, 'KETAHANAN' => 4, 'KETELITIAN' => 7],
        'D3_P'    => ['KECEPATAN' => 5, 'KEAJEGAN' => 4, 'KETAHANAN' => 5, 'KETELITIAN' => 7],
        'SARJANA' => ['KECEPATAN' => 'else', 'KEAJEGAN' => 'else', 'KETAHANAN' => 'else', 'KETELITIAN' => 'else'],
    ];

    public function run(): void
    {
        $alatTesId = DB::table('alat_tes')->where('kode', 'KRP')->value('id');
        if (! $alatTesId) {
            return;
        }
        $dimensi = DB::table('dimensi_alat_tes')->where('alat_tes_id', $alatTesId)
            ->whereIn('kode_dimensi', array_keys(self::BATAS))->pluck('id', 'kode_dimensi');
        if ($dimensi->count() !== 4) {
            return;
        }

        $sekarang = now();
        $norma = [];
        $level = [];
        foreach (self::BATAS as $faktor => $_) {
            foreach (self::KELOMPOK as $kelompok => $kode) {
                foreach (self::rentang($faktor, $kode[$faktor]) as [$min, $max, $hasil]) {
                    $norma[] = [
                        'alat_tes_id' => $alatTesId, 'dimensi_id' => $dimensi[$faktor], 'kelompok_segmen' => $kelompok,
                        'tahap' => 1, 'skor_mentah_min' => $min, 'skor_mentah_max' => $max, 'skor_hasil' => $hasil,
                        'created_at' => $sekarang, 'updated_at' => $sekarang,
                    ];
                }
            }
            foreach (self::LEVEL as $n => $label) {
                $level[] = [
                    'alat_tes_id' => $alatTesId, 'dimensi_id' => $dimensi[$faktor], 'label' => $label,
                    'skor_min' => $n, 'skor_max' => $n, 'urutan' => $n, 'created_at' => $sekarang, 'updated_at' => $sekarang,
                ];
            }
        }

        DB::transaction(function () use ($alatTesId, $dimensi, $norma, $level) {
            $levelLama = DB::table('level_dimensi')->whereIn('dimensi_id', $dimensi->values())->pluck('id');
            DB::table('hasil_skor_peserta')->whereIn('level_id', $levelLama)->update(['level_id' => null]);
            DB::table('level_dimensi')->whereIn('id', $levelLama)->delete();
            DB::table('norma_konversi')->where('alat_tes_id', $alatTesId)->delete();
            DB::table('norma_konversi')->insert($norma);
            DB::table('level_dimensi')->insert($level);
            // Setelah dikonversi ke kode 1–5, semua faktor: makin tinggi makin baik
            DB::table('dimensi_alat_tes')->whereIn('id', $dimensi->values())->update(['arah_skor' => 'tinggi_baik']);
        });
    }

    /**
     * Baris norma [min, max, kode 1–5] untuk satu faktor & kode pendidikan macro.
     * Batas "<=" inklusif; baris berikutnya mulai +0.0001 (skor dicocokkan pada 4 desimal).
     * Tianker (bilangan bulat, ">="): baris berikutnya mulai tepat di batas.
     */
    public static function rentang(string $faktor, int|string $kode): array
    {
        $batas = self::BATAS[$faktor][$kode];

        if ($faktor === 'KETELITIAN') {
            [$a, $b, $c, $d] = $batas;

            return [[0, $d - 1, 5], [$d, $c - 1, 4], [$c, $b - 1, 3], [$b, $a - 1, 2], [$a, 9999, 1]];
        }

        $kodeUrut = $faktor === 'KEAJEGAN' ? [5, 4, 3, 2, 1] : [1, 2, 3, 4, 5];
        $baris = [];
        $min = -9999;
        foreach ($batas as $i => $max) {
            $baris[] = [$min, $max, $kodeUrut[$i]];
            $min = round($max + 0.0001, 4);
        }
        $baris[] = [$min, 9999, $kodeUrut[4]];

        return $baris;
    }
}
