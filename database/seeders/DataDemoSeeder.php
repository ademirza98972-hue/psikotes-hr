<?php

namespace Database\Seeders;

use App\Models\AlatTes;
use App\Models\User;
use App\Services\ScoringEngineService;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

/**
 * Data demo perusahaan: departemen, posisi, karyawan, kandidat, akun HR, sesi tes,
 * dan jawaban peserta yang diskor lewat ScoringEngineService (jalur yang sama dengan peserta asli).
 *
 * MENGHAPUS semua data bisnis lama (kecuali Super Admin, bank soal, norma, dimensi).
 * Jalankan: php artisan db:seed --class=DataDemoSeeder
 * Semua akun demo berpassword "password". Email memakai domain .test agar reset password tidak terkirim ke siapa pun.
 */
class DataDemoSeeder extends Seeder
{
    public const PASSWORD = 'password';
    private const ALAT_ASLI = ['CFIT', 'EPPS', 'PAP', 'KRP', 'IST'];
    private const PERAN_ASLI = ['Super Admin', 'Admin HR', 'HR Viewer', 'Kandidat', 'Karyawan'];

    private const DEPARTEMEN = [
        'Human Capital & GA'        => ['HR Manager', 'HR Business Partner', 'Staff Rekrutmen', 'Staff Payroll', 'Staff General Affairs', 'Management Trainee'],
        'Finance & Accounting'      => ['Finance Manager', 'Accounting Supervisor', 'Staff Accounting', 'Staff Pajak', 'Kasir'],
        'Information Technology'    => ['IT Manager', 'System Analyst', 'Programmer', 'IT Support'],
        'Operasional Tambang'       => ['Mine Manager', 'Mine Supervisor', 'Mine Planner', 'Foreman Produksi', 'Dispatcher', 'Operator Alat Berat'],
        'Plant & Maintenance'       => ['Plant Manager', 'Planner Maintenance', 'Mekanik Alat Berat', 'Electrician'],
        'HSE'                       => ['HSE Supervisor', 'Safety Officer', 'Environmental Officer', 'Paramedis'],
        'Supply Chain & Logistik'   => ['SCM Supervisor', 'Staff Purchasing', 'Staff Gudang'],
        'Legal & Perizinan'         => ['Legal Officer', 'Staff Perizinan'],
        'Pelabuhan & Shipping'      => ['Port Supervisor', 'Checker Pelabuhan', 'Staff Dokumen Ekspor'],
    ];

