<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Gambar soal IST FA (117–136) & WU (137–156) beserta opsi a–e, dipotong dari "Alat Tes IST.pdf"
 * (halaman 14 & 16). Sumber: database/seeders/data/ist-gambar/*.webp → disk public ist/soal & ist/opsi
 * (WebP q85, tinggi maks. 2× ukuran tampil; versi .png lama dihapus dari disk).
 * FA memakai dua set bentuk pilihan: set 1 untuk 117–128, set 2 untuk 129–136; WU satu set kubus a–e.
 * Idempoten; kunci jawaban tidak diubah.
 */
class IstGambarSeeder extends Seeder
{
    public const TEKS = [
        'FA' => 'Bentuk mana (a–e) yang terbentuk bila potongan-potongan di atas disusun tanpa sisa?',
        'WU' => 'Kubus mana (a–e) yang ditunjukkan gambar di atas?',
    ];

    public function run(): void
    {
        $alatTesId = DB::table('alat_tes')->where('kode', 'IST')->value('id');
        if (! $alatTesId) {
            return;
        }

        $sumber = database_path('seeders/data/ist-gambar');
        $disk = Storage::disk('public');
        foreach (glob($sumber . '/*.webp') as $file) {
            $nama = basename($file);
            $tujuan = (str_contains($nama, 'opsi') ? 'ist/opsi/' : 'ist/soal/') . $nama;
            $disk->put($tujuan, file_get_contents($file));
            $disk->delete(substr($tujuan, 0, -5) . '.png');
        }

        $soal = DB::table('soal')->where('alat_tes_id', $alatTesId)->whereBetween('nomor', [117, 156])->whereNull('deleted_at')->get(['id', 'nomor']);
        foreach ($soal as $s) {
            $fa = $s->nomor <= 136;
            $set = $fa ? ($s->nomor <= 128 ? 'fa-opsi1-' : 'fa-opsi2-') : 'wu-opsi-';

            DB::table('soal')->where('id', $s->id)->update([
                'teks_soal' => self::TEKS[$fa ? 'FA' : 'WU'],
                'gambar_soal' => 'ist/soal/' . ($fa ? 'fa-' : 'wu-') . $s->nomor . '.webp',
            ]);
            foreach (DB::table('opsi_jawaban')->where('soal_id', $s->id)->whereBetween('urutan', [1, 5])->get(['id', 'urutan']) as $o) {
                $huruf = 'abcde'[$o->urutan - 1];
                DB::table('opsi_jawaban')->where('id', $o->id)->update(['teks_opsi' => $huruf, 'gambar_opsi' => "ist/opsi/{$set}{$huruf}.webp"]);
            }
        }
    }
}
