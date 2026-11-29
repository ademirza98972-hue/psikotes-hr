<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Norma IST usia 13–20 dari IST_Norma_Usia.xls (Sofware IST.xlsx baru mulai 21 tahun).
 * Metode file itu dipakai utuh untuk kelompok ini: GE memakai skor mentah 0–32 (tanpa konversi),
 * tahap 1 = RW subtes / jumlah RW ("Gesamt") → SW, tahap 2 = SW → IQ (kolom IQ file yang sama).
 * Idempoten: baris kelompok ini diganti.
 */
class IstNormaUsiaMudaSeeder extends Seeder
{
    public const KELOMPOK = ['USIA_13_13', 'USIA_14_14', 'USIA_15_15', 'USIA_16_16', 'USIA_17_17', 'USIA_18_18', 'USIA_19_20'];

    public function run(): void
    {
        $alatTesId = DB::table('alat_tes')->where('kode', 'IST')->value('id');
        if (! $alatTesId) {
            return;
        }
        $dimensi = DB::table('dimensi_alat_tes')->where('alat_tes_id', $alatTesId)->pluck('id', 'kode_dimensi');

        $baris = array_map('str_getcsv', file(database_path('seeders/data/norma_ist_usia_muda.csv'), FILE_IGNORE_NEW_LINES));
        $kepala = array_shift($baris);
        $sekarang = now();
        $rows = [];
        foreach ($baris as $b) {
            $d = array_combine($kepala, $b);
            if (! isset($dimensi[$d['dimensi_kode']])) {
                continue;
            }
            $rows[] = [
                'alat_tes_id' => $alatTesId, 'dimensi_id' => $dimensi[$d['dimensi_kode']],
                'kelompok_segmen' => $d['kelompok_segmen'], 'tahap' => (int) $d['tahap'],
                'skor_mentah_min' => $d['skor_mentah'], 'skor_mentah_max' => $d['skor_mentah'], 'skor_hasil' => $d['skor_hasil'],
                'created_at' => $sekarang, 'updated_at' => $sekarang,
            ];
        }

        DB::transaction(function () use ($alatTesId, $rows) {
            DB::table('norma_konversi')->where('alat_tes_id', $alatTesId)->whereIn('kelompok_segmen', self::KELOMPOK)->delete();
            foreach (array_chunk($rows, 500) as $potong) {
                DB::table('norma_konversi')->insert($potong);
            }
        });
    }
}