    /** [kunci, nama, jk, tanggal lahir, pendidikan, posisi, tahun masuk, status] */
    private const KARYAWAN = [
        ['norhayati', 'Norhayati', 'P', '1979-05-14', 'S2', 'HR Manager', 2008, 'aktif'],
        ['iqbal', 'Gusti Muhammad Iqbal', 'L', '1986-10-02', 'S1', 'HR Business Partner', 2013, 'aktif'],
        ['rina', 'Rina Marlina', 'P', '1994-03-21', 'S1', 'Staff Rekrutmen', 2019, 'aktif'],
        ['eko', 'Eko Prasetyo', 'L', '1980-07-30', 'S2', 'Finance Manager', 2010, 'aktif'],
        ['lia', 'Lia Kurniasih', 'P', '1989-12-11', 'S1', 'Accounting Supervisor', 2014, 'aktif'],
        ['hendri', 'Hendri Saputra', 'L', '1984-01-25', 'S1', 'IT Manager', 2012, 'aktif'],
        ['arif', 'Arif Budiman', 'L', '1995-09-09', 'S1', 'System Analyst', 2020, 'aktif'],
        ['syamsul', 'Syamsul Bahri', 'L', '1976-04-17', 'S1', 'Mine Manager', 2007, 'aktif'],
        ['rudi', 'Rudi Hartono', 'L', '1983-08-05', 'S1', 'Mine Supervisor', 2011, 'aktif'],
        ['wahyu', 'Wahyu Hidayat', 'L', '1991-02-13', 'S1', 'Mine Planner', 2016, 'aktif'],
        ['samsul', 'Samsul Arifin', 'L', '1981-11-28', 'S1', 'Plant Manager', 2009, 'aktif'],
        ['dedi', 'Dedi Irawan', 'L', '1988-06-19', 'SMK', 'Electrician', 2015, 'aktif'],
        ['zainal', 'Muhammad Zainal Abidin', 'L', '1982-03-03', 'S1', 'HSE Supervisor', 2011, 'aktif'],
        ['nurul', 'Nurul Hidayah', 'P', '1993-10-27', 'D3', 'Paramedis', 2018, 'aktif'],
        ['sri', 'Sri Wahyuni', 'P', '1987-05-08', 'S1', 'SCM Supervisor', 2013, 'aktif'],
        ['andi', 'Andi Firmansyah', 'L', '1992-12-01', 'S1', 'Staff Purchasing', 2017, 'aktif'],
        ['bayu', 'Bayu Anggara', 'L', '1996-07-22', 'SMA', 'Staff Gudang', 2019, 'aktif'],
        ['yohanes', 'Yohanes Kristian', 'L', '1985-02-16', 'S1', 'Legal Officer', 2014, 'aktif'],
        ['rifai', 'Ahmad Rifai', 'L', '1980-09-12', 'D3', 'Port Supervisor', 2010, 'aktif'],
        ['firdaus', 'Firdaus', 'L', '1994-04-04', 'SMA', 'Checker Pelabuhan', 2018, 'aktif'],
        ['mega', 'Mega Silvia', 'P', '1995-08-30', 'S1', 'Staff Dokumen Ekspor', 2020, 'aktif'],
        // Peserta asesmen promosi supervisor
        ['agus', 'Agus Salim', 'L', '1987-04-12', 'D3', 'Foreman Produksi', 2012, 'aktif'],
        ['bambang', 'Bambang Hermawan', 'L', '1985-09-03', 'SMA', 'Foreman Produksi', 2010, 'aktif'],
        ['yudi', 'Yudi Kurniawan', 'L', '1990-12-22', 'S1', 'Planner Maintenance', 2015, 'aktif'],
        ['fitri', 'Fitri Handayani', 'P', '1991-06-15', 'S1', 'Staff Accounting', 2016, 'aktif'],
        ['joko', 'Joko Susilo', 'L', '1986-02-28', 'SMK', 'Mekanik Alat Berat', 2011, 'aktif'],
        ['ratna', 'Ratna Dewi', 'P', '1992-08-08', 'S1', 'Safety Officer', 2017, 'aktif'],
        // Karyawan baru (sesi Desember, belum mengerjakan)
        ['dimas', 'Dimas Aditya', 'L', '1999-05-05', 'S1', 'Programmer', 2026, 'aktif'],
        ['sarah', 'Sarah Amelia', 'P', '1998-11-18', 'S1', 'Staff Payroll', 2026, 'aktif'],
        ['ilham', 'Ilham Nugraha', 'L', '2001-01-23', 'SMA', 'Dispatcher', 2026, 'aktif'],
        // Sudah pensiun: akun dinonaktifkan
        ['suryanto', 'Suryanto', 'L', '1966-03-10', 'SMA', 'Operator Alat Berat', 1998, 'nonaktif'],
    ];

    /** [kunci, nama, jk, tanggal lahir, pendidikan, posisi dilamar, status akun] */
    private const KANDIDAT = [
        // Rekrutmen operator alat berat
        ['rizky', 'Muhammad Rizky Ramadhani', 'L', '1998-03-14', 'SMK', 'Operator Alat Berat', 'aktif'],
        ['syarif', 'Ahmad Syarifuddin', 'L', '1995-07-02', 'SMA', 'Operator Alat Berat', 'aktif'],
        ['rahmadi', 'Rahmadi', 'L', '1999-11-21', 'SMK', 'Operator Alat Berat', 'aktif'],
        ['fauzi', 'Akhmad Fauzi', 'L', '1993-01-09', 'SMA', 'Operator Alat Berat', 'aktif'],
        ['supri', 'Supriyadi', 'L', '1997-05-30', 'SMK', 'Operator Alat Berat', 'aktif'],
        ['hendra', 'Hendra Gunawan', 'L', '2000-08-17', 'SMA', 'Operator Alat Berat', 'aktif'],
        // Rekrutmen finance
        ['aisyah', 'Noor Aisyah', 'P', '1999-02-11', 'S1', 'Staff Accounting', 'aktif'],
        ['mahmudah', 'Siti Mahmudah', 'P', '1997-09-25', 'S1', 'Staff Accounting', 'aktif'],
        ['dian', 'Dian Puspitasari', 'P', '1996-12-03', 'S1', 'Staff Pajak', 'aktif'],
        ['rizal', 'Rizal Fahmi', 'L', '1998-06-19', 'S1', 'Staff Accounting', 'aktif'],
        ['annisa', 'Annisa Rahmah', 'P', '2000-04-07', 'D3', 'Kasir', 'aktif'],
        // Management trainee (lulusan baru; usia ≤ 20 memakai norma usia muda)
        ['fadhil', 'Fadhil Akbar', 'L', '2004-01-15', 'S1', 'Management Trainee', 'aktif'],
        ['nabila', 'Nabila Zahra', 'P', '2006-03-02', 'D3', 'Management Trainee', 'aktif'],
        ['galih', 'Galih Prasetyo', 'L', '2003-10-28', 'S1', 'Management Trainee', 'aktif'],
        ['aulia', 'Aulia Rahman', 'L', '2004-06-10', 'S1', 'Management Trainee', 'aktif'],
        ['putri', 'Putri Ayu Lestari', 'P', '2005-12-20', 'D3', 'Management Trainee', 'aktif'],
        ['rendy', 'Rendy Saputra', 'L', '2003-02-14', 'S1', 'Management Trainee', 'aktif'],
        // Belum dijadwalkan
        ['taufik', 'Taufik Hidayat', 'L', '1996-10-05', 'SMK', 'Electrician', 'aktif'],
        ['maya', 'Maya Anggraini', 'P', '1998-01-29', 'S1', 'Staff Rekrutmen', 'aktif'],
        // Menunggu verifikasi HR
        ['yoga', 'Yoga Pratama', 'L', '1999-07-07', 'SMK', 'Mekanik Alat Berat', 'menunggu_verifikasi'],
        ['wulan', 'Wulan Sari', 'P', '1997-04-16', 'D3', 'Paramedis', 'menunggu_verifikasi'],
        ['irfan', 'Irfan Maulana', 'L', '2000-09-01', 'D3', 'IT Support', 'menunggu_verifikasi'],
        // Ditolak saat verifikasi
        ['bayus', 'Bayu Setiawan', 'L', '1994-12-12', 'SMA', 'Checker Pelabuhan', 'ditolak'],
        ['lestari', 'Lestari Handayani', 'P', '1996-06-06', 'SMA', 'Staff Gudang', 'ditolak'],
    ];

