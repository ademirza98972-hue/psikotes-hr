<?php

use Database\Seeders\EppsNormaSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Salah ketik persentil EPPS.xls di DB yang sudah berjalan (instalasi baru: CSV seeder sudah benar).
 * Hanya sel yang masih bernilai salah yang diubah. Lanjutkan dengan `php artisan psikotes:hitung-ulang`
 * (kelompok mahasiswa usia ≤ 20 juga baru berlaku setelah hitung ulang).
 */
return new class extends Migration
{
    public function up(): void
    {
        $alatTesId = DB::table('alat_tes')->where('kode', 'EPPS')->value('id');
        if (! $alatTesId) {
            return;
        }
        $dimensi = DB::table('dimensi_alat_tes')->where('alat_tes_id', $alatTesId)->pluck('id', 'kode_dimensi');

        foreach (EppsNormaSeeder::KOREKSI as [$kelompok, $skor, $kode, $salah, $benar]) {
            DB::table('norma_konversi')
                ->where('alat_tes_id', $alatTesId)->where('dimensi_id', $dimensi[$kode] ?? 0)
                ->where('kelompok_segmen', $kelompok)->where('skor_mentah_min', $skor)
                ->where('skor_hasil', $salah)->update(['skor_hasil' => $benar]);
        }
    }

    public function down(): void
    {
        // Sengaja kosong: tidak mengembalikan salah ketik.
    }
};
