<?php

use Database\Seeders\IstNormaUsiaMudaSeeder;
use Illuminate\Database\Migrations\Migration;

/** Norma IST usia 13–20 (IST_Norma_Usia.xls). Lanjutkan dengan `php artisan psikotes:hitung-ulang`. */
return new class extends Migration
{
    public function up(): void
    {
        (new IstNormaUsiaMudaSeeder)->run();
    }

    public function down(): void
    {
        \Illuminate\Support\Facades\DB::table('norma_konversi')->whereIn('kelompok_segmen', IstNormaUsiaMudaSeeder::KELOMPOK)->delete();
    }
};