    /** [nama, email, peran] */
    private const STAF_HR = [
        ['Rahmawati Putri', 'rahmawati@jhonlin.test', 'Admin HR'],
        ['Fikri Hamdani', 'fikri@jhonlin.test', 'Admin HR'],
        ['Herlina Wati', 'herlina@jhonlin.test', 'HR Viewer'],
    ];

    /**
     * Sesi tes. peserta = [kunci => kemampuan -1..1 atau null (belum mengerjakan)].
     * Kemampuan mengatur seberapa baik jawaban dummy (variasi hasil di laporan).
     * alat_peserta = alat tes khusus per peserta (subset alat tes sesi); tanpa entri = semua alat tes sesi.
     */
    private function daftarSesi(): array
    {
        // Tanggal relatif terhadap hari seeder dijalankan, supaya sesi "Aktif" selalu sedang berlangsung
        $h = fn (int $hari) => now()->startOfDay()->addDays($hari);
        $bulan = fn (int $hari) => $h($hari)->locale('id')->translatedFormat('F Y');

        return [
            [
                'nama' => 'Rekrutmen Operator Alat Berat — ' . $bulan(-48), 'mulai' => $h(-48), 'selesai' => $h(-44), 'status' => 'Selesai',
                'alat' => ['KRP', 'PAP'], 'departemen' => ['Operasional Tambang'], 'catatan' => true,
                'peserta' => ['rizky' => 0.7, 'syarif' => 0.1, 'rahmadi' => 0.45, 'fauzi' => -0.6, 'supri' => 0.25, 'hendra' => -0.2],
            ],
            [
                'nama' => 'Rekrutmen Staff Finance & Accounting — ' . $bulan(-20), 'mulai' => $h(-20), 'selesai' => $h(-16), 'status' => 'Selesai',
                'alat' => ['IST', 'EPPS', 'PAP', 'KRP'], 'departemen' => ['Finance & Accounting'], 'catatan' => false,
                'peserta' => ['aisyah' => 0.8, 'mahmudah' => 0.3, 'dian' => 0.05, 'rizal' => -0.45, 'annisa' => 0.5],
                'alat_peserta' => ['annisa' => ['PAP', 'KRP'], 'dian' => ['IST', 'EPPS']],
            ],
            [
                'nama' => 'Asesmen Promosi Supervisor ' . $h(-13)->year, 'mulai' => $h(-13), 'selesai' => $h(-9), 'status' => 'Selesai',
                'alat' => ['IST', 'EPPS', 'PAP'], 'departemen' => ['Operasional Tambang', 'Plant & Maintenance', 'Finance & Accounting', 'HSE'], 'catatan' => true,
                'peserta' => ['agus' => 0.55, 'bambang' => -0.35, 'yudi' => 0.75, 'fitri' => 0.4, 'joko' => 0.0, 'ratna' => 0.6],
                'alat_peserta' => ['bambang' => ['PAP'], 'joko' => ['IST', 'PAP']],
            ],
            [
                'nama' => 'Rekrutmen Management Trainee ' . $h(-4)->year, 'mulai' => $h(-4), 'selesai' => $h(6), 'status' => 'Aktif',
                'alat' => ['IST', 'EPPS', 'PAP', 'KRP'], 'departemen' => ['Human Capital & GA'], 'catatan' => false,
                'peserta' => ['fadhil' => 0.65, 'nabila' => 0.35, 'galih' => -0.15, 'aulia' => null, 'putri' => null, 'rendy' => null],
                // Putri hanya PAPI (±30 menit): cocok untuk demo mengerjakan tes langsung
                'alat_peserta' => ['galih' => ['IST', 'PAP'], 'aulia' => ['IST', 'PAP'], 'putri' => ['PAP']],
            ],
            [
                'nama' => 'Asesmen Karyawan Baru — ' . $bulan(8), 'mulai' => $h(8), 'selesai' => $h(12), 'status' => 'Draft',
                'alat' => ['IST', 'PAP', 'KRP'], 'departemen' => ['Information Technology', 'Human Capital & GA', 'Operasional Tambang'], 'catatan' => false,
                'peserta' => ['dimas' => null, 'sarah' => null, 'ilham' => null],
            ],
        ];
    }

