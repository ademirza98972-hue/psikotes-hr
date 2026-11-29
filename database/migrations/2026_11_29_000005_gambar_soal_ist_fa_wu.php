<?php

use Database\Seeders\IstGambarSeeder;
use Illuminate\Database\Migrations\Migration;

/** Isi gambar soal & opsi IST FA/WU dari Alat Tes IST.pdf (sebelumnya placeholder tanpa gambar). */
return new class extends Migration
{
    public function up(): void
    {
        (new IstGambarSeeder)->run();
    }

    public function down(): void
    {
        // Sengaja kosong: tidak mengembalikan soal menjadi placeholder.
    }
};
