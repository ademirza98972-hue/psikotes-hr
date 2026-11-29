<?php

namespace Database\Seeders;

use App\Models\AlatTes;
use App\Models\BobotOpsiDimensi;
use App\Models\DimensiAlatTes;
use App\Models\NormaKonversi;
use App\Models\OpsiJawaban;
use App\Models\Soal;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ISTSeeder extends Seeder
{
    /** Kunci GE (soal 61–76): jawaban skor 2 dan skor 1, sisanya 0. Patokan: sheet "Kunci Soal 4" (Sofware IST.xlsx),
     *  ditambah variasi ejaan dari IST_Norma_Usia.xls yang tidak bertentangan dengan Kunci Soal 4. */
    public const KUNCI_GE = [
        61 => ['2' => ['bunga', 'kembang', 'perdu'], '1' => ['tumbuh-tumbuhan', 'tumbuhan', 'tanaman', 'tangkai', 'harum']],
        62 => ['2' => ['alat indera', 'indera', 'panca indera', 'alat indra', 'indra', 'panca indra'], '1' => ['organ', 'organ tubuh', 'alat tubuh', 'bagian tubuh']],
        63 => ['2' => ['hablur', 'kristal', 'zat arang'], '1' => ['berkilauan', 'berkilau', 'mengkilat', 'bening']],
        64 => ['2' => ['musim'], '1' => ['cuaca', 'air', 'basah', 'gejala alam']],
        65 => ['2' => ['pembawa berita', 'alat perhubungan', 'alat komunikasi'], '1' => ['telekomunikasi', 'perhubungan', 'komunikasi', 'pos', 'p.t.t']],
        66 => ['2' => ['alat optik', 'optik'], '1' => ['lensa']],
        67 => ['2' => ['alat pencernaan'], '1' => ['jalan makanan', 'perut', 'isi perut', 'pencernaan', 'pencernaan makanan']],
        68 => ['2' => ['jumlah', 'kuantitas', 'penyebut jumlah', 'penyertaan jumlah', 'pengertian jumlah'], '1' => ['mengukur', 'ukuran', 'ukur']],
        69 => ['2' => ['bibit', 'bakal', 'embrio', 'alat pembiak', 'permulaan penghidupan', 'permulaan kehidupan'], '1' => ['sel', 'pembiakan', 'perkembangbiakan', 'berkembangbiak']],
        70 => ['2' => ['simbol', 'lambang', 'tanda'], '1' => ['nama', 'pengenal', 'tanda pengenal']],
        71 => ['2' => ['makhluk', 'makhluk hidup', 'organisme', 'organism'], '1' => ['tumbuh', 'biologi', 'ilmu hayat', 'ilmu hayati']],
        72 => ['2' => ['wadah', 'tempat pengisi', 'tempat mengisi', 'tempat penyimpan', 'tempat penyimpanan'], '1' => ['alat', 'tempat sesuatu', 'tempat', 'benda']],
        73 => ['2' => ['pengertian waktu', 'batas', 'batas waktu'], '1' => ['waktu', 'masa', 'saat', 'lamanya', 'lama']],
        74 => ['2' => ['kata sifat', 'watak', 'sifat karakter', 'sifat-karakter', 'sifat watak', 'sifat-watak'], '1' => ['sifat']],
        75 => ['2' => ['regulator harga', 'regulasi harga', 'pengertian ekonomi'], '1' => ['dagang', 'pembelian', 'penjualan', 'niaga', 'jual beli']],
        76 => ['2' => ['pengertian ruang', 'penyebut ruang'], '1' => ['arah', 'tempat', 'ruang', 'letak', 'penunjuk tempat', 'penentuan daerah']],
    ];

    /** Tahap 2: sheet "Norma IQ" (Sofware IST.xlsx) — SW total → IQ, berlaku semua kelompok usia. */
    public const NORMA_SW_KE_IQ = [
        140 => 160, 139 => 158.5, 138 => 157, 137 => 155.5, 136 => 154, 135 => 152.5, 134 => 151, 133 => 149.5,
        132 => 148, 131 => 146.5, 130 => 145, 129 => 143.5, 128 => 142, 127 => 140.5, 126 => 139, 125 => 137.5,
        124 => 136, 123 => 134.5, 122 => 133, 121 => 131.5, 120 => 130, 119 => 128.5, 118 => 127, 117 => 125.5,
        116 => 124, 115 => 122.5, 114 => 121, 113 => 119.5, 112 => 118, 111 => 116.5, 110 => 115, 109 => 113.5,
        108 => 112, 107 => 110.5, 106 => 109, 105 => 107.5, 104 => 106, 103 => 104.5, 102 => 103, 101 => 101.5,
        100 => 100, 99 => 98.5, 98 => 97, 97 => 95.5, 96 => 94, 95 => 92.5, 94 => 91, 93 => 89.5,
        92 => 88, 91 => 86.5, 90 => 85, 89 => 83.5, 88 => 82, 87 => 80.5, 86 => 79, 85 => 77.5,
        84 => 76, 83 => 74.5, 82 => 73, 81 => 71.5, 80 => 70, 79 => 68.5, 78 => 67, 77 => 65.5,
        76 => 64, 75 => 62.5, 74 => 61, 73 => 59,
    ];

    public function run(): void
    {
        // 1. ALAT TES
        $alatTes = AlatTes::updateOrCreate(
            ['kode' => 'IST'],
            [
                'nama'              => 'IST (Intelligenz Struktur Test)',
                'kategori'          => 'kognitif',
                'deskripsi'         => 'Tes inteligensi 9 subtes yang mengukur struktur kemampuan intelektual dan menghasilkan IQ.',
                'format_dasar'      => 'Mixed',
                'pola_skoring'      => 'kognitif',
                'durasi_total_menit' => 90,
                'is_aktif'          => true,
            ]
        );

        // 2. DIMENSI SUBTES
        $subtesData = [
            ['SE', 'SE - Satzerganzung (Melengkapi Kalimat)', 1, 420, 'Soal-soal berikut terdiri atas kalimat-kalimat. Pada setiap kalimat satu kata hilang dan disediakan 5 kata pilihan. Pilih kata yang paling tepat.'],
            ['WA', 'WA - Wortauswahl (Pemilihan Kata)', 2, 480, 'Ditentukan 5 kata. Pada 4 dari 5 kata itu terdapat suatu kesamaan. Carilah kata kelima yang TIDAK memiliki kesamaan dengan keempat kata itu.'],
            ['AN', 'AN - Analogien (Analogi Kata)', 3, 420, 'Ditentukan 3 kata. Antara kata pertama dan kata kedua terdapat suatu hubungan tertentu. Antara kata ketiga dan salah satu dari lima pilihan harus terdapat hubungan yang sama. Carilah kata itu.'],
            ['GE', 'GE - Gemeinsamkeiten (Persamaan)', 4, 480, 'Ditentukan dua kata. Carilah satu perkataan yang meliputi pengertian kedua kata tadi. Tuliskan jawaban Anda.'],
            ['RA', 'RA - Rechenaufgaben (Soal Hitung)', 5, 600, 'Kerjakan soal-soal hitungan berikut. Tuliskan jawaban angka pada kolom yang tersedia.'],
            ['ZR', 'ZR - Zahlenreihen (Deret Angka)', 6, 600, 'Pada setiap deret angka terdapat suatu aturan tertentu. Carilah angka berikutnya dan tuliskan pada kolom yang tersedia.'],
            ['FA', 'FA - Figurenauswahl (Pilihan Gambar)', 7, 420, 'Setiap soal memperlihatkan suatu bentuk yang terpotong menjadi beberapa bagian. Carilah di antara bentuk-bentuk pilihan bentuk yang dibangun dengan menyusun potongan-potongan itu.'],
            ['WU', 'WU - Wurfelaufgaben (Kubus)', 8, 540, 'Ditentukan 5 buah kubus. Setiap soal memperlihatkan salah satu kubus dalam kedudukan yang berbeda. Carilah kubus yang dimaksudkan.'],
            ['ME', 'ME - Merkaufgaben (Memori)', 9, 180, 'Hafalkan kata-kata berikut selama waktu yang ditentukan. Setelah waktu habis, Anda akan ditanya mengenai kata-kata tersebut.'],
        ];

        $dimensiIds = [];
        foreach ($subtesData as [$kode, $nama, $urutan, $durasi, $instruksi]) {
            $dim = DimensiAlatTes::updateOrCreate(
                ['alat_tes_id' => $alatTes->id, 'kode_dimensi' => $kode],
                ['nama_dimensi' => $nama, 'tipe_kategori' => 'psikogram', 'arah_skor' => 'tinggi_baik', 'urutan' => $urutan, 'durasi_detik' => $durasi, 'instruksi_subtes' => $instruksi]
            );
            $dimensiIds[$kode] = $dim->id;
        }
        $dimIQ = DimensiAlatTes::updateOrCreate(
            ['alat_tes_id' => $alatTes->id, 'kode_dimensi' => 'IQ'],
            ['nama_dimensi' => 'IQ Total', 'tipe_kategori' => 'psikogram', 'arah_skor' => 'tinggi_baik', 'urutan' => 10]
        );
        $dimensiIds['IQ'] = $dimIQ->id;
        $this->command->info('Dimensi: ' . count($dimensiIds));

        // 3. NORMA KONVERSI
        NormaKonversi::where('alat_tes_id', $alatTes->id)->delete();
        // Norma SE
        $norma = [
            [20, 'USIA_21_25', 126],
            [19, 'USIA_21_25', 124],
            [18, 'USIA_21_25', 121],
            [17, 'USIA_21_25', 118],
            [16, 'USIA_21_25', 115],
            [15, 'USIA_21_25', 112],
            [14, 'USIA_21_25', 109],
            [13, 'USIA_21_25', 106],
            [12, 'USIA_21_25', 103],
            [11, 'USIA_21_25', 100],
            [10, 'USIA_21_25', 97],
            [9, 'USIA_21_25', 94],
            [8, 'USIA_21_25', 91],
            [7, 'USIA_21_25', 88],
            [6, 'USIA_21_25', 85],
            [5, 'USIA_21_25', 82],
            [4, 'USIA_21_25', 79],
            [3, 'USIA_21_25', 76],
            [2, 'USIA_21_25', 74],
            [1, 'USIA_21_25', 71],
            [0, 'USIA_21_25', 68],
            [20, 'USIA_26_30', 127],
            [19, 'USIA_26_30', 124],
            [18, 'USIA_26_30', 121],
            [17, 'USIA_26_30', 118],
            [16, 'USIA_26_30', 115],
            [15, 'USIA_26_30', 112],
            [14, 'USIA_26_30', 108],
            [13, 'USIA_26_30', 105],
            [12, 'USIA_26_30', 102],
            [11, 'USIA_26_30', 99],
            [10, 'USIA_26_30', 96],
            [9, 'USIA_26_30', 93],
            [8, 'USIA_26_30', 90],
            [7, 'USIA_26_30', 87],
            [6, 'USIA_26_30', 84],
            [5, 'USIA_26_30', 81],
            [4, 'USIA_26_30', 78],
            [3, 'USIA_26_30', 75],
            [2, 'USIA_26_30', 72],
            [1, 'USIA_26_30', 69],
            [0, 'USIA_26_30', 66],
            [20, 'USIA_31_35', 127],
            [19, 'USIA_31_35', 124],
            [18, 'USIA_31_35', 121],
            [17, 'USIA_31_35', 118],
            [16, 'USIA_31_35', 115],
            [15, 'USIA_31_35', 112],
            [14, 'USIA_31_35', 109],
            [13, 'USIA_31_35', 106],
            [12, 'USIA_31_35', 103],
            [11, 'USIA_31_35', 100],
            [10, 'USIA_31_35', 97],
            [9, 'USIA_31_35', 94],
            [8, 'USIA_31_35', 91],
            [7, 'USIA_31_35', 88],
            [6, 'USIA_31_35', 85],
            [5, 'USIA_31_35', 82],
            [4, 'USIA_31_35', 79],
            [3, 'USIA_31_35', 76],
            [2, 'USIA_31_35', 74],
            [1, 'USIA_31_35', 71],
            [0, 'USIA_31_35', 68],
            [20, 'USIA_36_40', 128],
            [19, 'USIA_36_40', 125],
            [18, 'USIA_36_40', 122],
            [17, 'USIA_36_40', 119],
            [16, 'USIA_36_40', 116],
            [15, 'USIA_36_40', 113],
            [14, 'USIA_36_40', 110],
            [13, 'USIA_36_40', 107],
            [12, 'USIA_36_40', 104],
            [11, 'USIA_36_40', 101],
            [10, 'USIA_36_40', 99],
            [9, 'USIA_36_40', 96],
            [8, 'USIA_36_40', 93],
            [7, 'USIA_36_40', 90],
            [6, 'USIA_36_40', 87],
            [5, 'USIA_36_40', 84],
            [4, 'USIA_36_40', 81],
            [3, 'USIA_36_40', 78],
            [2, 'USIA_36_40', 75],
            [1, 'USIA_36_40', 72],
            [0, 'USIA_36_40', 69],
            [20, 'USIA_41_45', 129],
            [19, 'USIA_41_45', 126],
            [18, 'USIA_41_45', 123],
            [17, 'USIA_41_45', 120],
            [16, 'USIA_41_45', 117],
            [15, 'USIA_41_45', 114],
            [14, 'USIA_41_45', 111],
            [13, 'USIA_41_45', 109],
            [12, 'USIA_41_45', 106],
            [11, 'USIA_41_45', 103],
            [10, 'USIA_41_45', 100],
            [9, 'USIA_41_45', 97],
            [8, 'USIA_41_45', 94],
            [7, 'USIA_41_45', 91],
            [6, 'USIA_41_45', 89],
            [5, 'USIA_41_45', 86],
            [4, 'USIA_41_45', 83],
            [3, 'USIA_41_45', 80],
            [2, 'USIA_41_45', 77],
            [1, 'USIA_41_45', 74],
            [0, 'USIA_41_45', 71],
            [20, 'USIA_51_60', 134],
            [19, 'USIA_51_60', 131],
            [18, 'USIA_51_60', 129],
            [17, 'USIA_51_60', 126],
            [16, 'USIA_51_60', 123],
            [15, 'USIA_51_60', 120],
            [14, 'USIA_51_60', 117],
            [13, 'USIA_51_60', 114],
            [12, 'USIA_51_60', 111],
            [11, 'USIA_51_60', 108],
            [10, 'USIA_51_60', 105],
            [9, 'USIA_51_60', 102],
            [8, 'USIA_51_60', 99],
            [7, 'USIA_51_60', 96],
            [6, 'USIA_51_60', 93],
            [5, 'USIA_51_60', 90],
            [4, 'USIA_51_60', 87],
            [3, 'USIA_51_60', 84],
            [2, 'USIA_51_60', 81],
            [1, 'USIA_51_60', 79],
            [0, 'USIA_51_60', 76],
        ];
        foreach ($norma as [$rw, $kel, $skor]) {
            NormaKonversi::create(['alat_tes_id' => $alatTes->id, 'dimensi_id' => $dimensiIds['SE'], 'kelompok_segmen' => $kel, 'tahap' => 1, 'skor_mentah_min' => $rw, 'skor_mentah_max' => $rw, 'skor_hasil' => $skor]);
        }
        // Norma WA
        $norma = [
            [20, 'USIA_21_25', 134],
            [19, 'USIA_21_25', 131],
            [18, 'USIA_21_25', 127],
            [17, 'USIA_21_25', 124],
            [16, 'USIA_21_25', 120],
            [15, 'USIA_21_25', 116],
            [14, 'USIA_21_25', 113],
            [13, 'USIA_21_25', 109],
            [12, 'USIA_21_25', 106],
            [11, 'USIA_21_25', 102],
            [10, 'USIA_21_25', 99],
            [9, 'USIA_21_25', 95],
            [8, 'USIA_21_25', 91],
            [7, 'USIA_21_25', 88],
            [6, 'USIA_21_25', 84],
            [5, 'USIA_21_25', 81],
            [4, 'USIA_21_25', 77],
            [3, 'USIA_21_25', 74],
            [2, 'USIA_21_25', 70],
            [1, 'USIA_21_25', 66],
            [0, 'USIA_21_25', 63],
            [20, 'USIA_26_30', 133],
            [19, 'USIA_26_30', 129],
            [18, 'USIA_26_30', 126],
            [17, 'USIA_26_30', 123],
            [16, 'USIA_26_30', 119],
            [15, 'USIA_26_30', 116],
            [14, 'USIA_26_30', 113],
            [13, 'USIA_26_30', 109],
            [12, 'USIA_26_30', 106],
            [11, 'USIA_26_30', 103],
            [10, 'USIA_26_30', 99],
            [9, 'USIA_26_30', 96],
            [8, 'USIA_26_30', 93],
            [7, 'USIA_26_30', 89],
            [6, 'USIA_26_30', 86],
            [5, 'USIA_26_30', 83],
            [4, 'USIA_26_30', 79],
            [3, 'USIA_26_30', 76],
            [2, 'USIA_26_30', 73],
            [1, 'USIA_26_30', 69],
            [0, 'USIA_26_30', 66],
            [20, 'USIA_31_35', 134],
            [19, 'USIA_31_35', 131],
            [18, 'USIA_31_35', 127],
            [17, 'USIA_31_35', 124],
            [16, 'USIA_31_35', 121],
            [15, 'USIA_31_35', 117],
            [14, 'USIA_31_35', 114],
            [13, 'USIA_31_35', 111],
            [12, 'USIA_31_35', 107],
            [11, 'USIA_31_35', 104],
            [10, 'USIA_31_35', 101],
            [9, 'USIA_31_35', 97],
            [8, 'USIA_31_35', 94],
            [7, 'USIA_31_35', 91],
            [6, 'USIA_31_35', 87],
            [5, 'USIA_31_35', 84],
            [4, 'USIA_31_35', 81],
            [3, 'USIA_31_35', 77],
            [2, 'USIA_31_35', 74],
            [1, 'USIA_31_35', 71],
            [0, 'USIA_31_35', 67],
            [20, 'USIA_36_40', 133],
            [19, 'USIA_36_40', 130],
            [18, 'USIA_36_40', 127],
            [17, 'USIA_36_40', 124],
            [16, 'USIA_36_40', 121],
            [15, 'USIA_36_40', 118],
            [14, 'USIA_36_40', 114],
            [13, 'USIA_36_40', 111],
            [12, 'USIA_36_40', 108],
            [11, 'USIA_36_40', 105],
            [10, 'USIA_36_40', 102],
            [9, 'USIA_36_40', 99],
            [8, 'USIA_36_40', 96],
            [7, 'USIA_36_40', 93],
            [6, 'USIA_36_40', 89],
            [5, 'USIA_36_40', 86],
            [4, 'USIA_36_40', 83],
            [3, 'USIA_36_40', 80],
            [2, 'USIA_36_40', 77],
            [1, 'USIA_36_40', 74],
            [0, 'USIA_36_40', 71],
            [20, 'USIA_41_45', 132],
            [19, 'USIA_41_45', 129],
            [18, 'USIA_41_45', 126],
            [17, 'USIA_41_45', 123],
            [16, 'USIA_41_45', 120],
            [15, 'USIA_41_45', 117],
            [14, 'USIA_41_45', 115],
            [13, 'USIA_41_45', 112],
            [12, 'USIA_41_45', 109],
            [11, 'USIA_41_45', 106],
            [10, 'USIA_41_45', 103],
            [9, 'USIA_41_45', 100],
            [8, 'USIA_41_45', 97],
            [7, 'USIA_41_45', 95],
            [6, 'USIA_41_45', 92],
            [5, 'USIA_41_45', 89],
            [4, 'USIA_41_45', 86],
            [3, 'USIA_41_45', 83],
            [2, 'USIA_41_45', 80],
            [1, 'USIA_41_45', 77],
            [0, 'USIA_41_45', 75],
            [20, 'USIA_51_60', 135], // sel kosong di patokan → pakai nilai tertinggi (RW 18)
            [19, 'USIA_51_60', 135],
            [18, 'USIA_51_60', 135],
            [17, 'USIA_51_60', 131],
            [16, 'USIA_51_60', 128],
            [15, 'USIA_51_60', 125],
            [14, 'USIA_51_60', 122],
            [13, 'USIA_51_60', 118],
            [12, 'USIA_51_60', 115],
            [11, 'USIA_51_60', 112],
            [10, 'USIA_51_60', 109],
            [9, 'USIA_51_60', 105],
            [8, 'USIA_51_60', 102],
            [7, 'USIA_51_60', 99],
            [6, 'USIA_51_60', 96],
            [5, 'USIA_51_60', 93],
            [4, 'USIA_51_60', 89],
            [3, 'USIA_51_60', 86],
            [2, 'USIA_51_60', 83],
            [1, 'USIA_51_60', 80],
            [0, 'USIA_51_60', 76],
        ];
        foreach ($norma as [$rw, $kel, $skor]) {
            NormaKonversi::create(['alat_tes_id' => $alatTes->id, 'dimensi_id' => $dimensiIds['WA'], 'kelompok_segmen' => $kel, 'tahap' => 1, 'skor_mentah_min' => $rw, 'skor_mentah_max' => $rw, 'skor_hasil' => $skor]);
        }
        // Norma AN
        $norma = [
            [20, 'USIA_21_25', 126],
            [19, 'USIA_21_25', 123],
            [18, 'USIA_21_25', 121],
            [17, 'USIA_21_25', 118],
            [16, 'USIA_21_25', 116],
            [15, 'USIA_21_25', 113],
            [14, 'USIA_21_25', 111],
            [13, 'USIA_21_25', 108],
            [12, 'USIA_21_25', 106],
            [11, 'USIA_21_25', 103],
            [10, 'USIA_21_25', 101],
            [9, 'USIA_21_25', 98],
            [8, 'USIA_21_25', 96],
            [7, 'USIA_21_25', 93],
            [6, 'USIA_21_25', 91], // patokan tertulis 81 (salah ketik, tabel harus naik: RW5=88, RW7=93)
            [5, 'USIA_21_25', 88],
            [4, 'USIA_21_25', 86],
            [3, 'USIA_21_25', 83],
            [2, 'USIA_21_25', 81],
            [1, 'USIA_21_25', 78],
            [0, 'USIA_21_25', 76],
            [20, 'USIA_26_30', 125],
            [19, 'USIA_26_30', 123],
            [18, 'USIA_26_30', 121],
            [17, 'USIA_26_30', 118],
            [16, 'USIA_26_30', 116],
            [15, 'USIA_26_30', 114],
            [14, 'USIA_26_30', 111],
            [13, 'USIA_26_30', 109],
            [12, 'USIA_26_30', 106],
            [11, 'USIA_26_30', 104],
            [10, 'USIA_26_30', 102],
            [9, 'USIA_26_30', 99],
            [8, 'USIA_26_30', 97],
            [7, 'USIA_26_30', 95],
            [6, 'USIA_26_30', 92],
            [5, 'USIA_26_30', 90],
            [4, 'USIA_26_30', 87],
            [3, 'USIA_26_30', 85],
            [2, 'USIA_26_30', 83],
            [1, 'USIA_26_30', 80],
            [0, 'USIA_26_30', 78],
            [20, 'USIA_31_35', 126],
            [19, 'USIA_31_35', 123],
            [18, 'USIA_31_35', 121],
            [17, 'USIA_31_35', 119],
            [16, 'USIA_31_35', 117],
            [15, 'USIA_31_35', 114],
            [14, 'USIA_31_35', 112],
            [13, 'USIA_31_35', 110],
            [12, 'USIA_31_35', 108],
            [11, 'USIA_31_35', 105],
            [10, 'USIA_31_35', 103],
            [9, 'USIA_31_35', 101],
            [8, 'USIA_31_35', 98],
            [7, 'USIA_31_35', 96],
            [6, 'USIA_31_35', 94],
            [5, 'USIA_31_35', 92],
            [4, 'USIA_31_35', 89],
            [3, 'USIA_31_35', 87],
            [2, 'USIA_31_35', 85],
            [1, 'USIA_31_35', 83],
            [0, 'USIA_31_35', 80],
            [20, 'USIA_36_40', 127],
            [19, 'USIA_36_40', 125],
            [18, 'USIA_36_40', 122],
            [17, 'USIA_36_40', 120],
            [16, 'USIA_36_40', 118],
            [15, 'USIA_36_40', 115],
            [14, 'USIA_36_40', 113],
            [13, 'USIA_36_40', 111],
            [12, 'USIA_36_40', 109],
            [11, 'USIA_36_40', 106],
            [10, 'USIA_36_40', 104],
            [9, 'USIA_36_40', 102],
            [8, 'USIA_36_40', 100],
            [7, 'USIA_36_40', 97],
            [6, 'USIA_36_40', 95],
            [5, 'USIA_36_40', 93],
            [4, 'USIA_36_40', 90],
            [3, 'USIA_36_40', 88],
            [2, 'USIA_36_40', 86],
            [1, 'USIA_36_40', 84],
            [0, 'USIA_36_40', 81],
            [20, 'USIA_41_45', 127],
            [19, 'USIA_41_45', 125],
            [18, 'USIA_41_45', 123],
            [17, 'USIA_41_45', 121],
            [16, 'USIA_41_45', 118],
            [15, 'USIA_41_45', 116],
            [14, 'USIA_41_45', 114],
            [13, 'USIA_41_45', 112],
            [12, 'USIA_41_45', 110],
            [11, 'USIA_41_45', 107],
            [10, 'USIA_41_45', 105],
            [9, 'USIA_41_45', 103],
            [8, 'USIA_41_45', 101],
            [7, 'USIA_41_45', 98],
            [6, 'USIA_41_45', 96],
            [5, 'USIA_41_45', 94],
            [4, 'USIA_41_45', 92],
            [3, 'USIA_41_45', 90],
            [2, 'USIA_41_45', 87],
            [1, 'USIA_41_45', 85],
            [0, 'USIA_41_45', 83],
            [20, 'USIA_51_60', 132],
            [19, 'USIA_51_60', 130],
            [18, 'USIA_51_60', 127],
            [17, 'USIA_51_60', 125],
            [16, 'USIA_51_60', 123],
            [15, 'USIA_51_60', 120],
            [14, 'USIA_51_60', 118],
            [13, 'USIA_51_60', 116],
            [12, 'USIA_51_60', 113],
            [11, 'USIA_51_60', 111],
            [10, 'USIA_51_60', 109],
            [9, 'USIA_51_60', 106],
            [8, 'USIA_51_60', 104],
            [7, 'USIA_51_60', 102],
            [6, 'USIA_51_60', 99],
            [5, 'USIA_51_60', 97],
            [4, 'USIA_51_60', 95],
            [3, 'USIA_51_60', 92],
            [2, 'USIA_51_60', 90],
            [1, 'USIA_51_60', 88],
            [0, 'USIA_51_60', 85],
        ];
        foreach ($norma as [$rw, $kel, $skor]) {
            NormaKonversi::create(['alat_tes_id' => $alatTes->id, 'dimensi_id' => $dimensiIds['AN'], 'kelompok_segmen' => $kel, 'tahap' => 1, 'skor_mentah_min' => $rw, 'skor_mentah_max' => $rw, 'skor_hasil' => $skor]);
        }
        // Norma GE
        $norma = [
            [20, 'USIA_21_25', 125],
            [19, 'USIA_21_25', 122],
            [18, 'USIA_21_25', 119],
            [17, 'USIA_21_25', 117],
            [16, 'USIA_21_25', 114],
            [15, 'USIA_21_25', 111],
            [14, 'USIA_21_25', 108],
            [13, 'USIA_21_25', 106],
            [12, 'USIA_21_25', 103],
            [11, 'USIA_21_25', 100],
            [10, 'USIA_21_25', 97],
            [9, 'USIA_21_25', 94],
            [8, 'USIA_21_25', 92], // patokan tertulis 82 (salah ketik: RW7=89, RW9=94)
            [7, 'USIA_21_25', 89],
            [6, 'USIA_21_25', 86],
            [5, 'USIA_21_25', 83],
            [4, 'USIA_21_25', 81],
            [3, 'USIA_21_25', 78],
            [2, 'USIA_21_25', 75],
            [1, 'USIA_21_25', 72],
            [0, 'USIA_21_25', 69],
            [20, 'USIA_26_30', 124],
            [19, 'USIA_26_30', 121],
            [18, 'USIA_26_30', 119],
            [17, 'USIA_26_30', 116],
            [16, 'USIA_26_30', 113],
            [15, 'USIA_26_30', 110],
            [14, 'USIA_26_30', 108],
            [13, 'USIA_26_30', 105],
            [12, 'USIA_26_30', 102],
            [11, 'USIA_26_30', 99],
            [10, 'USIA_26_30', 96],
            [9, 'USIA_26_30', 94],
            [8, 'USIA_26_30', 91],
            [7, 'USIA_26_30', 88],
            [6, 'USIA_26_30', 85],
            [5, 'USIA_26_30', 83],
            [4, 'USIA_26_30', 80],
            [3, 'USIA_26_30', 77],
            [2, 'USIA_26_30', 74],
            [1, 'USIA_26_30', 71],
            [0, 'USIA_26_30', 69],
            [20, 'USIA_31_35', 126],
            [19, 'USIA_31_35', 123],
            [18, 'USIA_31_35', 120],
            [17, 'USIA_31_35', 117],
            [16, 'USIA_31_35', 115],
            [15, 'USIA_31_35', 112],
            [14, 'USIA_31_35', 109],
            [13, 'USIA_31_35', 106],
            [12, 'USIA_31_35', 103],
            [11, 'USIA_31_35', 100],
            [10, 'USIA_31_35', 97],
            [9, 'USIA_31_35', 95],
            [8, 'USIA_31_35', 92],
            [7, 'USIA_31_35', 89],
            [6, 'USIA_31_35', 86],
            [5, 'USIA_31_35', 83],
            [4, 'USIA_31_35', 80],
            [3, 'USIA_31_35', 77],
            [2, 'USIA_31_35', 75],
            [1, 'USIA_31_35', 72],
            [0, 'USIA_31_35', 69],
            [20, 'USIA_36_40', 128],
            [19, 'USIA_36_40', 125],
            [18, 'USIA_36_40', 122],
            [17, 'USIA_36_40', 119],
            [16, 'USIA_36_40', 116],
            [15, 'USIA_36_40', 113],
            [14, 'USIA_36_40', 110],
            [13, 'USIA_36_40', 107],
            [12, 'USIA_36_40', 104],
            [11, 'USIA_36_40', 101],
            [10, 'USIA_36_40', 99],
            [9, 'USIA_36_40', 96],
            [8, 'USIA_36_40', 93],
            [7, 'USIA_36_40', 90],
            [6, 'USIA_36_40', 87],
            [5, 'USIA_36_40', 84],
            [4, 'USIA_36_40', 81],
            [3, 'USIA_36_40', 78],
            [2, 'USIA_36_40', 75],
            [1, 'USIA_36_40', 72],
            [0, 'USIA_36_40', 69],
            [20, 'USIA_41_45', 129],
            [19, 'USIA_41_45', 126],
            [18, 'USIA_41_45', 123],
            [17, 'USIA_41_45', 120],
            [16, 'USIA_41_45', 117],
            [15, 'USIA_41_45', 114],
            [14, 'USIA_41_45', 111],
            [13, 'USIA_41_45', 109],
            [12, 'USIA_41_45', 106],
            [11, 'USIA_41_45', 103],
            [10, 'USIA_41_45', 100],
            [9, 'USIA_41_45', 97],
            [8, 'USIA_41_45', 94],
            [7, 'USIA_41_45', 91],
            [6, 'USIA_41_45', 89],
            [5, 'USIA_41_45', 86],
            [4, 'USIA_41_45', 83],
            [3, 'USIA_41_45', 80],
            [2, 'USIA_41_45', 77],
            [1, 'USIA_41_45', 74],
            [0, 'USIA_41_45', 71],
            [20, 'USIA_51_60', 133],
            [19, 'USIA_51_60', 130],
            [18, 'USIA_51_60', 127],
            [17, 'USIA_51_60', 124], // patokan tertulis 127 = RW18 (salah ketik: RW16=121, RW18=127)
            [16, 'USIA_51_60', 121],
            [15, 'USIA_51_60', 118],
            [14, 'USIA_51_60', 115],
            [13, 'USIA_51_60', 112],
            [12, 'USIA_51_60', 109],
            [11, 'USIA_51_60', 106],
            [10, 'USIA_51_60', 103],
            [9, 'USIA_51_60', 100],
            [8, 'USIA_51_60', 97],
            [7, 'USIA_51_60', 94],
            [6, 'USIA_51_60', 91],
            [5, 'USIA_51_60', 89],
            [4, 'USIA_51_60', 86],
            [3, 'USIA_51_60', 83],
            [2, 'USIA_51_60', 80],
            [1, 'USIA_51_60', 77],
            [0, 'USIA_51_60', 74],
        ];
        foreach ($norma as [$rw, $kel, $skor]) {
            NormaKonversi::create(['alat_tes_id' => $alatTes->id, 'dimensi_id' => $dimensiIds['GE'], 'kelompok_segmen' => $kel, 'tahap' => 1, 'skor_mentah_min' => $rw, 'skor_mentah_max' => $rw, 'skor_hasil' => $skor]);
        }
        // Norma ME
        $norma = [
            [20, 'USIA_21_25', 122],
            [19, 'USIA_21_25', 119],
            [18, 'USIA_21_25', 117],
            [17, 'USIA_21_25', 115],
            [16, 'USIA_21_25', 112],
            [15, 'USIA_21_25', 110],
            [14, 'USIA_21_25', 108],
            [13, 'USIA_21_25', 105],
            [12, 'USIA_21_25', 102],
            [11, 'USIA_21_25', 101],
            [10, 'USIA_21_25', 98],
            [9, 'USIA_21_25', 96],
            [8, 'USIA_21_25', 94],
            [7, 'USIA_21_25', 91],
            [6, 'USIA_21_25', 89],
            [5, 'USIA_21_25', 87],
            [4, 'USIA_21_25', 84],
            [3, 'USIA_21_25', 82],
            [2, 'USIA_21_25', 80],
            [1, 'USIA_21_25', 77],
            [0, 'USIA_21_25', 75],
            [20, 'USIA_26_30', 123],
            [19, 'USIA_26_30', 120],
            [18, 'USIA_26_30', 118],
            [17, 'USIA_26_30', 116],
            [16, 'USIA_26_30', 114],
            [15, 'USIA_26_30', 111],
            [14, 'USIA_26_30', 109],
            [13, 'USIA_26_30', 107],
            [12, 'USIA_26_30', 105],
            [11, 'USIA_26_30', 102],
            [10, 'USIA_26_30', 100],
            [9, 'USIA_26_30', 98],
            [8, 'USIA_26_30', 95],
            [7, 'USIA_26_30', 93],
            [6, 'USIA_26_30', 91],
            [5, 'USIA_26_30', 89],
            [4, 'USIA_26_30', 86],
            [3, 'USIA_26_30', 84],
            [2, 'USIA_26_30', 82],
            [1, 'USIA_26_30', 80],
            [0, 'USIA_26_30', 77],
            [20, 'USIA_31_35', 124],
            [19, 'USIA_31_35', 122],
            [18, 'USIA_31_35', 119],
            [17, 'USIA_31_35', 117],
            [16, 'USIA_31_35', 115],
            [15, 'USIA_31_35', 113],
            [14, 'USIA_31_35', 110],
            [13, 'USIA_31_35', 108],
            [12, 'USIA_31_35', 106],
            [11, 'USIA_31_35', 103],
            [10, 'USIA_31_35', 101],
            [9, 'USIA_31_35', 99],
            [8, 'USIA_31_35', 97],
            [7, 'USIA_31_35', 94],
            [6, 'USIA_31_35', 92],
            [5, 'USIA_31_35', 90],
            [4, 'USIA_31_35', 88],
            [3, 'USIA_31_35', 85],
            [2, 'USIA_31_35', 83],
            [1, 'USIA_31_35', 81],
            [0, 'USIA_31_35', 78],
            [20, 'USIA_36_40', 127],
            [19, 'USIA_36_40', 124],
            [18, 'USIA_36_40', 122],
            [17, 'USIA_36_40', 120],
            [16, 'USIA_36_40', 117],
            [15, 'USIA_36_40', 115],
            [14, 'USIA_36_40', 112],
            [13, 'USIA_36_40', 110],
            [12, 'USIA_36_40', 107],
            [11, 'USIA_36_40', 105],
            [10, 'USIA_36_40', 102],
            [9, 'USIA_36_40', 100],
            [8, 'USIA_36_40', 98],
            [7, 'USIA_36_40', 95],
            [6, 'USIA_36_40', 93],
            [5, 'USIA_36_40', 90],
            [4, 'USIA_36_40', 88],
            [3, 'USIA_36_40', 85],
            [2, 'USIA_36_40', 83],
            [1, 'USIA_36_40', 80],
            [0, 'USIA_36_40', 78],
            [20, 'USIA_41_45', 127],
            [19, 'USIA_41_45', 124],
            [18, 'USIA_41_45', 122],
            [17, 'USIA_41_45', 120],
            [16, 'USIA_41_45', 118],
            [15, 'USIA_41_45', 115],
            [14, 'USIA_41_45', 113],
            [13, 'USIA_41_45', 111],
            [12, 'USIA_41_45', 108],
            [11, 'USIA_41_45', 106],
            [10, 'USIA_41_45', 104],
            [9, 'USIA_41_45', 102],
            [8, 'USIA_41_45', 99],
            [7, 'USIA_41_45', 97],
            [6, 'USIA_41_45', 95],
            [5, 'USIA_41_45', 93],
            [4, 'USIA_41_45', 90],
            [3, 'USIA_41_45', 88],
            [2, 'USIA_41_45', 86],
            [1, 'USIA_41_45', 83],
            [0, 'USIA_41_45', 81],
            [20, 'USIA_51_60', 131],
            [19, 'USIA_51_60', 129],
            [18, 'USIA_51_60', 127],
            [17, 'USIA_51_60', 124],
            [16, 'USIA_51_60', 122],
            [15, 'USIA_51_60', 120],
            [14, 'USIA_51_60', 117],
            [13, 'USIA_51_60', 115],
            [12, 'USIA_51_60', 113],
            [11, 'USIA_51_60', 110],
            [10, 'USIA_51_60', 108],
            [9, 'USIA_51_60', 106],
            [8, 'USIA_51_60', 103],
            [7, 'USIA_51_60', 101],
            [6, 'USIA_51_60', 99],
            [5, 'USIA_51_60', 97],
            [4, 'USIA_51_60', 94],
            [3, 'USIA_51_60', 92],
            [2, 'USIA_51_60', 90],
            [1, 'USIA_51_60', 87],
            [0, 'USIA_51_60', 85],
        ];
        foreach ($norma as [$rw, $kel, $skor]) {
            NormaKonversi::create(['alat_tes_id' => $alatTes->id, 'dimensi_id' => $dimensiIds['ME'], 'kelompok_segmen' => $kel, 'tahap' => 1, 'skor_mentah_min' => $rw, 'skor_mentah_max' => $rw, 'skor_hasil' => $skor]);
        }
        // Norma RA
        $norma = [
            [20, 'USIA_21_25', 131],
            [19, 'USIA_21_25', 128],
            [18, 'USIA_21_25', 125],
            [17, 'USIA_21_25', 122],
            [16, 'USIA_21_25', 119],
            [15, 'USIA_21_25', 117],
            [14, 'USIA_21_25', 114],
            [13, 'USIA_21_25', 111],
            [12, 'USIA_21_25', 108],
            [11, 'USIA_21_25', 105],
            [10, 'USIA_21_25', 102],
            [9, 'USIA_21_25', 99],
            [8, 'USIA_21_25', 97],
            [7, 'USIA_21_25', 94],
            [6, 'USIA_21_25', 91],
            [5, 'USIA_21_25', 88],
            [4, 'USIA_21_25', 85],
            [3, 'USIA_21_25', 82],
            [2, 'USIA_21_25', 79],
            [1, 'USIA_21_25', 77],
            [0, 'USIA_21_25', 74],
            [20, 'USIA_26_30', 131],
            [19, 'USIA_26_30', 128],
            [18, 'USIA_26_30', 125],
            [17, 'USIA_26_30', 122],
            [16, 'USIA_26_30', 119],
            [15, 'USIA_26_30', 117],
            [14, 'USIA_26_30', 114],
            [13, 'USIA_26_30', 111],
            [12, 'USIA_26_30', 108],
            [11, 'USIA_26_30', 105],
            [10, 'USIA_26_30', 102],
            [9, 'USIA_26_30', 99],
            [8, 'USIA_26_30', 97],
            [7, 'USIA_26_30', 94],
            [6, 'USIA_26_30', 91],
            [5, 'USIA_26_30', 88],
            [4, 'USIA_26_30', 85],
            [3, 'USIA_26_30', 82],
            [2, 'USIA_26_30', 79],
            [1, 'USIA_26_30', 77],
            [0, 'USIA_26_30', 74],
            [20, 'USIA_31_35', 129],
            [19, 'USIA_31_35', 126],
            [18, 'USIA_31_35', 124],
            [17, 'USIA_31_35', 121],
            [16, 'USIA_31_35', 118],
            [15, 'USIA_31_35', 116],
            [14, 'USIA_31_35', 113],
            [13, 'USIA_31_35', 110],
            [12, 'USIA_31_35', 108],
            [11, 'USIA_31_35', 105],
            [10, 'USIA_31_35', 102],
            [9, 'USIA_31_35', 99],
            [8, 'USIA_31_35', 97],
            [7, 'USIA_31_35', 94],
            [6, 'USIA_31_35', 91],
            [5, 'USIA_31_35', 89],
            [4, 'USIA_31_35', 86],
            [3, 'USIA_31_35', 83],
            [2, 'USIA_31_35', 81],
            [1, 'USIA_31_35', 78],
            [0, 'USIA_31_35', 75],
            [20, 'USIA_36_40', 131],
            [19, 'USIA_36_40', 128],
            [18, 'USIA_36_40', 125],
            [17, 'USIA_36_40', 122],
            [16, 'USIA_36_40', 119],
            [15, 'USIA_36_40', 116],
            [14, 'USIA_36_40', 114],
            [13, 'USIA_36_40', 111],
            [12, 'USIA_36_40', 108],
            [11, 'USIA_36_40', 105],
            [10, 'USIA_36_40', 103],
            [9, 'USIA_36_40', 100],
            [8, 'USIA_36_40', 97],
            [7, 'USIA_36_40', 94],
            [6, 'USIA_36_40', 91],
            [5, 'USIA_36_40', 89],
            [4, 'USIA_36_40', 86],
            [3, 'USIA_36_40', 83],
            [2, 'USIA_36_40', 80],
            [1, 'USIA_36_40', 78],
            [0, 'USIA_36_40', 75],
            [20, 'USIA_41_45', 133],
            [19, 'USIA_41_45', 130],
            [18, 'USIA_41_45', 127],
            [17, 'USIA_41_45', 125],
            [16, 'USIA_41_45', 122],
            [15, 'USIA_41_45', 119],
            [14, 'USIA_41_45', 116],
            [13, 'USIA_41_45', 113],
            [12, 'USIA_41_45', 110],
            [11, 'USIA_41_45', 107],
            [10, 'USIA_41_45', 105],
            [9, 'USIA_41_45', 102],
            [8, 'USIA_41_45', 99],
            [7, 'USIA_41_45', 96],
            [6, 'USIA_41_45', 93],
            [5, 'USIA_41_45', 90],
            [4, 'USIA_41_45', 87],
            [3, 'USIA_41_45', 85],
            [2, 'USIA_41_45', 82],
            [1, 'USIA_41_45', 79],
            [0, 'USIA_41_45', 76],
            [20, 'USIA_51_60', 134],
            [19, 'USIA_51_60', 132],
            [18, 'USIA_51_60', 129],
            [17, 'USIA_51_60', 126],
            [16, 'USIA_51_60', 123],
            [15, 'USIA_51_60', 121],
            [14, 'USIA_51_60', 118],
            [13, 'USIA_51_60', 115],
            [12, 'USIA_51_60', 112],
            [11, 'USIA_51_60', 109],
            [10, 'USIA_51_60', 107],
            [9, 'USIA_51_60', 104],
            [8, 'USIA_51_60', 101],
            [7, 'USIA_51_60', 98],
            [6, 'USIA_51_60', 96],
            [5, 'USIA_51_60', 93],
            [4, 'USIA_51_60', 90],
            [3, 'USIA_51_60', 87],
            [2, 'USIA_51_60', 84],
            [1, 'USIA_51_60', 82],
            [0, 'USIA_51_60', 79],
        ];
        foreach ($norma as [$rw, $kel, $skor]) {
            NormaKonversi::create(['alat_tes_id' => $alatTes->id, 'dimensi_id' => $dimensiIds['RA'], 'kelompok_segmen' => $kel, 'tahap' => 1, 'skor_mentah_min' => $rw, 'skor_mentah_max' => $rw, 'skor_hasil' => $skor]);
        }
        // Norma ZR
        $norma = [
            [20, 'USIA_21_25', 125],
            [19, 'USIA_21_25', 122],
            [18, 'USIA_21_25', 120],
            [17, 'USIA_21_25', 118],
            [16, 'USIA_21_25', 115],
            [15, 'USIA_21_25', 113],
            [14, 'USIA_21_25', 110],
            [13, 'USIA_21_25', 108],
            [12, 'USIA_21_25', 106],
            [11, 'USIA_21_25', 103],
            [10, 'USIA_21_25', 101],
            [9, 'USIA_21_25', 99],
            [8, 'USIA_21_25', 96],
            [7, 'USIA_21_25', 94],
            [6, 'USIA_21_25', 91],
            [5, 'USIA_21_25', 89],
            [4, 'USIA_21_25', 87],
            [3, 'USIA_21_25', 84],
            [2, 'USIA_21_25', 82],
            [1, 'USIA_21_25', 80],
            [0, 'USIA_21_25', 77],
            [20, 'USIA_26_30', 125],
            [19, 'USIA_26_30', 123],
            [18, 'USIA_26_30', 120],
            [17, 'USIA_26_30', 118],
            [16, 'USIA_26_30', 116],
            [15, 'USIA_26_30', 113],
            [14, 'USIA_26_30', 111],
            [13, 'USIA_26_30', 109],
            [12, 'USIA_26_30', 107],
            [11, 'USIA_26_30', 104],
            [10, 'USIA_26_30', 102],
            [9, 'USIA_26_30', 100],
            [8, 'USIA_26_30', 97],
            [7, 'USIA_26_30', 95],
            [6, 'USIA_26_30', 93],
            [5, 'USIA_26_30', 90],
            [4, 'USIA_26_30', 88],
            [3, 'USIA_26_30', 86],
            [2, 'USIA_26_30', 83],
            [1, 'USIA_26_30', 81],
            [0, 'USIA_26_30', 79],
            [20, 'USIA_31_35', 127],
            [19, 'USIA_31_35', 125],
            [18, 'USIA_31_35', 122],
            [17, 'USIA_31_35', 120],
            [16, 'USIA_31_35', 117],
            [15, 'USIA_31_35', 115],
            [14, 'USIA_31_35', 113],
            [13, 'USIA_31_35', 110],
            [12, 'USIA_31_35', 108],
            [11, 'USIA_31_35', 105],
            [10, 'USIA_31_35', 103],
            [9, 'USIA_31_35', 101],
            [8, 'USIA_31_35', 98],
            [7, 'USIA_31_35', 96],
            [6, 'USIA_31_35', 94],
            [5, 'USIA_31_35', 91],
            [4, 'USIA_31_35', 89],
            [3, 'USIA_31_35', 86],
            [2, 'USIA_31_35', 84],
            [1, 'USIA_31_35', 82],
            [0, 'USIA_31_35', 79],
            [20, 'USIA_36_40', 126],
            [19, 'USIA_36_40', 124],
            [18, 'USIA_36_40', 121],
            [17, 'USIA_36_40', 119],
            [16, 'USIA_36_40', 117],
            [15, 'USIA_36_40', 115],
            [14, 'USIA_36_40', 112],
            [13, 'USIA_36_40', 110],
            [12, 'USIA_36_40', 108],
            [11, 'USIA_36_40', 106],
            [10, 'USIA_36_40', 104],
            [9, 'USIA_36_40', 101],
            [8, 'USIA_36_40', 99],
            [7, 'USIA_36_40', 97],
            [6, 'USIA_36_40', 95],
            [5, 'USIA_36_40', 92],
            [4, 'USIA_36_40', 90],
            [3, 'USIA_36_40', 88],
            [2, 'USIA_36_40', 86],
            [1, 'USIA_36_40', 84],
            [0, 'USIA_36_40', 81],
            [20, 'USIA_41_45', 129],
            [19, 'USIA_41_45', 126],
            [18, 'USIA_41_45', 124],
            [17, 'USIA_41_45', 121],
            [16, 'USIA_41_45', 119],
            [15, 'USIA_41_45', 117],
            [14, 'USIA_41_45', 114],
            [13, 'USIA_41_45', 112],
            [12, 'USIA_41_45', 110],
            [11, 'USIA_41_45', 107],
            [10, 'USIA_41_45', 105],
            [9, 'USIA_41_45', 102],
            [8, 'USIA_41_45', 100],
            [7, 'USIA_41_45', 98],
            [6, 'USIA_41_45', 95],
            [5, 'USIA_41_45', 93],
            [4, 'USIA_41_45', 90],
            [3, 'USIA_41_45', 88],
            [2, 'USIA_41_45', 86],
            [1, 'USIA_41_45', 83],
            [0, 'USIA_41_45', 81],
            [20, 'USIA_51_60', 130],
            [19, 'USIA_51_60', 128],
            [18, 'USIA_51_60', 126],
            [17, 'USIA_51_60', 123],
            [16, 'USIA_51_60', 121],
            [15, 'USIA_51_60', 119],
            [14, 'USIA_51_60', 116],
            [13, 'USIA_51_60', 114],
            [12, 'USIA_51_60', 112],
            [11, 'USIA_51_60', 109],
            [10, 'USIA_51_60', 107],
            [9, 'USIA_51_60', 105],
            [8, 'USIA_51_60', 102],
            [7, 'USIA_51_60', 100],
            [6, 'USIA_51_60', 98],
            [5, 'USIA_51_60', 95],
            [4, 'USIA_51_60', 93],
            [3, 'USIA_51_60', 91],
            [2, 'USIA_51_60', 88],
            [1, 'USIA_51_60', 86],
            [0, 'USIA_51_60', 84],
        ];
        foreach ($norma as [$rw, $kel, $skor]) {
            NormaKonversi::create(['alat_tes_id' => $alatTes->id, 'dimensi_id' => $dimensiIds['ZR'], 'kelompok_segmen' => $kel, 'tahap' => 1, 'skor_mentah_min' => $rw, 'skor_mentah_max' => $rw, 'skor_hasil' => $skor]);
        }
        // Norma FA
        $norma = [
            [20, 'USIA_21_25', 127],
            [19, 'USIA_21_25', 124],
            [18, 'USIA_21_25', 121],
            [17, 'USIA_21_25', 119],
            [16, 'USIA_21_25', 116],
            [15, 'USIA_21_25', 113],
            [14, 'USIA_21_25', 110],
            [13, 'USIA_21_25', 107],
            [12, 'USIA_21_25', 104],
            [11, 'USIA_21_25', 101],
            [10, 'USIA_21_25', 99],
            [9, 'USIA_21_25', 96],
            [8, 'USIA_21_25', 93],
            [7, 'USIA_21_25', 90],
            [6, 'USIA_21_25', 87],
            [5, 'USIA_21_25', 84],
            [4, 'USIA_21_25', 81],
            [3, 'USIA_21_25', 79],
            [2, 'USIA_21_25', 76],
            [1, 'USIA_21_25', 73],
            [0, 'USIA_21_25', 70],
            [20, 'USIA_26_30', 128],
            [19, 'USIA_26_30', 125],
            [18, 'USIA_26_30', 122],
            [17, 'USIA_26_30', 119],
            [16, 'USIA_26_30', 116],
            [15, 'USIA_26_30', 113],
            [14, 'USIA_26_30', 111],
            [13, 'USIA_26_30', 108],
            [12, 'USIA_26_30', 105],
            [11, 'USIA_26_30', 102],
            [10, 'USIA_26_30', 99],
            [9, 'USIA_26_30', 96],
            [8, 'USIA_26_30', 93],
            [7, 'USIA_26_30', 91],
            [6, 'USIA_26_30', 88],
            [5, 'USIA_26_30', 85],
            [4, 'USIA_26_30', 82],
            [3, 'USIA_26_30', 79],
            [2, 'USIA_26_30', 76],
            [1, 'USIA_26_30', 73],
            [0, 'USIA_26_30', 71],
            [20, 'USIA_31_35', 129],
            [19, 'USIA_31_35', 126],
            [18, 'USIA_31_35', 123],
            [17, 'USIA_31_35', 120],
            [16, 'USIA_31_35', 118],
            [15, 'USIA_31_35', 115],
            [14, 'USIA_31_35', 112],
            [13, 'USIA_31_35', 109],
            [12, 'USIA_31_35', 106],
            [11, 'USIA_31_35', 104],
            [10, 'USIA_31_35', 101],
            [9, 'USIA_31_35', 98],
            [8, 'USIA_31_35', 95],
            [7, 'USIA_31_35', 93],
            [6, 'USIA_31_35', 90],
            [5, 'USIA_31_35', 87],
            [4, 'USIA_31_35', 84],
            [3, 'USIA_31_35', 81],
            [2, 'USIA_31_35', 79],
            [1, 'USIA_31_35', 76],
            [0, 'USIA_31_35', 73],
            [20, 'USIA_36_40', 128],
            [19, 'USIA_36_40', 126],
            [18, 'USIA_36_40', 123],
            [17, 'USIA_36_40', 121],
            [16, 'USIA_36_40', 118],
            [15, 'USIA_36_40', 115],
            [14, 'USIA_36_40', 113],
            [13, 'USIA_36_40', 110],
            [12, 'USIA_36_40', 108],
            [11, 'USIA_36_40', 105],
            [10, 'USIA_36_40', 103],
            [9, 'USIA_36_40', 100],
            [8, 'USIA_36_40', 97],
            [7, 'USIA_36_40', 95],
            [6, 'USIA_36_40', 92],
            [5, 'USIA_36_40', 90],
            [4, 'USIA_36_40', 87],
            [3, 'USIA_36_40', 85],
            [2, 'USIA_36_40', 82],
            [1, 'USIA_36_40', 79],
            [0, 'USIA_36_40', 77],
            [20, 'USIA_41_45', 129],
            [19, 'USIA_41_45', 127],
            [18, 'USIA_41_45', 124],
            [17, 'USIA_41_45', 122],
            [16, 'USIA_41_45', 119],
            [15, 'USIA_41_45', 117],
            [14, 'USIA_41_45', 114],
            [13, 'USIA_41_45', 112],
            [12, 'USIA_41_45', 109],
            [11, 'USIA_41_45', 106],
            [10, 'USIA_41_45', 104],
            [9, 'USIA_41_45', 101],
            [8, 'USIA_41_45', 99],
            [7, 'USIA_41_45', 96],
            [6, 'USIA_41_45', 94],
            [5, 'USIA_41_45', 91],
            [4, 'USIA_41_45', 88],
            [3, 'USIA_41_45', 86],
            [2, 'USIA_41_45', 83],
            [1, 'USIA_41_45', 81],
            [0, 'USIA_41_45', 78],
            [20, 'USIA_51_60', 134],
            [19, 'USIA_51_60', 132],
            [18, 'USIA_51_60', 129],
            [17, 'USIA_51_60', 126],
            [16, 'USIA_51_60', 124],
            [15, 'USIA_51_60', 121],
            [14, 'USIA_51_60', 118],
            [13, 'USIA_51_60', 116],
            [12, 'USIA_51_60', 113],
            [11, 'USIA_51_60', 111],
            [10, 'USIA_51_60', 108],
            [9, 'USIA_51_60', 105],
            [8, 'USIA_51_60', 103],
            [7, 'USIA_51_60', 100],
            [6, 'USIA_51_60', 97],
            [5, 'USIA_51_60', 95],
            [4, 'USIA_51_60', 92],
            [3, 'USIA_51_60', 89],
            [2, 'USIA_51_60', 87],
            [1, 'USIA_51_60', 84],
            [0, 'USIA_51_60', 82],
        ];
        foreach ($norma as [$rw, $kel, $skor]) {
            NormaKonversi::create(['alat_tes_id' => $alatTes->id, 'dimensi_id' => $dimensiIds['FA'], 'kelompok_segmen' => $kel, 'tahap' => 1, 'skor_mentah_min' => $rw, 'skor_mentah_max' => $rw, 'skor_hasil' => $skor]);
        }
        // Norma WU
        $norma = [
            [20, 'USIA_21_25', 129],
            [19, 'USIA_21_25', 126],
            [18, 'USIA_21_25', 123],
            [17, 'USIA_21_25', 120],
            [16, 'USIA_21_25', 117],
            [15, 'USIA_21_25', 115],
            [14, 'USIA_21_25', 112],
            [13, 'USIA_21_25', 109],
            [12, 'USIA_21_25', 106],
            [11, 'USIA_21_25', 103],
            [10, 'USIA_21_25', 100],
            [9, 'USIA_21_25', 97],
            [8, 'USIA_21_25', 95],
            [7, 'USIA_21_25', 92],
            [6, 'USIA_21_25', 89],
            [5, 'USIA_21_25', 86],
            [4, 'USIA_21_25', 83],
            [3, 'USIA_21_25', 80],
            [2, 'USIA_21_25', 77],
            [1, 'USIA_21_25', 75],
            [0, 'USIA_21_25', 72],
            [20, 'USIA_26_30', 131],
            [19, 'USIA_26_30', 128],
            [18, 'USIA_26_30', 125],
            [17, 'USIA_26_30', 122],
            [16, 'USIA_26_30', 119],
            [15, 'USIA_26_30', 116],
            [14, 'USIA_26_30', 113],
            [13, 'USIA_26_30', 110],
            [12, 'USIA_26_30', 107],
            [11, 'USIA_26_30', 104],
            [10, 'USIA_26_30', 101],
            [9, 'USIA_26_30', 99],
            [8, 'USIA_26_30', 96],
            [7, 'USIA_26_30', 93],
            [6, 'USIA_26_30', 90],
            [5, 'USIA_26_30', 87],
            [4, 'USIA_26_30', 84],
            [3, 'USIA_26_30', 81],
            [2, 'USIA_26_30', 78],
            [1, 'USIA_26_30', 75],
            [0, 'USIA_26_30', 72],
            [20, 'USIA_31_35', 130],
            [19, 'USIA_31_35', 127],
            [18, 'USIA_31_35', 124],
            [17, 'USIA_31_35', 122],
            [16, 'USIA_31_35', 119],
            [15, 'USIA_31_35', 116],
            [14, 'USIA_31_35', 113],
            [13, 'USIA_31_35', 111],
            [12, 'USIA_31_35', 108],
            [11, 'USIA_31_35', 105],
            [10, 'USIA_31_35', 102],
            [9, 'USIA_31_35', 99],
            [8, 'USIA_31_35', 97],
            [7, 'USIA_31_35', 94],
            [6, 'USIA_31_35', 91],
            [5, 'USIA_31_35', 88],
            [4, 'USIA_31_35', 86],
            [3, 'USIA_31_35', 83],
            [2, 'USIA_31_35', 80],
            [1, 'USIA_31_35', 77],
            [0, 'USIA_31_35', 74],
            [20, 'USIA_36_40', 132],
            [19, 'USIA_36_40', 129],
            [18, 'USIA_36_40', 126],
            [17, 'USIA_36_40', 123],
            [16, 'USIA_36_40', 121],
            [15, 'USIA_36_40', 118],
            [14, 'USIA_36_40', 115],
            [13, 'USIA_36_40', 112],
            [12, 'USIA_36_40', 109],
            [11, 'USIA_36_40', 107],
            [10, 'USIA_36_40', 104],
            [9, 'USIA_36_40', 101],
            [8, 'USIA_36_40', 98],
            [7, 'USIA_36_40', 96],
            [6, 'USIA_36_40', 93],
            [5, 'USIA_36_40', 90],
            [4, 'USIA_36_40', 87],
            [3, 'USIA_36_40', 84],
            [2, 'USIA_36_40', 82],
            [1, 'USIA_36_40', 79],
            [0, 'USIA_36_40', 76],
            [20, 'USIA_41_45', 132],
            [19, 'USIA_41_45', 129],
            [18, 'USIA_41_45', 126],
            [17, 'USIA_41_45', 124],
            [16, 'USIA_41_45', 121],
            [15, 'USIA_41_45', 118],
            [14, 'USIA_41_45', 115],
            [13, 'USIA_41_45', 113],
            [12, 'USIA_41_45', 110],
            [11, 'USIA_41_45', 107],
            [10, 'USIA_41_45', 105],
            [9, 'USIA_41_45', 102],
            [8, 'USIA_41_45', 99],
            [7, 'USIA_41_45', 96],
            [6, 'USIA_41_45', 94],
            [5, 'USIA_41_45', 91],
            [4, 'USIA_41_45', 88],
            [3, 'USIA_41_45', 86],
            [2, 'USIA_41_45', 83],
            [1, 'USIA_41_45', 80],
            [0, 'USIA_41_45', 78],
            [20, 'USIA_51_60', 136],
            [19, 'USIA_51_60', 133],
            [18, 'USIA_51_60', 131],
            [17, 'USIA_51_60', 128],
            [16, 'USIA_51_60', 125],
            [15, 'USIA_51_60', 122],
            [14, 'USIA_51_60', 119],
            [13, 'USIA_51_60', 117],
            [12, 'USIA_51_60', 114],
            [11, 'USIA_51_60', 111],
            [10, 'USIA_51_60', 108],
            [9, 'USIA_51_60', 106],
            [8, 'USIA_51_60', 102],
            [7, 'USIA_51_60', 100],
            [6, 'USIA_51_60', 97],
            [5, 'USIA_51_60', 94],
            [4, 'USIA_51_60', 92],
            [3, 'USIA_51_60', 89],
            [2, 'USIA_51_60', 86],
            [1, 'USIA_51_60', 83],
            [0, 'USIA_51_60', 81],
        ];
        foreach ($norma as [$rw, $kel, $skor]) {
            NormaKonversi::create(['alat_tes_id' => $alatTes->id, 'dimensi_id' => $dimensiIds['WU'], 'kelompok_segmen' => $kel, 'tahap' => 1, 'skor_mentah_min' => $rw, 'skor_mentah_max' => $rw, 'skor_hasil' => $skor]);
        }
        // Norma IQ (JUMLAH) per usia
        $normaIQ = [
            [171, 180, 'USIA_21_25', 132],
            [161, 170, 'USIA_21_25', 128],
            [151, 160, 'USIA_21_25', 124],
            [141, 150, 'USIA_21_25', 120],
            [131, 140, 'USIA_21_25', 117],
            [121, 130, 'USIA_21_25', 113],
            [111, 120, 'USIA_21_25', 109],
            [101, 110, 'USIA_21_25', 105],
            [91, 100, 'USIA_21_25', 101],
            [81, 90, 'USIA_21_25', 97],
            [71, 80, 'USIA_21_25', 93],
            [61, 70, 'USIA_21_25', 90],
            [51, 60, 'USIA_21_25', 86],
            [41, 50, 'USIA_21_25', 82],
            [31, 40, 'USIA_21_25', 78],
            [21, 30, 'USIA_21_25', 74],
            [11, 20, 'USIA_21_25', 70],
            [1, 10, 'USIA_21_25', 67],
            [171, 180, 'USIA_26_30', 133],
            [161, 170, 'USIA_26_30', 129],
            [151, 160, 'USIA_26_30', 125],
            [141, 150, 'USIA_26_30', 121],
            [131, 140, 'USIA_26_30', 117],
            [121, 130, 'USIA_26_30', 113],
            [111, 120, 'USIA_26_30', 110],
            [101, 110, 'USIA_26_30', 106],
            [91, 100, 'USIA_26_30', 102],
            [81, 90, 'USIA_26_30', 98],
            [71, 80, 'USIA_26_30', 94],
            [61, 70, 'USIA_26_30', 90],
            [51, 60, 'USIA_26_30', 87],
            [41, 50, 'USIA_26_30', 83],
            [31, 40, 'USIA_26_30', 79],
            [21, 30, 'USIA_26_30', 75],
            [11, 20, 'USIA_26_30', 71],
            [1, 10, 'USIA_26_30', 67],
            [171, 180, 'USIA_31_35', 133],
            [161, 170, 'USIA_31_35', 129],
            [151, 160, 'USIA_31_35', 125],
            [141, 150, 'USIA_31_35', 121],
            [131, 140, 'USIA_31_35', 117],
            [121, 130, 'USIA_31_35', 113],
            [111, 120, 'USIA_31_35', 110],
            [101, 110, 'USIA_31_35', 106],
            [91, 100, 'USIA_31_35', 102],
            [81, 90, 'USIA_31_35', 98],
            [71, 80, 'USIA_31_35', 94],
            [61, 70, 'USIA_31_35', 90],
            [51, 60, 'USIA_31_35', 87],
            [41, 50, 'USIA_31_35', 83],
            [31, 40, 'USIA_31_35', 79],
            [21, 30, 'USIA_31_35', 75],
            [11, 20, 'USIA_31_35', 71],
            [1, 10, 'USIA_31_35', 67],
            [171, 180, 'USIA_36_40', 132],
            [161, 170, 'USIA_36_40', 128],
            [151, 160, 'USIA_36_40', 125],
            [141, 150, 'USIA_36_40', 121],
            [131, 140, 'USIA_36_40', 118],
            [121, 130, 'USIA_36_40', 114],
            [111, 120, 'USIA_36_40', 111],
            [101, 110, 'USIA_36_40', 108],
            [91, 100, 'USIA_36_40', 104],
            [81, 90, 'USIA_36_40', 101],
            [71, 80, 'USIA_36_40', 97],
            [61, 70, 'USIA_36_40', 94],
            [51, 60, 'USIA_36_40', 90],
            [41, 50, 'USIA_36_40', 87],
            [31, 40, 'USIA_36_40', 83],
            [21, 30, 'USIA_36_40', 80],
            [11, 20, 'USIA_36_40', 77],
            [1, 10, 'USIA_36_40', 73],
            [171, 180, 'USIA_41_45', 133],
            [161, 170, 'USIA_41_45', 130],
            [151, 160, 'USIA_41_45', 127],
            [141, 150, 'USIA_41_45', 123],
            [131, 140, 'USIA_41_45', 120],
            [121, 130, 'USIA_41_45', 116],
            [111, 120, 'USIA_41_45', 113],
            [101, 110, 'USIA_41_45', 108],
            [91, 100, 'USIA_41_45', 106],
            [81, 90, 'USIA_41_45', 102],
            [71, 80, 'USIA_41_45', 99],
            [61, 70, 'USIA_41_45', 96],
            [51, 60, 'USIA_41_45', 92],
            [41, 50, 'USIA_41_45', 89],
            [31, 40, 'USIA_41_45', 85],
            [21, 30, 'USIA_41_45', 82],
            [11, 20, 'USIA_41_45', 78],
            [1, 10, 'USIA_41_45', 75],
            [171, 180, 'USIA_51_60', 136],
            [161, 170, 'USIA_51_60', 133],
            [151, 160, 'USIA_51_60', 130],
            [141, 150, 'USIA_51_60', 126],
            [131, 140, 'USIA_51_60', 123],
            [121, 130, 'USIA_51_60', 120],
            [111, 120, 'USIA_51_60', 116],
            [101, 110, 'USIA_51_60', 113],
            [91, 100, 'USIA_51_60', 110],
            [81, 90, 'USIA_51_60', 106],
            [71, 80, 'USIA_51_60', 103],
            [61, 70, 'USIA_51_60', 100],
            [51, 60, 'USIA_51_60', 96],
            [41, 50, 'USIA_51_60', 93],
            [31, 40, 'USIA_51_60', 90],
            [21, 30, 'USIA_51_60', 86],
            [11, 20, 'USIA_51_60', 83],
            [1, 10, 'USIA_51_60', 80],
        ];
        foreach ($normaIQ as [$min, $max, $kel, $iq]) {
            NormaKonversi::create(['alat_tes_id' => $alatTes->id, 'dimensi_id' => $dimensiIds['IQ'], 'kelompok_segmen' => $kel, 'tahap' => 1, 'skor_mentah_min' => $min, 'skor_mentah_max' => $max, 'skor_hasil' => $iq]);
        }
        // Tahap 2: sheet "Norma IQ" (Sofware IST.xlsx) — SW total (hasil tahap 1) → IQ, berlaku semua usia.
        foreach (self::NORMA_SW_KE_IQ as $sw => $iq) {
            NormaKonversi::create(['alat_tes_id' => $alatTes->id, 'dimensi_id' => $dimensiIds['IQ'], 'kelompok_segmen' => 'default', 'tahap' => 2, 'skor_mentah_min' => $sw, 'skor_mentah_max' => $sw, 'skor_hasil' => $iq]);
        }
        $this->command->info('Norma selesai');

        // 4. SOAL - Hapus lama
        $soalIds = Soal::where('alat_tes_id', $alatTes->id)->pluck('id');
        $opsiIds = OpsiJawaban::whereIn('soal_id', $soalIds)->pluck('id');
        DB::statement('SET FOREIGN_KEY_CHECKS=0');
        BobotOpsiDimensi::whereIn('opsi_jawaban_id', $opsiIds)->delete();
        OpsiJawaban::whereIn('soal_id', $soalIds)->delete();
        Soal::where('alat_tes_id', $alatTes->id)->delete();
        DB::statement('SET FOREIGN_KEY_CHECKS=1');
        // SE
        $soal = Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 1, 'teks_soal' => 'Pengaruh seseorang terhadap orang lain seharusnya bergantung pada .....', 'tipe_format' => 'pilihan_ganda', 'kunci_jawaban' => 'e', 'urutan' => 1]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'kekuasaan', 'urutan' => 1]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'bujukan', 'urutan' => 2]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'kekayaan', 'urutan' => 3]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'keberanian', 'urutan' => 4]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'kewibawaan', 'urutan' => 5]);
        $soal = Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 2, 'teks_soal' => 'Lawannya hemat ialah ......', 'tipe_format' => 'pilihan_ganda', 'kunci_jawaban' => 'c', 'urutan' => 2]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'murah', 'urutan' => 1]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'kikir', 'urutan' => 2]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'boros', 'urutan' => 3]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'bernilai', 'urutan' => 4]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'kaya', 'urutan' => 5]);
        $soal = Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 3, 'teks_soal' => '........ tidak termasuk cuaca', 'tipe_format' => 'pilihan_ganda', 'kunci_jawaban' => 'd', 'urutan' => 3]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'angin puyuh', 'urutan' => 1]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'halilintar', 'urutan' => 2]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'salju', 'urutan' => 3]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'gempa bumi', 'urutan' => 4]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'kabut', 'urutan' => 5]);
        $soal = Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 4, 'teks_soal' => 'Lawannya setia ialah ......', 'tipe_format' => 'pilihan_ganda', 'kunci_jawaban' => 'd', 'urutan' => 4]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'cinta', 'urutan' => 1]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'benci', 'urutan' => 2]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'persahabatan', 'urutan' => 3]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'khianat', 'urutan' => 4]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'permusuhan', 'urutan' => 5]);
        $soal = Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 5, 'teks_soal' => 'Seekor kuda selalu mempunyai ......', 'tipe_format' => 'pilihan_ganda', 'kunci_jawaban' => 'd', 'urutan' => 5]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'kandang', 'urutan' => 1]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'ladam', 'urutan' => 2]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'pelana', 'urutan' => 3]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'kuku', 'urutan' => 4]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'surai', 'urutan' => 5]);
        $soal = Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 6, 'teks_soal' => 'Seorang paman ...... lebih tua dari kemenakannya.', 'tipe_format' => 'pilihan_ganda', 'kunci_jawaban' => 'b', 'urutan' => 6]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'jarang', 'urutan' => 1]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'biasanya', 'urutan' => 2]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'selalu', 'urutan' => 3]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'tidak pernah', 'urutan' => 4]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'kadang-kadang', 'urutan' => 5]);
        $soal = Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 7, 'teks_soal' => 'Pada jumlah yang sama, nilai kalori yang tertinggi terdapat pada ......', 'tipe_format' => 'pilihan_ganda', 'kunci_jawaban' => 'c', 'urutan' => 7]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'ikan', 'urutan' => 1]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'daging', 'urutan' => 2]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'lemak', 'urutan' => 3]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'tahu', 'urutan' => 4]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'sayuran', 'urutan' => 5]);
        $soal = Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 8, 'teks_soal' => 'Pada suatu pertandingan selalu terdapat ......', 'tipe_format' => 'pilihan_ganda', 'kunci_jawaban' => 'a', 'urutan' => 8]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'lawan', 'urutan' => 1]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'wasit', 'urutan' => 2]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'penonton', 'urutan' => 3]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'sorak', 'urutan' => 4]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'kemenangan', 'urutan' => 5]);
        $soal = Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 9, 'teks_soal' => 'Suatu pernyataan yang belum dipastikan dikatakan sebagai pernyataan yang .....', 'tipe_format' => 'pilihan_ganda', 'kunci_jawaban' => 'e', 'urutan' => 9]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'paradoks', 'urutan' => 1]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'tergesa-gesa', 'urutan' => 2]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'mempunyai arti rangkap', 'urutan' => 3]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'menyesatkan', 'urutan' => 4]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'hipotesis', 'urutan' => 5]);
        $soal = Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 10, 'teks_soal' => 'Pada sepatu selalu terdapat ......', 'tipe_format' => 'pilihan_ganda', 'kunci_jawaban' => 'b', 'urutan' => 10]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'kulit', 'urutan' => 1]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'sol', 'urutan' => 2]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'tali sepatu', 'urutan' => 3]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'gesper', 'urutan' => 4]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'lidah', 'urutan' => 5]);
        $soal = Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 11, 'teks_soal' => 'Suatu ...... tidak menyangkut persoalan pencegahan kecelakaan.', 'tipe_format' => 'pilihan_ganda', 'kunci_jawaban' => 'c', 'urutan' => 11]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'lampu lalu lintas', 'urutan' => 1]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'kacamata pelindung', 'urutan' => 2]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'kotak PPPK', 'urutan' => 3]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'tanda peringatan', 'urutan' => 4]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'palang kereta api', 'urutan' => 5]);
        $soal = Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 12, 'teks_soal' => 'Mata uang logam Rp 50 tahun 1991, garis tengahnya ialah ...... mm.', 'tipe_format' => 'pilihan_ganda', 'kunci_jawaban' => 'd', 'urutan' => 12]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '17', 'urutan' => 1]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '29', 'urutan' => 2]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '25', 'urutan' => 3]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '20', 'urutan' => 4]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '15', 'urutan' => 5]);
        $soal = Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 13, 'teks_soal' => 'Seseorang yang bersikap menyangsikan setiap kemajuan ialah seorang yang .....', 'tipe_format' => 'pilihan_ganda', 'kunci_jawaban' => 'd', 'urutan' => 13]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'demokratis', 'urutan' => 1]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'radikal', 'urutan' => 2]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'liberal', 'urutan' => 3]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'konservatif', 'urutan' => 4]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'anarkis', 'urutan' => 5]);
        $soal = Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 14, 'teks_soal' => 'Lawannya tidak pernah ialah ......', 'tipe_format' => 'pilihan_ganda', 'kunci_jawaban' => 'e', 'urutan' => 14]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'sering', 'urutan' => 1]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'kadang-kadang', 'urutan' => 2]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'jarang', 'urutan' => 3]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'kerap kali', 'urutan' => 4]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'selalu', 'urutan' => 5]);
        $soal = Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 15, 'teks_soal' => 'Jarak antara Jakarta dan Surabaya kira-kira ...... Km', 'tipe_format' => 'pilihan_ganda', 'kunci_jawaban' => 'c', 'urutan' => 15]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '650', 'urutan' => 1]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '1000', 'urutan' => 2]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '800', 'urutan' => 3]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '600', 'urutan' => 4]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '950', 'urutan' => 5]);
        $soal = Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 16, 'teks_soal' => 'Untuk dapat membuat nada yang rendah dan mendalam, kita memerlukan banyak .....', 'tipe_format' => 'pilihan_ganda', 'kunci_jawaban' => 'a', 'urutan' => 16]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'kekuatan', 'urutan' => 1]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'peranan', 'urutan' => 2]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'ayunan', 'urutan' => 3]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'berat', 'urutan' => 4]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'suara', 'urutan' => 5]);
        $soal = Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 17, 'teks_soal' => 'Ayah ...... lebih berpengalaman dari pada anaknya', 'tipe_format' => 'pilihan_ganda', 'kunci_jawaban' => 'b', 'urutan' => 17]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'selalu', 'urutan' => 1]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'biasanya', 'urutan' => 2]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'jauh', 'urutan' => 3]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'jarang', 'urutan' => 4]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'pada dasarnya', 'urutan' => 5]);
        $soal = Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 18, 'teks_soal' => 'Diantara kota-kota berikut ini, maka kota ..... letaknya paling selatan.', 'tipe_format' => 'pilihan_ganda', 'kunci_jawaban' => 'e', 'urutan' => 18]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'Jakarta', 'urutan' => 1]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'Bandung', 'urutan' => 2]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'Cirebon', 'urutan' => 3]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'Semarang', 'urutan' => 4]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'Surabaya', 'urutan' => 5]);
        $soal = Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 19, 'teks_soal' => 'Jika kita mengetahui jumlah presentase nomor-nomor lotere yang tidak menang, maka kita dapat menghitung .....', 'tipe_format' => 'pilihan_ganda', 'kunci_jawaban' => 'c', 'urutan' => 19]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'jumlah nomor yang menang', 'urutan' => 1]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'pajak lotere', 'urutan' => 2]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'kemungkinan menang', 'urutan' => 3]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'jumlah pengikut', 'urutan' => 4]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'tinggi keuntungan', 'urutan' => 5]);
        $soal = Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 20, 'teks_soal' => 'Seorang anak yang berumur 10 tahun tingginya rata-rata ...... cm', 'tipe_format' => 'pilihan_ganda', 'kunci_jawaban' => 'b', 'urutan' => 20]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '150', 'urutan' => 1]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '130', 'urutan' => 2]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '110', 'urutan' => 3]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '105', 'urutan' => 4]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '115', 'urutan' => 5]);
        // WA
        $soal = Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 21, 'teks_soal' => 'Pilih kata yang TIDAK memiliki kesamaan dengan keempat kata lainnya:', 'tipe_format' => 'pilihan_ganda', 'kunci_jawaban' => 'b', 'urutan' => 21]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'lingkungan', 'urutan' => 1]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'panah', 'urutan' => 2]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'elips', 'urutan' => 3]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'busur', 'urutan' => 4]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'lengkungan', 'urutan' => 5]);
        $soal = Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 22, 'teks_soal' => 'Pilih kata yang TIDAK memiliki kesamaan:', 'tipe_format' => 'pilihan_ganda', 'kunci_jawaban' => 'b', 'urutan' => 22]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'mengetuk', 'urutan' => 1]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'memaki', 'urutan' => 2]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'menjahit', 'urutan' => 3]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'menggergaji', 'urutan' => 4]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'memukul', 'urutan' => 5]);
        $soal = Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 23, 'teks_soal' => 'Pilih kata yang TIDAK memiliki kesamaan:', 'tipe_format' => 'pilihan_ganda', 'kunci_jawaban' => 'd', 'urutan' => 23]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'lebar', 'urutan' => 1]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'keliling', 'urutan' => 2]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'luas', 'urutan' => 3]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'isi', 'urutan' => 4]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'panjang', 'urutan' => 5]);
        $soal = Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 24, 'teks_soal' => 'Pilih kata yang TIDAK memiliki kesamaan:', 'tipe_format' => 'pilihan_ganda', 'kunci_jawaban' => 'c', 'urutan' => 24]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'mengikat', 'urutan' => 1]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'menyatukan', 'urutan' => 2]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'melepaskan', 'urutan' => 3]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'mengaitkan', 'urutan' => 4]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'melekatkan', 'urutan' => 5]);
        $soal = Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 25, 'teks_soal' => 'Pilih kata yang TIDAK memiliki kesamaan:', 'tipe_format' => 'pilihan_ganda', 'kunci_jawaban' => 'c', 'urutan' => 25]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'arah', 'urutan' => 1]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'timur', 'urutan' => 2]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'perjalanan', 'urutan' => 3]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'tujuan', 'urutan' => 4]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'selatan', 'urutan' => 5]);
        $soal = Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 26, 'teks_soal' => 'Pilih kata yang TIDAK memiliki kesamaan:', 'tipe_format' => 'pilihan_ganda', 'kunci_jawaban' => 'c', 'urutan' => 26]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'jarak', 'urutan' => 1]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'perpisahan', 'urutan' => 2]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'tugas', 'urutan' => 3]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'batas', 'urutan' => 4]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'perceraian', 'urutan' => 5]);
        $soal = Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 27, 'teks_soal' => 'Pilih kata yang TIDAK memiliki kesamaan:', 'tipe_format' => 'pilihan_ganda', 'kunci_jawaban' => 'c', 'urutan' => 27]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'saringan', 'urutan' => 1]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'kelambu', 'urutan' => 2]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'payung', 'urutan' => 3]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'tapisan', 'urutan' => 4]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'jala', 'urutan' => 5]);
        $soal = Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 28, 'teks_soal' => 'Pilih kata yang TIDAK memiliki kesamaan:', 'tipe_format' => 'pilihan_ganda', 'kunci_jawaban' => 'd', 'urutan' => 28]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'putih', 'urutan' => 1]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'pucat', 'urutan' => 2]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'buram', 'urutan' => 3]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'kasar', 'urutan' => 4]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'berkilauan', 'urutan' => 5]);
        $soal = Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 29, 'teks_soal' => 'Pilih kata yang TIDAK memiliki kesamaan:', 'tipe_format' => 'pilihan_ganda', 'kunci_jawaban' => 'd', 'urutan' => 29]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'otobis', 'urutan' => 1]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'pesawat terbang', 'urutan' => 2]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'sepeda motor', 'urutan' => 3]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'sepeda', 'urutan' => 4]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'kapal api', 'urutan' => 5]);
        $soal = Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 30, 'teks_soal' => 'Pilih kata yang TIDAK memiliki kesamaan:', 'tipe_format' => 'pilihan_ganda', 'kunci_jawaban' => 'a', 'urutan' => 30]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'biola', 'urutan' => 1]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'seruling', 'urutan' => 2]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'klarinet', 'urutan' => 3]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'terompet', 'urutan' => 4]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'saxophon', 'urutan' => 5]);
        $soal = Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 31, 'teks_soal' => 'Pilih kata yang TIDAK memiliki kesamaan:', 'tipe_format' => 'pilihan_ganda', 'kunci_jawaban' => 'e', 'urutan' => 31]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'bergelombang', 'urutan' => 1]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'kasar', 'urutan' => 2]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'berduri', 'urutan' => 3]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'licin', 'urutan' => 4]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'lurus', 'urutan' => 5]);
        $soal = Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 32, 'teks_soal' => 'Pilih kata yang TIDAK memiliki kesamaan:', 'tipe_format' => 'pilihan_ganda', 'kunci_jawaban' => 'a', 'urutan' => 32]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'jam', 'urutan' => 1]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'kompas', 'urutan' => 2]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'penunjuk jalan', 'urutan' => 3]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'bintang pari', 'urutan' => 4]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'arah', 'urutan' => 5]);
        $soal = Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 33, 'teks_soal' => 'Pilih kata yang TIDAK memiliki kesamaan:', 'tipe_format' => 'pilihan_ganda', 'kunci_jawaban' => 'a', 'urutan' => 33]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'kebijaksanaan', 'urutan' => 1]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'pendidikan', 'urutan' => 2]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'perencanaan', 'urutan' => 3]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'penempatan', 'urutan' => 4]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'pengerahan', 'urutan' => 5]);
        $soal = Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 34, 'teks_soal' => 'Pilih kata yang TIDAK memiliki kesamaan:', 'tipe_format' => 'pilihan_ganda', 'kunci_jawaban' => 'b', 'urutan' => 34]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'bermotor', 'urutan' => 1]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'berjalan', 'urutan' => 2]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'berlayar', 'urutan' => 3]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'bersepeda', 'urutan' => 4]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'berkuda', 'urutan' => 5]);
        $soal = Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 35, 'teks_soal' => 'Pilih kata yang TIDAK memiliki kesamaan:', 'tipe_format' => 'pilihan_ganda', 'kunci_jawaban' => 'c', 'urutan' => 35]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'gambar', 'urutan' => 1]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'lukisan', 'urutan' => 2]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'potret', 'urutan' => 3]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'patung', 'urutan' => 4]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'ukiran', 'urutan' => 5]);
        $soal = Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 36, 'teks_soal' => 'Pilih kata yang TIDAK memiliki kesamaan:', 'tipe_format' => 'pilihan_ganda', 'kunci_jawaban' => 'a', 'urutan' => 36]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'panjang', 'urutan' => 1]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'lonjong', 'urutan' => 2]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'runcing', 'urutan' => 3]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'bulat', 'urutan' => 4]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'bersudut', 'urutan' => 5]);
        $soal = Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 37, 'teks_soal' => 'Pilih kata yang TIDAK memiliki kesamaan:', 'tipe_format' => 'pilihan_ganda', 'kunci_jawaban' => 'd', 'urutan' => 37]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'kunci', 'urutan' => 1]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'palang pintu', 'urutan' => 2]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'gerendel', 'urutan' => 3]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'gunting', 'urutan' => 4]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'obeng', 'urutan' => 5]);
        $soal = Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 38, 'teks_soal' => 'Pilih kata yang TIDAK memiliki kesamaan:', 'tipe_format' => 'pilihan_ganda', 'kunci_jawaban' => 'e', 'urutan' => 38]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'jembatan', 'urutan' => 1]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'batas', 'urutan' => 2]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'perkawinan', 'urutan' => 3]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'pagar', 'urutan' => 4]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'masyarakat', 'urutan' => 5]);
        $soal = Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 39, 'teks_soal' => 'Pilih kata yang TIDAK memiliki kesamaan:', 'tipe_format' => 'pilihan_ganda', 'kunci_jawaban' => 'b', 'urutan' => 39]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'mengetam', 'urutan' => 1]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'menasehati', 'urutan' => 2]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'mengasah', 'urutan' => 3]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'melicinkan', 'urutan' => 4]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'menggosok', 'urutan' => 5]);
        $soal = Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 40, 'teks_soal' => 'Pilih kata yang TIDAK memiliki kesamaan:', 'tipe_format' => 'pilihan_ganda', 'kunci_jawaban' => 'c', 'urutan' => 40]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'batu', 'urutan' => 1]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'baja', 'urutan' => 2]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'bulu', 'urutan' => 3]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'karet', 'urutan' => 4]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'kayu', 'urutan' => 5]);
        // AN
        $soal = Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 41, 'teks_soal' => 'Menemukan : menghilangkan = Mengingat : ?', 'tipe_format' => 'pilihan_ganda', 'kunci_jawaban' => 'c', 'urutan' => 41]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'menghapal', 'urutan' => 1]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'mengenai', 'urutan' => 2]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'melupakan', 'urutan' => 3]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'berpikir', 'urutan' => 4]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'memimpikan', 'urutan' => 5]);
        $soal = Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 42, 'teks_soal' => 'Bunga : jambangan = Burung : ?', 'tipe_format' => 'pilihan_ganda', 'kunci_jawaban' => 'e', 'urutan' => 42]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'sarang', 'urutan' => 1]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'langit', 'urutan' => 2]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'pagar', 'urutan' => 3]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'pohon', 'urutan' => 4]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'sangkar', 'urutan' => 5]);
        $soal = Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 43, 'teks_soal' => 'Kereta api : rel = Otobis : ?', 'tipe_format' => 'pilihan_ganda', 'kunci_jawaban' => 'd', 'urutan' => 43]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'roda', 'urutan' => 1]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'poros', 'urutan' => 2]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'ban', 'urutan' => 3]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'jalan raya', 'urutan' => 4]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'kecepatan', 'urutan' => 5]);
        $soal = Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 44, 'teks_soal' => 'Perak : emas = Cincin : ?', 'tipe_format' => 'pilihan_ganda', 'kunci_jawaban' => 'd', 'urutan' => 44]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'arloji', 'urutan' => 1]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'berlian', 'urutan' => 2]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'permata', 'urutan' => 3]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'gelang', 'urutan' => 4]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'platina', 'urutan' => 5]);
        $soal = Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 45, 'teks_soal' => 'Lingkaran : bola = Bujur sangkar : ?', 'tipe_format' => 'pilihan_ganda', 'kunci_jawaban' => 'd', 'urutan' => 45]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'bentuk', 'urutan' => 1]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'gambar', 'urutan' => 2]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'segi empat', 'urutan' => 3]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'kubus', 'urutan' => 4]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'piramida', 'urutan' => 5]);
        $soal = Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 46, 'teks_soal' => 'Saran : kepustakaan = Merundingkan : ?', 'tipe_format' => 'pilihan_ganda', 'kunci_jawaban' => 'a', 'urutan' => 46]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'menawarkan', 'urutan' => 1]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'menentukan', 'urutan' => 2]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'menilai', 'urutan' => 3]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'menimbang', 'urutan' => 4]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'merenungkan', 'urutan' => 5]);
        $soal = Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 47, 'teks_soal' => 'Lidah : asam = Hidung : ?', 'tipe_format' => 'pilihan_ganda', 'kunci_jawaban' => 'd', 'urutan' => 47]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'mencium', 'urutan' => 1]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'bernapas', 'urutan' => 2]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'mengecap', 'urutan' => 3]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'tengik', 'urutan' => 4]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'asin', 'urutan' => 5]);
        $soal = Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 48, 'teks_soal' => 'Darah : pembuluh = Air : ?', 'tipe_format' => 'pilihan_ganda', 'kunci_jawaban' => 'b', 'urutan' => 48]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'pintu air', 'urutan' => 1]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'sungai', 'urutan' => 2]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'talang', 'urutan' => 3]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'hujan', 'urutan' => 4]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'ember', 'urutan' => 5]);
        $soal = Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 49, 'teks_soal' => 'Saraf : penyalur = Pupil : ?', 'tipe_format' => 'pilihan_ganda', 'kunci_jawaban' => 'e', 'urutan' => 49]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'penyinaran', 'urutan' => 1]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'mata', 'urutan' => 2]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'melihat', 'urutan' => 3]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'cahaya', 'urutan' => 4]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'pelindung', 'urutan' => 5]);
        $soal = Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 50, 'teks_soal' => 'Pengantar surat : pengantar telegram = Pandai besi : ?', 'tipe_format' => 'pilihan_ganda', 'kunci_jawaban' => 'd', 'urutan' => 50]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'palu godam', 'urutan' => 1]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'pedagang besi', 'urutan' => 2]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'api', 'urutan' => 3]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'tukang emas', 'urutan' => 4]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'besi tempa', 'urutan' => 5]);
        $soal = Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 51, 'teks_soal' => 'Buta : warna = Tuli : ?', 'tipe_format' => 'pilihan_ganda', 'kunci_jawaban' => 'c', 'urutan' => 51]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'pendengaran', 'urutan' => 1]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'mendengar', 'urutan' => 2]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'nada', 'urutan' => 3]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'kata', 'urutan' => 4]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'telinga', 'urutan' => 5]);
        $soal = Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 52, 'teks_soal' => 'Makanan : bumbu = Ceramah : ?', 'tipe_format' => 'pilihan_ganda', 'kunci_jawaban' => 'c', 'urutan' => 52]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'penghinaan', 'urutan' => 1]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'pidato', 'urutan' => 2]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'kelakar', 'urutan' => 3]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'kesan', 'urutan' => 4]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'ayat', 'urutan' => 5]);
        $soal = Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 53, 'teks_soal' => 'Marah : emosi = Duka cita : ?', 'tipe_format' => 'pilihan_ganda', 'kunci_jawaban' => 'c', 'urutan' => 53]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'suka cita', 'urutan' => 1]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'sakit hati', 'urutan' => 2]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'suasana hati', 'urutan' => 3]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'sedih', 'urutan' => 4]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'rindu', 'urutan' => 5]);
        $soal = Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 54, 'teks_soal' => 'Mantel : jubah = Wool : ?', 'tipe_format' => 'pilihan_ganda', 'kunci_jawaban' => 'c', 'urutan' => 54]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'bahan sandang', 'urutan' => 1]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'domba', 'urutan' => 2]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'sutra', 'urutan' => 3]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'jas', 'urutan' => 4]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'tekstil', 'urutan' => 5]);
        $soal = Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 55, 'teks_soal' => 'Ketinggian puncak : tekanan udara = Ketinggian nada : ?', 'tipe_format' => 'pilihan_ganda', 'kunci_jawaban' => 'd', 'urutan' => 55]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'garpu tala', 'urutan' => 1]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'sopran', 'urutan' => 2]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'nyanyian', 'urutan' => 3]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'panjang senar', 'urutan' => 4]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'suara', 'urutan' => 5]);
        $soal = Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 56, 'teks_soal' => 'Negara : revolusi = Hidup : ?', 'tipe_format' => 'pilihan_ganda', 'kunci_jawaban' => 'c', 'urutan' => 56]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'biologi', 'urutan' => 1]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'keturunan', 'urutan' => 2]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'mutasi', 'urutan' => 3]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'seleksi', 'urutan' => 4]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'ilmu hewan', 'urutan' => 5]);
        $soal = Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 57, 'teks_soal' => 'Kekurangan : penemuan = Panas : ?', 'tipe_format' => 'pilihan_ganda', 'kunci_jawaban' => 'c', 'urutan' => 57]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'haus', 'urutan' => 1]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'khatulistiwa', 'urutan' => 2]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'es', 'urutan' => 3]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'matahari', 'urutan' => 4]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'dingin', 'urutan' => 5]);
        $soal = Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 58, 'teks_soal' => 'Kayu : diketam = Besi : ?', 'tipe_format' => 'pilihan_ganda', 'kunci_jawaban' => 'd', 'urutan' => 58]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'dipalu', 'urutan' => 1]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'digergaji', 'urutan' => 2]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'dituang', 'urutan' => 3]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'dikikir', 'urutan' => 4]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'ditempa', 'urutan' => 5]);
        $soal = Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 59, 'teks_soal' => 'Olahragawan : lembing = Cendekiawan : ?', 'tipe_format' => 'pilihan_ganda', 'kunci_jawaban' => 'e', 'urutan' => 59]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'perpustakaan', 'urutan' => 1]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'penelitian', 'urutan' => 2]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'karya', 'urutan' => 3]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'studi', 'urutan' => 4]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'mikroskop', 'urutan' => 5]);
        $soal = Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 60, 'teks_soal' => 'Keledai : kuda pacuan = Pembakaran : ?', 'tipe_format' => 'pilihan_ganda', 'kunci_jawaban' => 'e', 'urutan' => 60]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'pemadam api', 'urutan' => 1]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'obor', 'urutan' => 2]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'letupan', 'urutan' => 3]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'korek api', 'urutan' => 4]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'lautan api', 'urutan' => 5]);
        // GE
        Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 61, 'teks_soal' => 'mawar - melati', 'tipe_format' => 'isian_teks', 'kunci_jawaban' => json_encode(self::KUNCI_GE[61]), 'urutan' => 61]);
        Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 62, 'teks_soal' => 'mata - telinga', 'tipe_format' => 'isian_teks', 'kunci_jawaban' => json_encode(self::KUNCI_GE[62]), 'urutan' => 62]);
        Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 63, 'teks_soal' => 'gula - intan', 'tipe_format' => 'isian_teks', 'kunci_jawaban' => json_encode(self::KUNCI_GE[63]), 'urutan' => 63]);
        Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 64, 'teks_soal' => 'hujan - salju', 'tipe_format' => 'isian_teks', 'kunci_jawaban' => json_encode(self::KUNCI_GE[64]), 'urutan' => 64]);
        Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 65, 'teks_soal' => 'pengantar surat - telepon', 'tipe_format' => 'isian_teks', 'kunci_jawaban' => json_encode(self::KUNCI_GE[65]), 'urutan' => 65]);
        Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 66, 'teks_soal' => 'kamera - kacamata', 'tipe_format' => 'isian_teks', 'kunci_jawaban' => json_encode(self::KUNCI_GE[66]), 'urutan' => 66]);
        Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 67, 'teks_soal' => 'lambung - usus', 'tipe_format' => 'isian_teks', 'kunci_jawaban' => json_encode(self::KUNCI_GE[67]), 'urutan' => 67]);
        Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 68, 'teks_soal' => 'banyak - sedikit', 'tipe_format' => 'isian_teks', 'kunci_jawaban' => json_encode(self::KUNCI_GE[68]), 'urutan' => 68]);
        Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 69, 'teks_soal' => 'telur - benih', 'tipe_format' => 'isian_teks', 'kunci_jawaban' => json_encode(self::KUNCI_GE[69]), 'urutan' => 69]);
        Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 70, 'teks_soal' => 'bendera - lencana', 'tipe_format' => 'isian_teks', 'kunci_jawaban' => json_encode(self::KUNCI_GE[70]), 'urutan' => 70]);
        Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 71, 'teks_soal' => 'rumput - gajah', 'tipe_format' => 'isian_teks', 'kunci_jawaban' => json_encode(self::KUNCI_GE[71]), 'urutan' => 71]);
        Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 72, 'teks_soal' => 'ember - kantong', 'tipe_format' => 'isian_teks', 'kunci_jawaban' => json_encode(self::KUNCI_GE[72]), 'urutan' => 72]);
        Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 73, 'teks_soal' => 'awal - akhir', 'tipe_format' => 'isian_teks', 'kunci_jawaban' => json_encode(self::KUNCI_GE[73]), 'urutan' => 73]);
        Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 74, 'teks_soal' => 'kikir - boros', 'tipe_format' => 'isian_teks', 'kunci_jawaban' => json_encode(self::KUNCI_GE[74]), 'urutan' => 74]);
        Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 75, 'teks_soal' => 'penawaran - permintaan', 'tipe_format' => 'isian_teks', 'kunci_jawaban' => json_encode(self::KUNCI_GE[75]), 'urutan' => 75]);
        Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 76, 'teks_soal' => 'atas - bawah', 'tipe_format' => 'isian_teks', 'kunci_jawaban' => json_encode(self::KUNCI_GE[76]), 'urutan' => 76]);
        // RA
        Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 77, 'teks_soal' => 'Jika seorang anak memiliki 50 rupiah dan memberikan 15 rupiah kepada orang lain, berapa rupiahkah yang masih tinggal padanya?', 'tipe_format' => 'isian_angka', 'kunci_jawaban' => '35', 'urutan' => 77]);
        Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 78, 'teks_soal' => 'Berapa km-kah yang dapat ditempuh oleh kereta api dalam waktu 7 jam, jika kecepatannya 40 km/jam?', 'tipe_format' => 'isian_angka', 'kunci_jawaban' => '280', 'urutan' => 78]);
        Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 79, 'teks_soal' => '15 peti buah-buahan beratnya 250 kg dan setiap peti kosong beratnya 3 kg, berapakah berat buah-buahan itu?', 'tipe_format' => 'isian_angka', 'kunci_jawaban' => '205', 'urutan' => 79]);
        Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 80, 'teks_soal' => 'Seseorang mempunyai persediaan rumput yang cukup untuk 7 ekor kuda selama 78 hari. Berapa harikah persediaan itu cukup untuk 21 ekor kuda?', 'tipe_format' => 'isian_angka', 'kunci_jawaban' => '26', 'urutan' => 80]);
        Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 81, 'teks_soal' => '3 batang coklat harganya Rp 5. Berapa batangkah yang dapat kita beli dengan Rp 50?', 'tipe_format' => 'isian_angka', 'kunci_jawaban' => '30', 'urutan' => 81]);
        Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 82, 'teks_soal' => 'Seseorang dapat berjalan 1,75 m dalam waktu 1/4 detik. Berapakah meter yang dapat ia tempuh dalam waktu 10 detik?', 'tipe_format' => 'isian_angka', 'kunci_jawaban' => '70', 'urutan' => 82]);
        Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 83, 'teks_soal' => 'Jika sebuah batu terletak 15 m di sebelah selatan dari sebatang pohon dan pohon itu berada 30 m di sebelah selatan dari sebuah rumah, berapa meterkah jarak antara batu dan rumah itu?', 'tipe_format' => 'isian_angka', 'kunci_jawaban' => '45', 'urutan' => 83]);
        Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 84, 'teks_soal' => 'Jika 4,5 m bahan sandang harganya Rp 90, berapakah rupiahkah harganya 2,5 m?', 'tipe_format' => 'isian_angka', 'kunci_jawaban' => '50', 'urutan' => 84]);
        Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 85, 'teks_soal' => '7 orang dapat menyelesaikan sesuatu pekerjaan dalam 6 hari. Berapa orangkah yang diperlukan untuk menyelesaikan pekerjaan itu dalam setengah hari?', 'tipe_format' => 'isian_angka', 'kunci_jawaban' => '84', 'urutan' => 85]);
        Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 86, 'teks_soal' => 'Karena dipanaskan, kawat yang panjangnya 48 cm akan mengembang menjadi 52 cm. Setelah pemanasan, berapakah panjangnya kawat yang berukuran 72 cm?', 'tipe_format' => 'isian_angka', 'kunci_jawaban' => '78', 'urutan' => 86]);
        Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 87, 'teks_soal' => 'Suatu pabrik dapat menghasilkan 304 batang pensil dalam waktu 8 jam. Berapa batangkah dihasilkan dalam waktu setengah jam?', 'tipe_format' => 'isian_angka', 'kunci_jawaban' => '19', 'urutan' => 87]);
        Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 88, 'teks_soal' => 'Untuk suatu campuran diperlukan 2 bagian perak dan 3 bagian timah. Berapa gramkah perak yang diperlukan untuk mendapatkan campuran itu yang beratnya 15 gram?', 'tipe_format' => 'isian_angka', 'kunci_jawaban' => '6', 'urutan' => 88]);
        Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 89, 'teks_soal' => 'Untuk setiap Rp 3 yang dimiliki Sidin, Hamid memiliki Rp 5. Jika mereka bersama mempunyai Rp 120, berapa rupiahkah yang dimiliki Hamid?', 'tipe_format' => 'isian_angka', 'kunci_jawaban' => '75', 'urutan' => 89]);
        Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 90, 'teks_soal' => 'Mesin A menenun 60 m kain, sedangkan mesin B menenun 40 m. Berapa meterkah yang ditenun mesin A, jika mesin B menenun 60 m?', 'tipe_format' => 'isian_angka', 'kunci_jawaban' => '90', 'urutan' => 90]);
        Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 91, 'teks_soal' => 'Seseorang membelikan 1/10 dari uangnya untuk perangko dan 4 kali jumlah itu untuk alat tulis. Sisa uangnya masih Rp 60. Berapa rupiahkah uang semula?', 'tipe_format' => 'isian_angka', 'kunci_jawaban' => '120', 'urutan' => 91]);
        Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 92, 'teks_soal' => 'Di dalam dua peti terdapat 43 piring. Di dalam peti yang satu terdapat 9 piring lebih banyak dari pada di dalam peti yang lain. Berapa buah piring terdapat di dalam peti yang lebih kecil?', 'tipe_format' => 'isian_angka', 'kunci_jawaban' => '17', 'urutan' => 92]);
        Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 93, 'teks_soal' => 'Suatu lembaran kain yang panjangnya 60 cm harus dibagikan sehingga panjangnya satu bagian ialah 2/3 dari bagian yang lain. Berapa panjangnya bagian yang terpendek?', 'tipe_format' => 'isian_angka', 'kunci_jawaban' => '24', 'urutan' => 93]);
        Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 94, 'teks_soal' => 'Suatu perusahaan mengekspor 3/4 dari hasil produksinya dan menjual 4/5 dari sisa itu dalam negeri. Berapa persen hasil produksi yang masih tinggal?', 'tipe_format' => 'isian_angka', 'kunci_jawaban' => '5', 'urutan' => 94]);
        Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 95, 'teks_soal' => 'Jika suatu botol berisi anggur hanya 7/8 bagian dan harganya ialah Rp 84, berapakah harga anggur itu jika botol itu hanya terisi 1/2 penuh?', 'tipe_format' => 'isian_angka', 'kunci_jawaban' => '48', 'urutan' => 95]);
        Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 96, 'teks_soal' => 'Di dalam suatu keluarga setiap anak perempuan mempunyai jumlah saudara laki-laki yang sama dengan jumlah saudara perempuan dan setiap anak laki-laki mempunyai dua kali lebih banyak saudara perempuan dari pada saudara laki-laki. Berapa anak laki-lakikah yang terdapat di dalam keluarga tersebut?', 'tipe_format' => 'isian_angka', 'kunci_jawaban' => '3', 'urutan' => 96]);
        // ZR
        Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 97, 'teks_soal' => '6 9 12 15 18 21 24 ?', 'tipe_format' => 'isian_angka', 'kunci_jawaban' => '27', 'urutan' => 97]);
        Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 98, 'teks_soal' => '15 16 18 19 21 22 24 ?', 'tipe_format' => 'isian_angka', 'kunci_jawaban' => '25', 'urutan' => 98]);
        Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 99, 'teks_soal' => '19 18 22 21 25 24 28 ?', 'tipe_format' => 'isian_angka', 'kunci_jawaban' => '27', 'urutan' => 99]);
        Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 100, 'teks_soal' => '16 12 17 13 18 14 19 ?', 'tipe_format' => 'isian_angka', 'kunci_jawaban' => '15', 'urutan' => 100]);
        Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 101, 'teks_soal' => '2 4 8 10 20 22 44 ?', 'tipe_format' => 'isian_angka', 'kunci_jawaban' => '46', 'urutan' => 101]);
        Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 102, 'teks_soal' => '15 13 16 12 17 11 18 ?', 'tipe_format' => 'isian_angka', 'kunci_jawaban' => '10', 'urutan' => 102]);
        Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 103, 'teks_soal' => '25 22 11 33 30 15 45 ?', 'tipe_format' => 'isian_angka', 'kunci_jawaban' => '42', 'urutan' => 103]);
        Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 104, 'teks_soal' => '49 51 54 27 9 11 14 ?', 'tipe_format' => 'isian_angka', 'kunci_jawaban' => '7', 'urutan' => 104]);
        Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 105, 'teks_soal' => '2 3 1 3 4 2 4 ?', 'tipe_format' => 'isian_angka', 'kunci_jawaban' => '5', 'urutan' => 105]);
        Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 106, 'teks_soal' => '19 17 20 16 21 15 22 ?', 'tipe_format' => 'isian_angka', 'kunci_jawaban' => '14', 'urutan' => 106]);
        Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 107, 'teks_soal' => '94 92 46 44 22 20 10 ?', 'tipe_format' => 'isian_angka', 'kunci_jawaban' => '8', 'urutan' => 107]);
        Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 108, 'teks_soal' => '5 8 9 8 11 12 11 ?', 'tipe_format' => 'isian_angka', 'kunci_jawaban' => '14', 'urutan' => 108]);
        Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 109, 'teks_soal' => '12 15 19 23 28 33 39 ?', 'tipe_format' => 'isian_angka', 'kunci_jawaban' => '45', 'urutan' => 109]);
        Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 110, 'teks_soal' => '7 5 10 7 21 17 68 ?', 'tipe_format' => 'isian_angka', 'kunci_jawaban' => '63', 'urutan' => 110]);
        Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 111, 'teks_soal' => '11 15 18 9 13 16 8 ?', 'tipe_format' => 'isian_angka', 'kunci_jawaban' => '12', 'urutan' => 111]);
        Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 112, 'teks_soal' => '3 8 15 24 35 48 63 ?', 'tipe_format' => 'isian_angka', 'kunci_jawaban' => '80', 'urutan' => 112]);
        Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 113, 'teks_soal' => '4 5 7 4 8 13 7 ?', 'tipe_format' => 'isian_angka', 'kunci_jawaban' => '14', 'urutan' => 113]);
        Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 114, 'teks_soal' => '8 5 15 18 6 3 9 ?', 'tipe_format' => 'isian_angka', 'kunci_jawaban' => '12', 'urutan' => 114]);
        Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 115, 'teks_soal' => '15 6 18 10 30 23 69 ?', 'tipe_format' => 'isian_angka', 'kunci_jawaban' => '63', 'urutan' => 115]);
        Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 116, 'teks_soal' => '5 35 28 4 11 77 70 ?', 'tipe_format' => 'isian_angka', 'kunci_jawaban' => '10', 'urutan' => 116]);
        // FA (gambar diupload HR)
        $soal = Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 117, 'teks_soal' => 'Soal FA nomor 117', 'tipe_format' => 'pilihan_gambar', 'kunci_jawaban' => 'a', 'set_opsi' => '1', 'urutan' => 117]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 1]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 2]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 3]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 4]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 5]);
        $soal = Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 118, 'teks_soal' => 'Soal FA nomor 118', 'tipe_format' => 'pilihan_gambar', 'kunci_jawaban' => 'c', 'set_opsi' => '1', 'urutan' => 118]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 1]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 2]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 3]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 4]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 5]);
        $soal = Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 119, 'teks_soal' => 'Soal FA nomor 119', 'tipe_format' => 'pilihan_gambar', 'kunci_jawaban' => 'd', 'set_opsi' => '1', 'urutan' => 119]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 1]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 2]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 3]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 4]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 5]);
        $soal = Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 120, 'teks_soal' => 'Soal FA nomor 120', 'tipe_format' => 'pilihan_gambar', 'kunci_jawaban' => 'b', 'set_opsi' => '1', 'urutan' => 120]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 1]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 2]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 3]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 4]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 5]);
        $soal = Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 121, 'teks_soal' => 'Soal FA nomor 121', 'tipe_format' => 'pilihan_gambar', 'kunci_jawaban' => 'd', 'set_opsi' => '1', 'urutan' => 121]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 1]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 2]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 3]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 4]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 5]);
        $soal = Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 122, 'teks_soal' => 'Soal FA nomor 122', 'tipe_format' => 'pilihan_gambar', 'kunci_jawaban' => 'e', 'set_opsi' => '1', 'urutan' => 122]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 1]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 2]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 3]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 4]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 5]);
        $soal = Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 123, 'teks_soal' => 'Soal FA nomor 123', 'tipe_format' => 'pilihan_gambar', 'kunci_jawaban' => 'c', 'set_opsi' => '1', 'urutan' => 123]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 1]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 2]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 3]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 4]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 5]);
        $soal = Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 124, 'teks_soal' => 'Soal FA nomor 124', 'tipe_format' => 'pilihan_gambar', 'kunci_jawaban' => 'e', 'set_opsi' => '1', 'urutan' => 124]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 1]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 2]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 3]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 4]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 5]);
        $soal = Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 125, 'teks_soal' => 'Soal FA nomor 125', 'tipe_format' => 'pilihan_gambar', 'kunci_jawaban' => 'e', 'set_opsi' => '1', 'urutan' => 125]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 1]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 2]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 3]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 4]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 5]);
        $soal = Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 126, 'teks_soal' => 'Soal FA nomor 126', 'tipe_format' => 'pilihan_gambar', 'kunci_jawaban' => 'd', 'set_opsi' => '1', 'urutan' => 126]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 1]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 2]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 3]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 4]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 5]);
        $soal = Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 127, 'teks_soal' => 'Soal FA nomor 127', 'tipe_format' => 'pilihan_gambar', 'kunci_jawaban' => 'd', 'set_opsi' => '1', 'urutan' => 127]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 1]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 2]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 3]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 4]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 5]);
        $soal = Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 128, 'teks_soal' => 'Soal FA nomor 128', 'tipe_format' => 'pilihan_gambar', 'kunci_jawaban' => 'b', 'set_opsi' => '1', 'urutan' => 128]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 1]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 2]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 3]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 4]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 5]);
        $soal = Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 129, 'teks_soal' => 'Soal FA nomor 129', 'tipe_format' => 'pilihan_gambar', 'kunci_jawaban' => 'd', 'set_opsi' => '2', 'urutan' => 129]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 1]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 2]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 3]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 4]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 5]);
        $soal = Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 130, 'teks_soal' => 'Soal FA nomor 130', 'tipe_format' => 'pilihan_gambar', 'kunci_jawaban' => 'c', 'set_opsi' => '2', 'urutan' => 130]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 1]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 2]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 3]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 4]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 5]);
        $soal = Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 131, 'teks_soal' => 'Soal FA nomor 131', 'tipe_format' => 'pilihan_gambar', 'kunci_jawaban' => 'b', 'set_opsi' => '2', 'urutan' => 131]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 1]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 2]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 3]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 4]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 5]);
        $soal = Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 132, 'teks_soal' => 'Soal FA nomor 132', 'tipe_format' => 'pilihan_gambar', 'kunci_jawaban' => 'e', 'set_opsi' => '2', 'urutan' => 132]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 1]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 2]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 3]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 4]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 5]);
        $soal = Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 133, 'teks_soal' => 'Soal FA nomor 133', 'tipe_format' => 'pilihan_gambar', 'kunci_jawaban' => 'b', 'set_opsi' => '2', 'urutan' => 133]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 1]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 2]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 3]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 4]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 5]);
        $soal = Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 134, 'teks_soal' => 'Soal FA nomor 134', 'tipe_format' => 'pilihan_gambar', 'kunci_jawaban' => 'd', 'set_opsi' => '2', 'urutan' => 134]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 1]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 2]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 3]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 4]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 5]);
        $soal = Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 135, 'teks_soal' => 'Soal FA nomor 135', 'tipe_format' => 'pilihan_gambar', 'kunci_jawaban' => 'c', 'set_opsi' => '2', 'urutan' => 135]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 1]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 2]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 3]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 4]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 5]);
        $soal = Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 136, 'teks_soal' => 'Soal FA nomor 136', 'tipe_format' => 'pilihan_gambar', 'kunci_jawaban' => 'a', 'set_opsi' => '2', 'urutan' => 136]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 1]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 2]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 3]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 4]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 5]);
        // WU (gambar diupload HR)
        $soal = Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 137, 'teks_soal' => 'Soal WU nomor 137', 'tipe_format' => 'pilihan_gambar', 'kunci_jawaban' => 'a', 'urutan' => 137]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 1]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 2]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 3]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 4]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 5]);
        $soal = Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 138, 'teks_soal' => 'Soal WU nomor 138', 'tipe_format' => 'pilihan_gambar', 'kunci_jawaban' => 'c', 'urutan' => 138]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 1]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 2]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 3]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 4]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 5]);
        $soal = Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 139, 'teks_soal' => 'Soal WU nomor 139', 'tipe_format' => 'pilihan_gambar', 'kunci_jawaban' => 'd', 'urutan' => 139]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 1]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 2]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 3]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 4]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 5]);
        $soal = Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 140, 'teks_soal' => 'Soal WU nomor 140', 'tipe_format' => 'pilihan_gambar', 'kunci_jawaban' => 'e', 'urutan' => 140]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 1]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 2]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 3]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 4]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 5]);
        $soal = Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 141, 'teks_soal' => 'Soal WU nomor 141', 'tipe_format' => 'pilihan_gambar', 'kunci_jawaban' => 'a', 'urutan' => 141]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 1]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 2]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 3]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 4]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 5]);
        $soal = Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 142, 'teks_soal' => 'Soal WU nomor 142', 'tipe_format' => 'pilihan_gambar', 'kunci_jawaban' => 'c', 'urutan' => 142]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 1]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 2]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 3]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 4]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 5]);
        $soal = Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 143, 'teks_soal' => 'Soal WU nomor 143', 'tipe_format' => 'pilihan_gambar', 'kunci_jawaban' => 'd', 'urutan' => 143]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 1]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 2]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 3]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 4]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 5]);
        $soal = Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 144, 'teks_soal' => 'Soal WU nomor 144', 'tipe_format' => 'pilihan_gambar', 'kunci_jawaban' => 'c', 'urutan' => 144]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 1]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 2]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 3]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 4]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 5]);
        $soal = Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 145, 'teks_soal' => 'Soal WU nomor 145', 'tipe_format' => 'pilihan_gambar', 'kunci_jawaban' => 'e', 'urutan' => 145]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 1]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 2]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 3]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 4]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 5]);
        $soal = Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 146, 'teks_soal' => 'Soal WU nomor 146', 'tipe_format' => 'pilihan_gambar', 'kunci_jawaban' => 'a', 'urutan' => 146]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 1]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 2]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 3]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 4]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 5]);
        $soal = Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 147, 'teks_soal' => 'Soal WU nomor 147', 'tipe_format' => 'pilihan_gambar', 'kunci_jawaban' => 'b', 'urutan' => 147]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 1]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 2]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 3]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 4]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 5]);
        $soal = Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 148, 'teks_soal' => 'Soal WU nomor 148', 'tipe_format' => 'pilihan_gambar', 'kunci_jawaban' => 'd', 'urutan' => 148]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 1]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 2]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 3]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 4]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 5]);
        $soal = Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 149, 'teks_soal' => 'Soal WU nomor 149', 'tipe_format' => 'pilihan_gambar', 'kunci_jawaban' => 'e', 'urutan' => 149]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 1]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 2]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 3]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 4]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 5]);
        $soal = Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 150, 'teks_soal' => 'Soal WU nomor 150', 'tipe_format' => 'pilihan_gambar', 'kunci_jawaban' => 'b', 'urutan' => 150]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 1]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 2]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 3]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 4]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 5]);
        $soal = Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 151, 'teks_soal' => 'Soal WU nomor 151', 'tipe_format' => 'pilihan_gambar', 'kunci_jawaban' => 'd', 'urutan' => 151]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 1]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 2]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 3]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 4]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 5]);
        $soal = Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 152, 'teks_soal' => 'Soal WU nomor 152', 'tipe_format' => 'pilihan_gambar', 'kunci_jawaban' => 'b', 'urutan' => 152]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 1]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 2]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 3]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 4]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 5]);
        $soal = Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 153, 'teks_soal' => 'Soal WU nomor 153', 'tipe_format' => 'pilihan_gambar', 'kunci_jawaban' => 'a', 'urutan' => 153]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 1]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 2]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 3]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 4]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 5]);
        $soal = Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 154, 'teks_soal' => 'Soal WU nomor 154', 'tipe_format' => 'pilihan_gambar', 'kunci_jawaban' => 'e', 'urutan' => 154]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 1]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 2]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 3]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 4]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 5]);
        $soal = Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 155, 'teks_soal' => 'Soal WU nomor 155', 'tipe_format' => 'pilihan_gambar', 'kunci_jawaban' => 'b', 'urutan' => 155]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 1]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 2]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 3]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 4]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 5]);
        $soal = Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 156, 'teks_soal' => 'Soal WU nomor 156', 'tipe_format' => 'pilihan_gambar', 'kunci_jawaban' => 'c', 'urutan' => 156]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 1]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 2]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 3]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 4]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => '', 'urutan' => 5]);
        // ME
        $soal = Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 157, 'teks_soal' => 'Kata yang mempunyai huruf permulaan A adalah .......', 'tipe_format' => 'pilihan_ganda', 'kunci_jawaban' => 'd', 'urutan' => 157]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'bunga', 'urutan' => 1]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'perkakas', 'urutan' => 2]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'burung', 'urutan' => 3]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'kesenian', 'urutan' => 4]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'binatang', 'urutan' => 5]);
        $soal = Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 158, 'teks_soal' => 'Kata yang mempunyai huruf permulaan B adalah .......', 'tipe_format' => 'pilihan_ganda', 'kunci_jawaban' => 'e', 'urutan' => 158]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'bunga', 'urutan' => 1]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'perkakas', 'urutan' => 2]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'burung', 'urutan' => 3]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'kesenian', 'urutan' => 4]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'binatang', 'urutan' => 5]);
        $soal = Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 159, 'teks_soal' => 'Kata yang mempunyai huruf permulaan C adalah .......', 'tipe_format' => 'pilihan_ganda', 'kunci_jawaban' => 'b', 'urutan' => 159]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'bunga', 'urutan' => 1]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'perkakas', 'urutan' => 2]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'burung', 'urutan' => 3]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'kesenian', 'urutan' => 4]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'binatang', 'urutan' => 5]);
        $soal = Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 160, 'teks_soal' => 'Kata yang mempunyai huruf permulaan D adalah .......', 'tipe_format' => 'pilihan_ganda', 'kunci_jawaban' => 'a', 'urutan' => 160]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'bunga', 'urutan' => 1]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'perkakas', 'urutan' => 2]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'burung', 'urutan' => 3]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'kesenian', 'urutan' => 4]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'binatang', 'urutan' => 5]);
        $soal = Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 161, 'teks_soal' => 'Kata yang mempunyai huruf permulaan E adalah .......', 'tipe_format' => 'pilihan_ganda', 'kunci_jawaban' => 'c', 'urutan' => 161]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'bunga', 'urutan' => 1]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'perkakas', 'urutan' => 2]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'burung', 'urutan' => 3]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'kesenian', 'urutan' => 4]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'binatang', 'urutan' => 5]);
        $soal = Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 162, 'teks_soal' => 'Kata yang mempunyai huruf permulaan F adalah .......', 'tipe_format' => 'pilihan_ganda', 'kunci_jawaban' => 'a', 'urutan' => 162]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'bunga', 'urutan' => 1]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'perkakas', 'urutan' => 2]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'burung', 'urutan' => 3]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'kesenian', 'urutan' => 4]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'binatang', 'urutan' => 5]);
        $soal = Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 163, 'teks_soal' => 'Kata yang mempunyai huruf permulaan G adalah .......', 'tipe_format' => 'pilihan_ganda', 'kunci_jawaban' => 'd', 'urutan' => 163]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'bunga', 'urutan' => 1]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'perkakas', 'urutan' => 2]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'burung', 'urutan' => 3]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'kesenian', 'urutan' => 4]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'binatang', 'urutan' => 5]);
        $soal = Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 164, 'teks_soal' => 'Kata yang mempunyai huruf permulaan H adalah .......', 'tipe_format' => 'pilihan_ganda', 'kunci_jawaban' => 'e', 'urutan' => 164]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'bunga', 'urutan' => 1]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'perkakas', 'urutan' => 2]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'burung', 'urutan' => 3]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'kesenian', 'urutan' => 4]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'binatang', 'urutan' => 5]);
        $soal = Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 165, 'teks_soal' => 'Kata yang mempunyai huruf permulaan I adalah .......', 'tipe_format' => 'pilihan_ganda', 'kunci_jawaban' => 'c', 'urutan' => 165]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'bunga', 'urutan' => 1]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'perkakas', 'urutan' => 2]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'burung', 'urutan' => 3]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'kesenian', 'urutan' => 4]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'binatang', 'urutan' => 5]);
        $soal = Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 166, 'teks_soal' => 'Kata yang mempunyai huruf permulaan J adalah .......', 'tipe_format' => 'pilihan_ganda', 'kunci_jawaban' => 'b', 'urutan' => 166]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'bunga', 'urutan' => 1]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'perkakas', 'urutan' => 2]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'burung', 'urutan' => 3]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'kesenian', 'urutan' => 4]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'binatang', 'urutan' => 5]);
        $soal = Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 167, 'teks_soal' => 'Kata yang mempunyai huruf permulaan K adalah .......', 'tipe_format' => 'pilihan_ganda', 'kunci_jawaban' => 'b', 'urutan' => 167]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'bunga', 'urutan' => 1]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'perkakas', 'urutan' => 2]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'burung', 'urutan' => 3]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'kesenian', 'urutan' => 4]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'binatang', 'urutan' => 5]);
        $soal = Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 168, 'teks_soal' => 'Kata yang mempunyai huruf permulaan L adalah .......', 'tipe_format' => 'pilihan_ganda', 'kunci_jawaban' => 'a', 'urutan' => 168]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'bunga', 'urutan' => 1]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'perkakas', 'urutan' => 2]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'burung', 'urutan' => 3]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'kesenian', 'urutan' => 4]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'binatang', 'urutan' => 5]);
        $soal = Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 169, 'teks_soal' => 'Kata yang mempunyai huruf permulaan M adalah .......', 'tipe_format' => 'pilihan_ganda', 'kunci_jawaban' => 'e', 'urutan' => 169]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'bunga', 'urutan' => 1]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'perkakas', 'urutan' => 2]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'burung', 'urutan' => 3]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'kesenian', 'urutan' => 4]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'binatang', 'urutan' => 5]);
        $soal = Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 170, 'teks_soal' => 'Kata yang mempunyai huruf permulaan N adalah .......', 'tipe_format' => 'pilihan_ganda', 'kunci_jawaban' => 'c', 'urutan' => 170]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'bunga', 'urutan' => 1]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'perkakas', 'urutan' => 2]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'burung', 'urutan' => 3]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'kesenian', 'urutan' => 4]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'binatang', 'urutan' => 5]);
        $soal = Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 171, 'teks_soal' => 'Kata yang mempunyai huruf permulaan O adalah .......', 'tipe_format' => 'pilihan_ganda', 'kunci_jawaban' => 'd', 'urutan' => 171]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'bunga', 'urutan' => 1]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'perkakas', 'urutan' => 2]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'burung', 'urutan' => 3]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'kesenian', 'urutan' => 4]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'binatang', 'urutan' => 5]);
        $soal = Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 172, 'teks_soal' => 'Kata yang mempunyai huruf permulaan P adalah .......', 'tipe_format' => 'pilihan_ganda', 'kunci_jawaban' => 'b', 'urutan' => 172]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'bunga', 'urutan' => 1]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'perkakas', 'urutan' => 2]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'burung', 'urutan' => 3]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'kesenian', 'urutan' => 4]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'binatang', 'urutan' => 5]);
        $soal = Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 173, 'teks_soal' => 'Kata yang mempunyai huruf permulaan R adalah .......', 'tipe_format' => 'pilihan_ganda', 'kunci_jawaban' => 'e', 'urutan' => 173]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'bunga', 'urutan' => 1]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'perkakas', 'urutan' => 2]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'burung', 'urutan' => 3]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'kesenian', 'urutan' => 4]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'binatang', 'urutan' => 5]);
        $soal = Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 174, 'teks_soal' => 'Kata yang mempunyai huruf permulaan S adalah .......', 'tipe_format' => 'pilihan_ganda', 'kunci_jawaban' => 'a', 'urutan' => 174]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'bunga', 'urutan' => 1]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'perkakas', 'urutan' => 2]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'burung', 'urutan' => 3]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'kesenian', 'urutan' => 4]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'binatang', 'urutan' => 5]);
        $soal = Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 175, 'teks_soal' => 'Kata yang mempunyai huruf permulaan T adalah .......', 'tipe_format' => 'pilihan_ganda', 'kunci_jawaban' => 'c', 'urutan' => 175]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'bunga', 'urutan' => 1]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'perkakas', 'urutan' => 2]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'burung', 'urutan' => 3]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'kesenian', 'urutan' => 4]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'binatang', 'urutan' => 5]);
        $soal = Soal::create(['alat_tes_id' => $alatTes->id, 'nomor' => 176, 'teks_soal' => 'Kata yang mempunyai huruf permulaan U adalah .......', 'tipe_format' => 'pilihan_ganda', 'kunci_jawaban' => 'd', 'urutan' => 176]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'bunga', 'urutan' => 1]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'perkakas', 'urutan' => 2]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'burung', 'urutan' => 3]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'kesenian', 'urutan' => 4]);
        OpsiJawaban::create(['soal_id' => $soal->id, 'teks_opsi' => 'binatang', 'urutan' => 5]);
        $this->command->info('Soal IST selesai');
    }
}