    private ScoringEngineService $engine;
    private array $posisi = [];
    private array $user = [];

    public function run(): void
    {
        mt_srand(20261129);
        $this->engine = app(ScoringEngineService::class);

        $this->bersihkan();
        $this->buatMaster();
        $this->buatAkun();
        foreach ($this->daftarSesi() as $sesi) {
            $this->buatSesi($sesi);
        }

        $this->command?->info('Data demo siap: ' . count(self::KARYAWAN) . ' karyawan, ' . count(self::KANDIDAT) . ' kandidat, '
            . count($this->daftarSesi()) . ' sesi tes. Password semua akun demo: ' . self::PASSWORD);
    }

    private function bersihkan(): void
    {
        $superAdmin = User::withTrashed()->whereHas('peran', fn ($q) => $q->where('nama_peran', 'Super Admin'))->orderBy('id')->value('id');

        foreach (['log_aktivitas_tes', 'peserta_alat_tes', 'peserta_sesi_tes', 'jawaban_peserta', 'grid_input_peserta', 'hasil_kolom_grid',
            'hasil_skor_peserta', 'alat_tes_sesi_tes', 'departemen_sesi_tes', 'sesi_tes', 'data_karyawan', 'profil_kandidat'] as $tabel) {
            DB::table($tabel)->delete();
        }
        DB::table('sessions')->where('user_id', '!=', $superAdmin)->delete();
        DB::table('users')->where('id', '!=', $superAdmin)->delete();
        DB::table('posisi')->delete();
        DB::table('departemen')->delete();
        DB::table('peran')->whereNotIn('nama_peran', self::PERAN_ASLI)->delete();
        // Alat tes coba-coba buatan pengguna (soal, opsi, dimensi, norma ikut terhapus lewat cascade)
        DB::table('alat_tes')->whereNotIn('kode', self::ALAT_ASLI)->delete();

        // Nomor urut mulai rapi lagi (ALTER = commit implisit, jadi hanya di luar transaksi/test)
        if (DB::transactionLevel() === 0) {
            foreach (['users', 'departemen', 'posisi', 'sesi_tes', 'peserta_sesi_tes', 'data_karyawan', 'profil_kandidat'] as $tabel) {
                DB::statement("ALTER TABLE `{$tabel}` AUTO_INCREMENT = 1");
            }
        }
    }

    private function buatMaster(): void
    {
        $waktu = Carbon::parse('2026-01-05 08:00');
        foreach (self::DEPARTEMEN as $departemen => $daftarPosisi) {
            $id = DB::table('departemen')->insertGetId(['nama_departemen' => $departemen, 'created_at' => $waktu, 'updated_at' => $waktu]);
            foreach ($daftarPosisi as $posisi) {
                $this->posisi[$posisi] = [
                    DB::table('posisi')->insertGetId(['nama_posisi' => $posisi, 'departemen_id' => $id, 'created_at' => $waktu, 'updated_at' => $waktu]),
                    $id,
                ];
            }
        }
    }

