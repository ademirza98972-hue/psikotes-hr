# Psikotes HR — Jhonlin Group

Sistem psikotes online untuk Departemen Human Capital. Kandidat dan karyawan mengerjakan tes dari browser. Jawaban diskor otomatis sesuai norma, dan HR menerima laporan hasil tes yang siap dicetak. Semua ini menggantikan lembar Excel yang sebelumnya dipakai untuk skoring.

## Fitur utama

- **Alat tes:** IST, EPPS, PAPI Kostick, dan Kraepelin. Ada panduan dan contoh soal sebelum tiap tes, soal diacak per peserta, dan waktu dibatasi otomatis.
- **Skoring otomatis:** kelompok norma dipilih sendiri dari data peserta.
  - IST: menurut usia, termasuk norma usia di bawah 21 tahun.
  - EPPS: menurut usia dan jenis kelamin.
  - Kraepelin: menurut pendidikan dan jenis kelamin.
- **Laporan hasil tes:** ringkasan berbahasa HR (Kemampuan Umum, Kepribadian, Sikap Kerja, Gaya Kerja), kolom rekomendasi HR, serta versi cetak dan PDF.
- **Penjadwalan tes:** sesi tes per departemen dan alat tes, dengan pemantauan peserta selama tes (pindah tab, keluar layar penuh).
- **Data master:** karyawan (termasuk impor), kandidat beserta verifikasinya, departemen, posisi, peran dan izin akses, bank soal, serta Data Terhapus untuk memulihkan data.

## Alamat halaman

| Halaman | URL |
|---|---|
| Login peserta (kandidat & karyawan) | `/login` |
| Login Admin / HR | `/admin/login` |
| Pendaftaran kandidat | `/daftar` |

Kedua portal login dipisah dan tidak saling menautkan. Akun peserta ditolak di login admin, begitu juga sebaliknya.

## Teknologi

Laravel 13 (PHP 8.3), MySQL, Blade + Tailwind CSS 4 + Alpine.js, Vite, dan DomPDF untuk laporan PDF.

## Menjalankan di komputer lokal (Laragon)

```bash
composer install
npm install && npm run build
cp .env.example .env        # atur DB_DATABASE, DB_USERNAME, DB_PASSWORD
php artisan key:generate
php artisan migrate --seed  # tabel, bank soal, norma, dan data demo
php artisan storage:link
```

Setiap kali class Tailwind di Blade atau `resources/css/app.css` berubah, jalankan `npm run build` lagi.

## Data demo

`php artisan db:seed --class=DataDemoSeeder` mengisi data contoh perusahaan:

- 9 departemen dan 31 karyawan
- 24 kandidat
- 5 sesi tes beserta hasilnya

Tanggal sesi dihitung dari hari seeder dijalankan. **Perintah ini menghapus data karyawan, kandidat, sesi, dan hasil tes yang ada** (bank soal, norma, dan akun Super Admin tetap).

Semua akun demo memakai password `password`.

| Peran | Login |
|---|---|
| Super Admin | `superadmin@psikotes-hr.test` |
| Admin HR | `rahmawati@jhonlin.test` |
| HR Viewer | `herlina@jhonlin.test` |
| Kandidat (sesi aktif, IST + PAPI) | `aulia.rahman@mail.test` |
| Kandidat (sesi aktif, PAPI saja ±30 menit) | `putri.lestari@mail.test` |
| Karyawan | ID karyawan, mis. `JG080100` |

## Pengujian

```bash
php artisan test
```

`SmokeSemuaHalamanTest` membuka semua halaman admin untuk tiap peran, semua laporan hasil tes (detail, cetak, PDF), dan portal peserta.

Riwayat perbaikan beserta akar masalahnya ada di `CHANGELOG_FIXES.md`.
