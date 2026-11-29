<?php

use Database\Seeders\KraepelinNormaSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 1. Batas norma butuh 4 desimal (norma Kraepelin di macro sampai 3 desimal, mis. 8,257).
 * 2. Pendidikan terakhir jadi pilihan baku (SMA/SMK/D3/S1/S2) agar norma Kraepelin dipilih otomatis.
 *    Teks bebas lama dipetakan dari awalannya; yang tidak dikenali dibiarkan (laporan memberi peringatan
 *    sampai admin memilih ulang).
 * 3. Norma & level Kraepelin dari macro Kraepelin.xls menggantikan level simulasi.
 * Setelah migrate jalankan `php artisan psikotes:hitung-ulang`.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('norma_konversi', function (Blueprint $table) {
            $table->decimal('skor_mentah_min', 12, 4)->change();
            $table->decimal('skor_mentah_max', 12, 4)->change();
        });

        foreach (['profil_kandidat', 'data_karyawan'] as $tabel) {
            foreach (DB::table($tabel)->whereNotNull('pendidikan_terakhir')->pluck('pendidikan_terakhir', 'id') as $id => $teks) {
                DB::table($tabel)->where('id', $id)->update(['pendidikan_terakhir' => $this->petakan($teks)]);
            }
        }

        (new KraepelinNormaSeeder)->run();
    }

    private function petakan(string $teks): string
    {
        $t = strtoupper(trim($teks));

        return match (true) {
            (bool) preg_match('/^(S2|S3|MAGISTER|DOKTOR)\b/', $t) => 'S2',
            (bool) preg_match('/^(S1|D4|SARJANA)\b/', $t) => 'S1',
            (bool) preg_match('/^D[123]\b/', $t) => 'D3',
            (bool) preg_match('/^(SMK|STM|SMEA)\b/', $t) => 'SMK',
            (bool) preg_match('/^(SMA|MA|SLTA)\b/', $t) => 'SMA', // termasuk "SMA/SMK"
            default => $teks,
        };
    }

    public function down(): void
    {
        Schema::table('norma_konversi', function (Blueprint $table) {
            $table->decimal('skor_mentah_min', 10, 2)->change();
            $table->decimal('skor_mentah_max', 10, 2)->change();
        });
    }
};