    private function buatAkun(): void
    {
        $hash = Hash::make(self::PASSWORD);
        $peran = DB::table('peran')->pluck('id', 'nama_peran');

        foreach (self::KARYAWAN as $i => [$kunci, $nama, $jk, $lahir, $pendidikan, $posisi, $masuk, $status]) {
            $idKaryawan = 'JG' . substr((string) $masuk, -2) . str_pad((string) (100 + $i), 4, '0', STR_PAD_LEFT);
            $dibuat = $masuk === 2026 ? now()->subDays(9)->setTime(9, 0) : Carbon::create(2026, 1, 6, 9);

            $userId = DB::table('users')->insertGetId([
                // Staf kantor (S1/S2) punya email perusahaan; karyawan lapangan login dengan ID karyawan saja
                'name' => $nama, 'id_karyawan' => $idKaryawan, 'email' => in_array($pendidikan, ['S1', 'S2'], true) ? $this->email($nama, 'jhonlin.test') : null, 'password' => $hash,
                'tipe_akun' => 'karyawan', 'peran_id' => $peran['Karyawan'], 'status' => $status,
                'must_change_password' => false, 'created_at' => $dibuat, 'updated_at' => $dibuat,
            ]);
            DB::table('data_karyawan')->insert([
                'user_id' => $userId, 'nik_karyawan' => $this->nik($jk, $lahir, $i), 'no_hp' => $this->noHp(),
                'jenis_kelamin' => $jk, 'tanggal_lahir' => $lahir, 'pendidikan_terakhir' => $pendidikan,
                'departemen_id' => $this->posisi[$posisi][1], 'posisi_id' => $this->posisi[$posisi][0],
                'created_at' => $dibuat, 'updated_at' => $dibuat,
            ]);
            $this->user[$kunci] = $userId;
        }

        foreach (self::KANDIDAT as $i => [$kunci, $nama, $jk, $lahir, $pendidikan, $posisi, $status]) {
            $dibuat = now()->subDays(75)->setTime(10, 0)->addDays($i * 3);
            $userId = DB::table('users')->insertGetId([
                'name' => $nama, 'email' => $this->email($nama), 'password' => $hash,
                'tipe_akun' => 'kandidat', 'peran_id' => $peran['Kandidat'], 'status' => $status,
                'must_change_password' => false, 'created_at' => $dibuat, 'updated_at' => $dibuat,
            ]);
            DB::table('profil_kandidat')->insert([
                'user_id' => $userId, 'no_hp' => $this->noHp(), 'jenis_kelamin' => $jk, 'posisi_id' => $this->posisi[$posisi][0],
                'pendidikan_terakhir' => $pendidikan, 'tanggal_lahir' => $lahir, 'nik_kandidat' => $this->nik($jk, $lahir, 50 + $i),
                'created_at' => $dibuat, 'updated_at' => $dibuat,
            ]);
            $this->user[$kunci] = $userId;
        }

        foreach (self::STAF_HR as [$nama, $email, $namaPeran]) {
            DB::table('users')->insert([
                'name' => $nama, 'email' => $email, 'password' => $hash, 'tipe_akun' => 'custom',
                'peran_id' => $peran[$namaPeran], 'status' => 'aktif', 'must_change_password' => false,
                'created_at' => '2026-01-05 08:00:00', 'updated_at' => '2026-01-05 08:00:00',
            ]);
        }
    }

