<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Rekomendasi baku HR per peserta: disarankan / dipertimbangkan / tidak_disarankan (lihat daftar_rekomendasi()). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('peserta_sesi_tes', function (Blueprint $table) {
            $table->string('rekomendasi_hr', 20)->nullable()->after('catatan_hr');
        });
    }

    public function down(): void
    {
        Schema::table('peserta_sesi_tes', function (Blueprint $table) {
            $table->dropColumn('rekomendasi_hr');
        });
    }
};