    private function buatSesi(array $s): void
    {
        $alat = AlatTes::whereIn('kode', $s['alat'])->get()->keyBy('kode');
        $sesiId = DB::table('sesi_tes')->insertGetId([
            'nama_sesi' => $s['nama'], 'tanggal_mulai' => $s['mulai'], 'tanggal_selesai' => $s['selesai'], 'status' => $s['status'],
            'jumlah_peserta' => count($s['peserta']), 'jumlah_selesai' => count(array_filter($s['peserta'], fn ($a) => $a !== null)),
            'created_at' => Carbon::parse($s['mulai'])->subWeek(), 'updated_at' => Carbon::parse($s['mulai'])->subWeek(),
        ]);
        DB::table('alat_tes_sesi_tes')->insert($alat->map(fn ($a) => ['sesi_tes_id' => $sesiId, 'alat_tes_id' => $a->id])->values()->all());
        DB::table('departemen_sesi_tes')->insert(array_map(
            fn ($d) => ['sesi_tes_id' => $sesiId, 'departemen_id' => DB::table('departemen')->where('nama_departemen', $d)->value('id')],
            $s['departemen']
        ));

        $hari = 0;
        foreach ($s['peserta'] as $kunci => $kemampuan) {
            $userId = $this->user[$kunci];
            $selesai = $kemampuan !== null;
            $mulai = Carbon::parse($s['mulai'])->addDays($hari++ % max(1, Carbon::parse($s['mulai'])->diffInDays(Carbon::parse($s['selesai'])) + 1))
                ->setTime(8, mt_rand(0, 50));
            if ($mulai->isFuture()) {
                $mulai = now()->subDay()->setTime(8, mt_rand(0, 50));
            }

            $pesertaId = DB::table('peserta_sesi_tes')->insertGetId([
                'user_id' => $userId, 'sesi_tes_id' => $sesiId,
                'status_pengerjaan' => $selesai ? 'Selesai' : 'Belum Mengerjakan',
                'tanggal_pengerjaan' => $selesai ? $mulai->copy()->addMinutes(170) : null,
                'waktu_mulai' => $selesai ? $mulai : null,
                'created_at' => $s['mulai']->copy()->setTime(7, 0), 'updated_at' => $s['mulai']->copy()->setTime(7, 0),
            ]);
            $alatPeserta = isset($s['alat_peserta'][$kunci]) ? collect($s['alat_peserta'][$kunci])->map(fn ($k) => $alat[$k]) : $alat;
            DB::table('peserta_alat_tes')->insert($alatPeserta->map(fn ($a) => [
                'peserta_sesi_tes_id' => $pesertaId, 'alat_tes_id' => $a->id, 'created_at' => $s['mulai']->copy()->setTime(7, 0), 'updated_at' => $s['mulai']->copy()->setTime(7, 0),
            ])->values()->all());

            if (! $selesai) {
                continue;
            }

            $user = User::with('dataKaryawan', 'profilKandidat')->find($userId);
            foreach ($alatPeserta as $a) {
                match ($a->kode) {
                    'IST' => $this->jawabIst($userId, $sesiId, $a, $kemampuan, $mulai),
                    'EPPS', 'PAP' => $this->jawabPilihanPaksa($userId, $sesiId, $a, $mulai),
                    'KRP' => $this->jawabKraepelin($userId, $sesiId, $a, $kemampuan, $mulai),
                    default => null,
                };
                $this->engine->dispatch($userId, $sesiId, $a->id, $this->engine->kelompokSegmen($user, $a, $mulai));
            }

            $this->logAktivitas($pesertaId, $kemampuan, $mulai);
            if ($s['catatan']) {
                DB::table('peserta_sesi_tes')->where('id', $pesertaId)->update($this->catatanHr($kemampuan));
            }
        }
    }

    private function jawabIst(int $userId, int $sesiId, AlatTes $alat, float $kemampuan, Carbon $mulai): void
    {
        $soal = DB::table('soal')->where('alat_tes_id', $alat->id)->whereNull('deleted_at')->orderBy('nomor')->get();
        $opsi = DB::table('opsi_jawaban')->whereIn('soal_id', $soal->pluck('id'))->orderBy('urutan')->get()->groupBy('soal_id');
        $baris = [];
        $peluangSubtes = [];

        foreach ($soal as $s) {
            $subtes = count(array_filter([20, 40, 60, 76, 96, 116, 136, 156], fn ($batas) => $s->nomor > $batas));
            $peluang = $peluangSubtes[$subtes] ??= min(0.95, max(0.12, 0.55 + 0.3 * $kemampuan + (mt_rand(-12, 12) / 100)));
            $benar = mt_rand() / mt_getrandmax() < $peluang;
            $isi = ['opsi_dipilih_id' => null, 'jawaban_teks' => null];

            if (in_array($s->tipe_format, ['isian_teks', 'isian_angka'], true)) {
                $kunci = json_decode($s->kunci_jawaban ?? '', true);
                $isi['jawaban_teks'] = is_array($kunci)
                    ? ($benar ? ($kunci[mt_rand(0, 3) ? '2' : '1'][0] ?? 'x') : 'benda')
                    : ($benar ? $s->kunci_jawaban : (string) ((int) $s->kunci_jawaban + mt_rand(1, 9)));
            } else {
                $pilihan = $opsi->get($s->id, collect());
                if ($pilihan->isEmpty()) {
                    continue;
                }
                $urutanKunci = ord(strtolower(trim((string) $s->kunci_jawaban))) - 96;
                $dipilih = $benar ? $pilihan->firstWhere('urutan', $urutanKunci) : null;
                $dipilih ??= $pilihan->where('urutan', '!=', $urutanKunci)->values()->get(mt_rand(0, max(0, $pilihan->count() - 2)));
                $isi['opsi_dipilih_id'] = $dipilih?->id;
            }

            $waktu = $mulai->copy()->addSeconds(30 * $s->nomor);
            $baris[] = ['user_id' => $userId, 'sesi_tes_id' => $sesiId, 'soal_id' => $s->id, 'nilai_input' => null,
                'waktu_jawab' => $waktu, 'created_at' => $waktu, 'updated_at' => $waktu] + $isi;
        }

        foreach (array_chunk($baris, 500) as $potongan) {
            DB::table('jawaban_peserta')->insert($potongan);
        }
    }

    /** EPPS & PAPI: tiap peserta punya kecenderungan acak per dimensi, pilihan mengikuti kecenderungan itu. */
    private function jawabPilihanPaksa(int $userId, int $sesiId, AlatTes $alat, Carbon $mulai): void
    {
        $opsi = DB::table('opsi_jawaban as o')
            ->join('soal as s', 's.id', '=', 'o.soal_id')
            ->leftJoin('bobot_opsi_dimensi as b', fn ($j) => $j->on('b.opsi_jawaban_id', '=', 'o.id')->where('b.bobot', '>', 0))
            ->where('s.alat_tes_id', $alat->id)->whereNull('s.deleted_at')
            ->orderBy('s.nomor')->orderBy('o.urutan')
            ->get(['s.id as soal_id', 's.nomor', 's.duplikat_dari_soal_id', 'o.id as opsi_id', 'o.urutan', 'b.dimensi_id'])
            ->groupBy('soal_id');

        $kecenderungan = [];
        $pilihan = [];
        $baris = [];
        // Soal asli dulu, lalu soal ulangan (EPPS konsistensi) supaya bisa meniru jawaban aslinya
        $urut = $opsi->sortBy(fn ($o) => [$o->first()->duplikat_dari_soal_id ? 1 : 0, $o->first()->nomor]);

        foreach ($urut as $soalId => $daftar) {
            $daftar = $daftar->unique('opsi_id')->values();
            if ($daftar->count() < 2) {
                continue;
            }
            $asli = $daftar->first()->duplikat_dari_soal_id;
            if ($asli && isset($pilihan[$asli]) && mt_rand(1, 100) <= 82) {
                $dipilih = $daftar->firstWhere('urutan', $pilihan[$asli]) ?? $daftar->first();
            } else {
                $bobot = [];
                foreach ($daftar as $i => $o) {
                    $bobot[$i] = exp($kecenderungan[$o->dimensi_id ?? 0] ??= mt_rand(-150, 150) / 100);
                }
                $acak = mt_rand() / mt_getrandmax() * array_sum($bobot);
                $dipilih = $daftar->last();
                foreach ($daftar as $i => $o) {
                    if (($acak -= $bobot[$i]) <= 0) {
                        $dipilih = $o;
                        break;
                    }
                }
            }
            $pilihan[$soalId] = $dipilih->urutan;
            $waktu = $mulai->copy()->addMinutes(90)->addSeconds(10 * $dipilih->nomor);
            $baris[] = ['user_id' => $userId, 'sesi_tes_id' => $sesiId, 'soal_id' => $soalId, 'opsi_dipilih_id' => $dipilih->opsi_id,
                'jawaban_teks' => null, 'nilai_input' => null, 'waktu_jawab' => $waktu, 'created_at' => $waktu, 'updated_at' => $waktu];
        }

        foreach (array_chunk($baris, 500) as $potongan) {
            DB::table('jawaban_peserta')->insert($potongan);
        }
    }

    /** 50 kolom: kecepatan & ketelitian mengikuti kemampuan, dengan naik-turun wajar antar kolom. */
    private function jawabKraepelin(int $userId, int $sesiId, AlatTes $alat, float $kemampuan, Carbon $mulai): void
    {
        $detik = (int) ($alat->batas_waktu_per_soal_detik ?: 30);
        $kolom = DB::table('soal')->where('alat_tes_id', $alat->id)->whereNull('deleted_at')->orderBy('nomor')->pluck('teks_soal', 'nomor');
        $dasar = 13 + 5 * $kemampuan;
        // Total salah + terlewat ±1 (kemampuan tinggi) s.d. ±25 (rendah) dari ±700 jawaban; norma: 0–2 baik sekali, 22+ kurang sekali
        $peluangSalah = min(0.05, max(0.001, 0.011 - 0.03 * $kemampuan));
        $input = [];
        $rekap = [];

        foreach ($kolom as $ke => $teks) {
            $angka = array_map('intval', explode(',', $teks));
            $lelah = $kemampuan < 0 ? -0.06 * $ke : 0.02 * $ke;   // yang lemah makin turun di akhir
            $jumlah = (int) max(4, min(count($angka) - 1, round($dasar + $lelah + mt_rand(-25, 25) / 10)));
            $waktuKolom = $mulai->copy()->addMinutes(100)->addSeconds($detik * ($ke - 1));
            [$benar, $salah, $lewat] = [0, 0, 0];

            for ($b = 1; $b <= $jumlah; $b++) {
                if ($b > 1 && $b < $jumlah && mt_rand(1, 1000) <= 3) {   // sesekali terlewat
                    $lewat++;
                    continue;
                }
                $kunci = ($angka[$b - 1] + $angka[$b]) % 10;
                $isBenar = mt_rand() / mt_getrandmax() >= $peluangSalah;
                $isBenar ? $benar++ : $salah++;
                $w = $waktuKolom->copy()->addSeconds((int) ($b * $detik / ($jumlah + 1)));
                $input[] = ['user_id' => $userId, 'sesi_tes_id' => $sesiId, 'alat_tes_id' => $alat->id, 'kolom_ke' => $ke, 'baris_ke' => $b,
                    'jawaban_peserta' => $isBenar ? $kunci : ($kunci + mt_rand(1, 9)) % 10, 'jawaban_benar' => $kunci, 'is_benar' => $isBenar,
                    'waktu_input' => $w, 'created_at' => $w, 'updated_at' => $w];
            }
            $rekap[] = ['user_id' => $userId, 'sesi_tes_id' => $sesiId, 'alat_tes_id' => $alat->id, 'kolom_ke' => $ke,
                'jumlah_benar' => $benar, 'jumlah_salah' => $salah, 'jumlah_kelewat' => $lewat, 'waktu_pakai_detik' => $detik,
                'created_at' => $waktuKolom, 'updated_at' => $waktuKolom];
        }

        foreach (array_chunk($input, 500) as $potongan) {
            DB::table('grid_input_peserta')->insert($potongan);
        }
        DB::table('hasil_kolom_grid')->insert($rekap);
    }

    /** Sebagian kecil peserta pernah pindah tab / keluar layar penuh, supaya catatan pengawasan terlihat di laporan. */
    private function logAktivitas(int $pesertaId, float $kemampuan, Carbon $mulai): void
    {
        $jumlah = $kemampuan < -0.3 ? 3 : (mt_rand(1, 100) <= 20 ? 1 : 0);
        for ($i = 1; $i <= $jumlah; $i++) {
            DB::table('log_aktivitas_tes')->insert([
                'peserta_sesi_tes_id' => $pesertaId,
                'tipe_kejadian' => $i % 2 ? 'pindah_tab' : 'keluar_fullscreen',
                'mencurigakan' => true, 'keterangan' => null,
                'created_at' => $mulai->copy()->addMinutes(20 * $i + mt_rand(0, 15)),
            ]);
        }
    }

    private function catatanHr(float $kemampuan): array
    {
        return match (true) {
            $kemampuan >= 0.4 => ['rekomendasi_hr' => 'disarankan', 'catatan_hr' => 'Hasil tes dan wawancara sejalan. Lanjut ke tahap berikutnya.'],
            $kemampuan >= -0.1 => ['rekomendasi_hr' => 'dipertimbangkan', 'catatan_hr' => 'Perlu pendampingan di awal; bandingkan dengan hasil wawancara user.'],
            default => ['rekomendasi_hr' => 'tidak_disarankan', 'catatan_hr' => 'Hasil tes belum sesuai kebutuhan posisi; dapat dipertimbangkan untuk posisi lain.'],
        };
    }

    /** NIK KTP 16 digit: kode wilayah Kalimantan Selatan + tanggal lahir (perempuan +40) + nomor urut. */
    private function nik(string $jk, string $lahir, int $urut): string
    {
        $t = Carbon::parse($lahir);
        $wilayah = ['631001', '630201', '637101', '637201', '631004'][$urut % 5];

        return $wilayah . str_pad((string) ($t->day + ($jk === 'P' ? 40 : 0)), 2, '0', STR_PAD_LEFT)
            . $t->format('m') . $t->format('y') . str_pad((string) ($urut + 1), 4, '0', STR_PAD_LEFT);
    }

    private function noHp(): string
    {
        return ['0812', '0813', '0821', '0852', '0857', '0878'][mt_rand(0, 5)] . mt_rand(1000, 9999) . mt_rand(1000, 9999);
    }

    private function email(string $nama, string $domain = 'mail.test'): string
    {
        $kata = explode(' ', strtolower($nama));

        return (count($kata) > 1 ? $kata[0] . '.' . end($kata) : $kata[0] . mt_rand(10, 99)) . '@' . $domain;
    }
}
