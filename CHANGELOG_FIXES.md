# CHANGELOG FIXES

Terbaru → terlama. Hanya tulis setelah terverifikasi.

---

### Fix #62 — Panduan Tes peserta masih menampilkan kode "KRP"/"PAP"

| Field | Detail |
|---|---|
| Tanggal | 2026-11-29 |
| File | `resources/views/peserta/panduan.blade.php` |
| Masalah | Daftar "Jenis Tes" di halaman Panduan Tes peserta memakai chip kode mentah (KRP di samping "Kraepelin"). Terlewat di Fix #55/#57. |
| Akar | Chip menampilkan `kode_alat_tes` langsung. |
| Fix | Chip memakai `label_alat_tes()` dan disembunyikan bila sama dengan nama tes. |
| Verifikasi | Cek visual putaran akhir (15 halaman: HR Viewer & Admin HR melihat laporan, dashboard Admin HR, dialog Tambah Admin/Ubah Peran/Ubah Sesi/Tambah Alat Tes/Departemen/Posisi, profil karyawan & kandidat, lupa password portal admin, Panduan Tes). Tidak ada chip kode mentah tersisa di view peserta (grep). Suite **106/106**. |
| Pelajaran | Saat mengganti tampilan sebuah data, grep semua view yang menampilkannya sekaligus. |
| Log Keyword | chip KRP, panduan tes peserta, label_alat_tes |
| Deploy | `npm run build`. |

---

### Fix #61 — HR Viewer bisa mengubah kesimpulan & rekomendasi; izin "Review hasil tes" berlabel "Belum dipakai"

| Field | Detail |
|---|---|
| Tanggal | 2026-11-29 |
| File | `app/Http/Requests/SimpanCatatanHasilTesRequest.php`, `resources/views/admin/hasil-tes/detail.blade.php`, `app/Http/Controllers/Admin/PeranController.php`, `resources/views/admin/peran/index.blade.php`, `tests/Feature/KesimpulanHasilTesIzinTest.php` (baru) |
| Masalah | Form Kesimpulan & Rekomendasi di laporan bisa disimpan siapa pun yang boleh melihat hasil tes, termasuk HR Viewer (peran yang seharusnya hanya melihat). Izin `hasil_tes.review` ada di DB tetapi tidak mengatur apa pun, sehingga dialog Tambah/Ubah Peran menampilkan label "Belum dipakai". |
| Akar | `SimpanCatatanHasilTesRequest::authorize()` selalu `true`; route hanya dilindungi `izin:hasil_tes.lihat`. |
| Fix | Simpan kesimpulan mensyaratkan izin `hasil_tes.review` (Super Admin & Admin HR punya; HR Viewer tidak). Tanpa izin: panel tampil baca-saja (badge rekomendasi + catatan, atau "Belum diisi oleh Admin HR"). Mekanisme & label "Belum dipakai" dihapus; keterangan izin: "Mengisi kesimpulan & rekomendasi HR pada laporan". |
| Verifikasi | Test: HR Viewer melihat catatan & rekomendasi tanpa tombol simpan, POST → 403 dan nilai tidak berubah; Admin HR bisa menyimpan. Suite **106/106**. |
| Pelajaran | Setiap aksi tulis perlu izin sendiri, bukan menumpang izin lihat; izin yang tidak mengatur apa pun sebaiknya dipakai atau dihapus, jangan dibiarkan. |
| Log Keyword | HR Viewer, kesimpulan rekomendasi, hasil_tes.review, Belum dipakai, izin review, simpanCatatan, authorize |
| Deploy | `npm run build` (sudah di lokal). |

---

### Fix #60 — Norma: tidak ada cara mengunduh norma yang dipakai; CSV hasil simpan Excel Indonesia ditolak saat import

| Field | Detail |
|---|---|
| Tanggal | 2026-11-29 |
| File | `app/Http/Controllers/Admin/AlatTesController.php` (`unduhNorma`, `uploadNorma`), `routes/web.php`, `resources/views/admin/alat-tes/norma.blade.php`, `tests/Feature/NormaUnduhImportTest.php` (baru) |
| Masalah | Norma hanya bisa diisi lewat import CSV, tanpa cara mengambil norma yang sedang dipakai sebagai cadangan/bahan revisi psikolog. Halaman tidak menjelaskan bahwa norma adalah tabel baku buku manual (user mengira harus bisa diisi manual). File CSV yang disimpan Excel setelan Indonesia (BOM, pemisah `;`, desimal koma) ditolak: "Header CSV kurang". |
| Akar | Belum ada ekspor; parser import memakai `str_getcsv` default (koma) dan header tanpa membuang BOM. |
| Fix | Keputusan bersama user: norma tidak diisi manual per angka (standar psikologi: tabel baku manual tes, diganti hanya atas persetujuan psikolog). Ditambah tombol "Unduh CSV" (format sama dengan import, baris `sep=,` agar Excel Indonesia memisah kolom) dan catatan "Norma berasal dari buku manual tes dan hanya diganti atas persetujuan psikolog." Import kini membuang BOM & baris `sep=`, mendeteksi pemisah `;`, dan menerima desimal koma. `sumber_dimensi_id` tidak diekspor (tidak dipakai, 0 baris berisi). |
| Verifikasi | Test: unduh norma Kraepelin (120 baris) → import ulang "ganti semua" → isi identik; versi Excel (BOM + `;` + desimal koma) → identik. Screenshot halaman norma. Suite **105/105**. |
| Pelajaran | Fitur import yang dipakai lewat Excel harus diuji dengan format simpan Excel setelan lokal, bukan hanya CSV koma. |
| Log Keyword | norma manual, unduh norma, export CSV norma, import norma Excel, titik koma, BOM, sep=, buku manual psikolog |
| Deploy | Tidak ada langkah tambahan. |

---

### Fix #59 — PDF laporan berantakan: tabel menyempit, konten menempel tepi kertas, halaman kosong

| Field | Detail |
|---|---|
| Tanggal | 2026-11-29 |
| File | `resources/views/admin/hasil-tes/pdf.blade.php` |
| Masalah | Di PDF unduhan: tabel Identitas & Hasil Utama lebih sempit dari bingkai kotaknya, garis header hanya sepanjang isi, konten menempel ke tepi kertas (margin 0), halaman 2 hanya berisi judul "LAMPIRAN" (kosong), halaman EPPS lanjutan nyaris kosong, total 8 halaman. |
| Akar | `table` tanpa `width:100%` (dompdf menyusutkan tabel ke isinya); `* { margin:0 }` ikut menghapus margin `@page` di dompdf; `table`/`.container-formal { page-break-inside: avoid }` mendorong tabel panjang utuh ke halaman berikutnya sehingga tersisa halaman kosong. |
| Fix | Semua tabel `width:100%` (tabel logo di header memakai kelas `pas`); reset margin hanya untuk elemen tertentu; bingkai kotak per bagian diganti judul bergaris bawah; lebar kolom identitas (17/33%) & hasil utama (18/36%); tabel boleh berlanjut antar-halaman per baris (`tr { page-break-inside: avoid }`, `thead` diulang); jarak narasi & tanda tangan dirapatkan agar halaman 1 muat. |
| Verifikasi | PDF Noor Aisyah (4 alat tes) dirender & dicek per halaman: 8 → 7 halaman, halaman 1 memuat identitas sampai tanda tangan, margin kiri 40 pt (≈14 mm), tidak ada halaman kosong, tidak ada glyph rusak. Suite **104/104**. |
| Pelajaran | Di dompdf: selalu `width:100%` pada tabel, jangan reset margin lewat `*`, dan hindari `page-break-inside: avoid` pada tabel yang bisa lebih panjang dari satu halaman. |
| Log Keyword | PDF berantakan, dompdf, tabel sempit, halaman kosong, margin PDF, page-break-inside, pdf.blade |
| Deploy | Tidak ada langkah tambahan. |

---

### Fix #58 — Halaman error bawaan Laravel berbahasa Inggris (mis. "419 Page Expired" saat login dibiarkan terbuka)

| Field | Detail |
|---|---|
| Tanggal | 2026-11-29 |
| File | `resources/views/errors/{layout,403,404,419,429,500,503}.blade.php` (baru), `resources/views/admin/bank-soal/form.blade.php`, `resources/views/admin/akun-karyawan/index.blade.php`, `tests/Feature/SmokeSemuaHalamanTest.php` |
| Masalah | Tidak ada view error sendiri: peserta/HR melihat halaman polos Laravel "419 Page Expired", "404 Not Found", "403 Forbidden". 419 muncul bila halaman login/form dibiarkan terbuka > 2 jam (SESSION_LIFETIME=120) lalu dikirim. Teks bantuan form edit soal "PNG/JPG" padahal gambar soal WebP dan validasi `image` menerimanya; contoh ID karyawan "KRY-001" tidak sesuai format data (JG…). |
| Akar | `resources/views/errors` belum pernah dibuat. |
| Fix | Layout error dengan gaya inline (tetap tampil walau aset build/DB bermasalah), logo, kode, judul & pesan berbahasa Indonesia, tombol Kembali + tujuan. 419: tombol "Muat ulang halaman" ke `url()->previous()` (bukan URL POST saat ini, yang akan 405). Teks bantuan soal "JPG, PNG, atau WebP"; contoh ID "JG190102". |
| Verifikasi | 419 dipicu sungguhan (POST /login tanpa token), 404 dan 403 lewat request asli, screenshot dicek. Cek visual dialog Tambah Karyawan, Impor Excel, Tambah Penjadwalan, Tambah Kandidat, form edit soal FA, PDF laporan (8 halaman), tampilan HP (laporan, soal, Kraepelin). Smoke test menambah cek teks 403 & 404. Suite **104/104**. |
| Pelajaran | Halaman error ikut dicek sebelum demo; tujuan tombol di halaman 419 jangan URL POST. |
| Log Keyword | 419 Page Expired, halaman error, 404, 403, errors/layout, sesi halaman berakhir, KRY-001, PNG/JPG WebP |
| Deploy | Tidak ada langkah tambahan. |

---

### Fix #57 — Halaman tes: kode PAP/KRP tampil ke peserta, sisa huruf PDF di gambar opsi FA, catatan profil Super Admin keliru

| Field | Detail |
|---|---|
| Tanggal | 2026-11-29 |
| File | `resources/views/peserta/pengerjaan-soal.blade.php`, `resources/views/peserta/kraepelin.blade.php`, `resources/views/profil/index.blade.php`, `database/seeders/data/ist-gambar/fa-opsi1-{b,c}.webp`, `fa-opsi2-{c,d}.webp` |
| Masalah | Cek visual 26 jenis halaman pengerjaan (panduan EPPS/PAPI/Kraepelin, 8 panduan subtes IST, hafalan ME, soal tiap alat tes & tipe format, Kraepelin, selesai) dan halaman admin tersisa. Chip soal menampilkan kode "PAP", halaman Kraepelin chip "KRP" di samping judul "Tes Kraepelin". Gambar opsi FA set 1 (b, c) dan set 2 (c, d) memuat ujung huruf label dari PDF di bagian bawah (terlihat sebagai bintik). Profil Super Admin: "Data di atas hanya bisa diubah oleh Admin/HR". |
| Akar | `label_alat_tes()` (Fix #55) belum dipakai di halaman pengerjaan. Pemotongan gambar opsi (Fix #50) menyertakan beberapa baris huruf label di bawah bentuk. Teks catatan profil sama untuk semua tipe akun. |
| Fix | Chip soal memakai `label_alat_tes()`; chip Kraepelin dihapus. 4 gambar dipotong di celah kosong di atas sisa huruf (+8 px), disalin ulang lewat `IstGambarSeeder`. Catatan profil untuk akun admin/staff: "Nama dan email diubah lewat menu Admin & Staff." |
| Verifikasi | Lembar kontak 15 gambar opsi dicek visual; WU c hanya tekstur arsiran (tidak diubah). HTML halaman pengerjaan diambil lewat robot peserta (4 alat tes) lalu di-screenshot. Suite **104/104**. |
| Pelajaran | Saat memotong gambar dari PDF, cek celah putih antara bentuk dan label di bawahnya. |
| Log Keyword | chip PAP KRP, label_alat_tes, gambar opsi FA, bintik, huruf label PDF, profil Super Admin |
| Deploy | `php artisan db:seed --class=IstGambarSeeder` (sudah di lokal), `npm run build`. |

---

### Fix #56 — Peserta multi-alat-tes: jawaban hilang saat waktu habis, IST terlewat setelah Kraepelin, error 405 di subtes terakhir IST

| Field | Detail |
|---|---|
| Tanggal | 2026-11-29 |
| File | `app/Http/Controllers/PengerjaanTesController.php`, `tests/Feature/AlurPengerjaanKombinasiTest.php` (baru), `database/seeders/DataDemoSeeder.php` |
| Masalah | Peserta dalam satu sesi bisa mendapat alat tes berbeda (A saja, A+B, ...). Robot peserta (test HTTP end-to-end) menemukan: (1) waktu total EPPS/PAPI habis → `timeoutSesi` menimpa SEMUA soal dengan jawaban kosong → 10 jawaban terisi jadi 0, skor nol; (2) Kraepelin selesai → langsung `selesai()` menutup sesi → IST sesudahnya 0/176 soal (kombinasi Kraepelin→IST dan 4 alat tes); (3) halaman dibuka ulang setelah waktu satu alat tes habis → seluruh sesi ditutup, alat tes berikutnya tak dikerjakan; (4) `waktu_mulai` peserta hanya terisi saat masuk Kraepelin → peserta yang sedang mengerjakan IST/EPPS/PAPI tidak tercatat "sedang mengerjakan" dan bisa dihapus HR dari sesi di tengah tes; (5) waktu subtes terakhir IST habis → redirect GET ke rute POST `jawab` → error 405; (6) waktu soal terakhir (timer per soal) habis saat reload → kembali ke soal 1. |
| Akar | Penanda "alat tes selesai" tersebar: sebagian hanya di session, Kraepelin tidak pernah dihitung selesai di `kerjakan()`, dan beberapa jalur waktu habis langsung ke `selesai()` (yang menskor & menutup seluruh sesi) alih-alih ke alat tes berikutnya. Test lama hanya mengecek skor ada — `selesai()` membuat skor meski 0 soal dijawab. |
| Fix | `alatTesBelumSelesai()` (satu sumber: jumlah jawaban / kolom Kraepelin / penanda session) dipakai `kerjakan()` dan `selesai()` (selesai menolak menutup sesi bila masih ada alat tes). `tutupAlatTes()`: hanya soal yang belum dijawab dicatat kosong, jawaban yang ada tidak diubah, lalu lanjut alat tes berikutnya — dipakai di timeout browser, waktu total habis saat reload, soal terakhir, subtes terakhir IST, waktu Kraepelin habis. `waktu_mulai` peserta diisi saat alat tes pertama apa pun dimulai; karena itu timer Kraepelin dipisah ke `peserta_alat_tes.waktu_mulai_sesi` (dihitung sejak Kraepelin dimulai, alat tes tetap berurutan). Semua kolom selesai → kembali ke `kerjakan()`. Data demo: peserta dalam satu sesi kini punya kombinasi alat tes berbeda (mis. Putri hanya PAPI, Bambang hanya PAPI, Dian IST+EPPS). |
| Verifikasi | Robot peserta mengerjakan lewat HTTP: PAPI saja, Kraepelin saja, EPPS saja, IST saja, Kraepelin→PAPI, Kraepelin→IST, IST→Kraepelin, EPPS→PAPI, 4 alat tes — semua alat tes yang ditugaskan dikerjakan penuh (jumlah jawaban = jumlah soal, 50 kolom), alat tes lain tanpa skor. Skenario waktu: 10 jawaban EPPS tetap utuh setelah timeout lalu lanjut Kraepelin; PAPI habis saat reload → Kraepelin tetap dikerjakan; Kraepelin setelah 80 menit IST masih punya sisa waktu; ME habis → tanpa 405, lanjut PAPI. Sebelum fix 7/13 gagal, sesudah 13/13. Koreksi: skenario "Kraepelin setelah IST" awalnya gagal karena test mengisi `waktu_mulai` manual; di kode lama timer Kraepelin sudah benar — test kini menjaga agar perubahan `waktu_mulai` tidak memotong waktu Kraepelin. Suite **104/104**. |
| Pelajaran | Uji alur dengan robot end-to-end dan cek "benar-benar dikerjakan" (jumlah jawaban), bukan sekadar skor ada. Waktu habis = tutup alat tes itu saja, jangan pernah menimpa jawaban. Jangan memanggil `only()` pada koleksi Eloquent untuk kunci non-ID (menyaring berdasarkan primary key). |
| Log Keyword | waktu habis, timeoutSesi, jawaban hilang, skor nol, Kraepelin lalu IST, 405 jawab, subtes ME, multi alat tes, peserta_alat_tes, tutupAlatTes, alatTesBelumSelesai, robot peserta |
| Deploy | `php artisan db:seed --class=DataDemoSeeder` untuk data demo baru (sudah dijalankan di lokal). |

---

### Fix #55 — Test meninggalkan "TEST_TRASH_DEPT" di Data Terhapus; chip alat tes memakai kode internal PAP/KRP

| Field | Detail |
|---|---|
| Tanggal | 2026-11-29 |
| File | `tests/Feature/DataTerhapusTest.php`, `app/helpers.php` (`label_alat_tes`), `resources/views/admin/{dashboard,hasil-tes/index,penjadwalan-tes/index,penjadwalan-tes/detail}.blade.php`, `resources/views/peserta/{dashboard,instruksi}.blade.php`, `database/seeders/{EppsSeeder,ISTSeeder}.php` |
| Masalah | Setiap `php artisan test`, `DataTerhapusTest` membuat departemen "TEST_TRASH_DEPT" terhapus yang tertinggal permanen (badge Data Terhapus bertambah, terlihat saat demo). Chip alat tes di Hasil Tes, Penjadwalan, dashboard admin & peserta menampilkan kode "PAP"/"KRP" yang tidak dikenal HR/peserta. Kartu EPPS di Alat Tes "Belum ada deskripsi"; deskripsi IST salah ketik "intelegensi". |
| Akar | Test tanpa `DatabaseTransactions` padahal menulis ke DB. Chip menampilkan `alat_tes.kode` mentah. |
| Fix | `DatabaseTransactions` di `DataTerhapusTest`; baris sisa dihapus. Helper `label_alat_tes()` (PAP → PAPI, KRP → Kraepelin) dipakai di semua chip; chip disembunyikan di instruksi bila sama dengan nama tes. Deskripsi EPPS diisi, IST diperbaiki (seeder + DB). Halaman konfigurasi Alat Tes/Bank Soal tetap memakai kode. |
| Verifikasi | Cek visual 30 halaman (Super Admin, HR Viewer, kandidat, karyawan, publik) dengan data demo. Setelah suite: departemen terhapus = 0. Suite **91/91**. |
| Pelajaran | Setiap test yang menulis DB wajib `DatabaseTransactions` (test berjalan di DB lokal sungguhan). Perubahan data oleh user saat sesi berjalan (mis. posisi karyawan) jangan disangka bug — tanyakan dulu. |
| Log Keyword | TEST_TRASH_DEPT, Data Terhapus badge, DatabaseTransactions, label_alat_tes, PAP, KRP, chip alat tes, deskripsi EPPS |
| Deploy | `npm run build` (sudah di lokal). |

---

### Fix #54 — Login peserta & admin saling menautkan; tamu di halaman admin dilempar ke login peserta

| Field | Detail |
|---|---|
| Tanggal | 2026-11-29 |
| File | `bootstrap/app.php`, `resources/views/layouts/auth.blade.php`, `resources/views/layouts/partials/brand-auth.blade.php`, `resources/views/auth/{login,login-admin,forgot-password,reset-password}.blade.php`, `resources/views/auth/partials/pilih-portal.blade.php` (dihapus), `app/Http/Controllers/Auth/ResetPasswordController.php`, `tests/Feature/LoginPortalTest.php`, `tests/Feature/DataTerhapusTest.php` |
| Masalah | Kedua halaman login memiliki tombol pindah "Peserta / Admin-HR", sehingga peserta melihat jalan ke login admin. Panel visual memakai gradasi biru-ungu dan daftar nama alat tes, tidak sesuai UI baru (netral + aksen hijau). Membuka `/admin/dashboard` tanpa login diarahkan ke `/login` (peserta). Logo, "Kembali" di lupa password, dan redirect setelah reset password selalu ke login peserta. |
| Akar | `Authenticate::redirectUsing()` dipanggil statis sebelum `Application::configure()`, lalu ditimpa bawaan Laravel (`redirectGuestsTo` → route `login`) saat app dibuat. Test `DataTerhapusTest` justru mengunci perilaku salah itu (`assertRedirect('/login')`). |
| Fix | Pengalihan dipindah ke `$middleware->redirectGuestsTo()` / `redirectUsersTo()` (admin/* → `/admin/login`). Tombol pindah portal dihapus. Login peserta: panel foto dengan overlay netral + 3 langkah mengikuti tes. Login admin: kartu putih di tengah + label "Khusus Admin & HR", tanpa tautan daftar/peserta. Layout menerima `portal`; logo dan "Kembali" mengikuti portal (`/lupa-password?portal=admin`); reset password mengarah ke login sesuai `tipe_akun`. |
| Verifikasi | Screenshot desktop 1440 px & HP 390 px kedua login. Test baru: `/login` tanpa tautan `/admin/login`, `/admin/login` tanpa tautan login peserta/daftar, lupa password kembali ke portal asal, tamu `/admin/dashboard` → `/admin/login`. Suite **91/91**. |
| Pelajaran | Konfigurasi middleware Laravel 11+ wajib lewat `withMiddleware`; pemanggilan statis di luar `configure()` diam-diam ditimpa. Test yang meng-assert perilaku keliru harus diperbaiki, bukan dipertahankan. |
| Log Keyword | login admin, login peserta, portal terpisah, pilih-portal, redirectGuestsTo, redirectUsing, lupa password portal |
| Deploy | `npm run build` (sudah di lokal). |

---

### Fix #53 — Jam aplikasi selisih 1 jam (WIB vs WITA) & aset build tertinggal dari CSS/Blade

| Field | Detail |
|---|---|
| Tanggal | 2026-11-29 |
| File | `config/app.php`, `public/build/*` (hasil `npm run build`) |
| Masalah | `timezone` = Asia/Jakarta (WIB) padahal perusahaan & laptop di Kalimantan Selatan (WITA, +08:00) — jam di aktivitas/hasil tes 1 jam di belakang jam dinding. `public/build/manifest.json` (10:40) lebih tua dari `resources/css/app.css`, dan class baru `h-24 sm:h-28` (opsi gambar IST, Fix #50) belum ada di CSS hasil build. |
| Akar | Zona waktu bawaan tidak pernah disesuaikan; build tidak dijalankan ulang setelah perubahan tampilan terakhir. |
| Fix | `timezone` → `Asia/Makassar`; `npm run build` ulang. |
| Verifikasi | `config('app.timezone')` = Asia/Makassar; build sukses 1,97 s; suite **90/90**. |
| Pelajaran | Setiap mengubah class Tailwind di Blade / app.css, jalankan `npm run build` (tanpa `npm run dev`, browser memakai `public/build`). |
| Log Keyword | timezone, WITA, Asia/Makassar, selisih jam, npm run build, manifest, Tailwind class hilang |
| Deploy | Sudah di lokal. |

---

### Fix #52 — Data aplikasi berisi data uji asal ("aw222", "Udinkers", sesi "(Claude)", alat tes "SDF") dan tidak ada hasil tes contoh yang layak

| Field | Detail |
|---|---|
| Tanggal | 2026-11-29 |
| File | `database/seeders/DataDemoSeeder.php` (baru), `database/seeders/DatabaseSeeder.php`, `DummyDataSeeder.php` & `DummyHasilTesSeeder.php` (dihapus), `tests/Feature/SmokeSemuaHalamanTest.php` (baru), `SeederCekTest.php`, `LaporanTanpaIstilahInternalTest.php`, `PsikogramHasilTesTest.php`, `PenggunaAdminHalamanTest.php` |
| Masalah | 50 user (banyak nama asal: aw222, awd, oipol, testtt), 39 sesi (mis. "test krapelin", "Uji Tampilan EPPS (Claude)"), departemen "HR" ganda, posisi "awda33"/"tesedit", peran "tes"/"dept"/"ade saputra", 6 alat tes coba-coba (EKOP, SDF, jjjiajds). `DummyHasilTesSeeder` lama salah kelompok norma, hanya 4 kolom Kraepelin, ME nomor 172–176 saja. Beberapa test bergantung pada ID data lama (hasil-tes/69/7, 58/7, 11/31). |
| Akar | Data hasil uji coba manual selama pengembangan tidak pernah dibersihkan; seeder dummy tidak mengikuti alur skoring terbaru. |
| Fix | Seeder demo membersihkan data bisnis (kecuali Super Admin, bank soal, norma, dimensi) lalu membuat 9 departemen & 37 posisi perusahaan tambang (Operasional Tambang, Plant & Maintenance, HSE, Pelabuhan & Shipping, dst.), 31 karyawan (ID `JGyy0nnn`, NIK format KTP Kalsel), 24 kandidat (aktif/menunggu verifikasi/ditolak), 3 akun HR, 5 sesi (3 selesai, 1 aktif, 1 draft; tanggal relatif terhadap hari seeding). Jawaban dibangkitkan per "kemampuan" peserta (IST per subtes, EPPS/PAPI dengan kecenderungan per dimensi + jawaban ulang konsisten, Kraepelin 50 kolom dengan peluang salah sesuai norma) lalu diskor lewat `ScoringEngineService::dispatch` + `kelompokSegmen` (jalur yang sama dengan peserta asli). Email memakai domain `.test` karena reset password dikirim lewat SMTP. Test diubah agar mencari peserta dari data, bukan ID tetap. Smoke test baru: semua halaman admin (termasuk detail sesi/alat tes/soal) untuk Super Admin, Admin HR, HR Viewer; semua laporan detail/print/PDF; portal peserta. |
| Verifikasi | Backup `storage/app/backup/sebelum-data-demo-2026-11-29.sql` (1,7 MB). Seeder 8 s; 20 peserta selesai, 960 baris skor, semua alat tes yang ditugaskan punya skor. Sebaran: IQ 80–132, Kraepelin ketelitian 0–22 kesalahan (Baik sekali s.d. Kurang sekali). Kata "claude" di dump DB: 0. Suite **90/90**. Percobaan pertama Kraepelin: peluang salah 7% → semua peserta "Kurang sekali" (39–67 salah); dikalibrasi ke 0,1–5%. |
| Pelajaran | Seeder yang dipakai di test transaksi wajib DELETE, bukan TRUNCATE (TRUNCATE/ALTER = commit implisit di MySQL dan akan menghapus DB sungguhan). `php artisan tinker <file>` bisa menggantung; jalankan skrip PHP biasa dengan bootstrap app. Foto profil yatim di storage tidak dihapus seeder (perlu dihapus manual, lihat Fix #51). |
| Log Keyword | data demo, DataDemoSeeder, data dummy, data uji, hasil tes contoh, seeder, smoke test, presentasi |
| Deploy | `php artisan db:seed --class=DataDemoSeeder` (sudah dijalankan di lokal; jalankan ulang H-1 presentasi agar tanggal sesi segar). |

---

### Fix #51 — Gambar berat: foto profil ±1,5 MB per file, logo 422 KB, gambar soal PNG 300 dpi

| Field | Detail |
|---|---|
| Tanggal | 2026-11-29 |
| File | `database/seeders/data/ist-gambar/*.webp` (menggantikan .png), `database/seeders/IstGambarSeeder.php`, `public/images/ist/contoh-{fa,wu}.webp`, `resources/views/peserta/panduan-ist-subtes.blade.php`, `app/Http/Controllers/ProfilController.php` (`fotoWebp`), `app/Http/Requests/UnggahFotoProfilRequest.php`, `resources/views/profil/index.blade.php`, `public/images/logo.png`, `tests/Feature/ProfilHalamanTest.php`, `tests/Feature/SkoringPatokanTest.php` |
| Masalah | Foto profil tersimpan apa adanya (PNG kamera ±1,5 MB) padahal hanya tampil sebagai avatar 32–56 px. `logo.png` 1025×1253 px (422 KB) untuk tampilan maks. 64 px. Gambar soal IST (Fix #50) PNG hasil potong 300 dpi, lebih besar dari ukuran tampil. |
| Akar | Upload menyimpan file asli tanpa diperkecil; aset tidak pernah disesuaikan dengan ukuran tampil. |
| Fix | Gambar soal & contoh IST → WebP q85, tinggi maks. 2× ukuran tampil (soal 480 px, opsi 240 px, contoh lebar 1200 px); seeder menghapus .png lamanya dari disk. Upload foto profil → diperkecil (sisi terpanjang 400 px) dan disimpan WebP q82 lewat GD; WebP juga diterima sebagai input; foto lama tetap dihapus saat diganti. Logo diperkecil ke tinggi 256 px (tetap PNG agar aman di PDF/dompdf). |
| Verifikasi | Gambar soal+contoh 694 KB → 408 KB (57 file); logo 422 KB → 52 KB; DB: 40 soal & 200 opsi menunjuk .webp. Test baru: unggah PNG 1600×1200 → tersimpan WebP 400×300 dan foto lama terhapus. Suite **87/87**. |
| Pelajaran | Gambar hasil scan bertekstur hanya turun ±40% dengan WebP; penghematan terbesar dari mengecilkan dimensi sesuai ukuran tampil. Belum dibersihkan: 5 foto profil lama & 3 file uji di storage/app/public/ist yang tidak dirujuk DB (penghapusan ditolak izin sesi, perlu dihapus manual). |
| Log Keyword | WebP, gambar berat, foto profil, fotoWebp, imagewebp, logo, IstGambarSeeder webp |
| Deploy | `php artisan db:seed --class=IstGambarSeeder` (sudah dijalankan di lokal). |

---

### Fix #50 — Soal IST FA & WU hanya placeholder tanpa gambar (40 soal tidak bisa dikerjakan)

| Field | Detail |
|---|---|
| Tanggal | 2026-11-29 |
| File | `database/seeders/IstGambarSeeder.php` + `database/seeders/data/ist-gambar/*.png` (55 gambar), `database/migrations/2026_11_29_000005_gambar_soal_ist_fa_wu.php`, `database/seeders/DatabaseSeeder.php`, `public/images/ist/contoh-{fa,wu}.png`, `resources/views/peserta/pengerjaan-soal.blade.php`, `resources/views/peserta/panduan-ist-subtes.blade.php`, `resources/views/peserta/_monitor_tes.blade.php`, `tests/Feature/SkoringPatokanTest.php` |
| Masalah | Soal IST 117–156 (FA & WU, tipe `pilihan_gambar`) berisi teks "Soal FA nomor 117" dengan 5 opsi kosong dan tanpa gambar, sehingga peserta melihat "Gambar soal belum tersedia" dan menjawab asal. Panduan FA/WU tanpa contoh. Halaman soal bergambar tidak menampilkan teks pertanyaan. |
| Akar | `ISTSeeder` hanya membuat kerangka soal bergambar; gambarnya tidak pernah diambil dari "Alat Tes IST.pdf". |
| Fix | Gambar dipotong otomatis dari PDF (300 dpi, deteksi bingkai/komponen): 20 kotak soal FA (nomor cetak di pojok dihapus karena urutan soal diacak), 20 kubus WU (nomor di bawah kubus tidak ikut), opsi a–e FA dua set (117–128, 129–136) dan kubus a–e WU. Seeder menyalin ke disk public `ist/soal` & `ist/opsi` dan mengisi `gambar_soal`, `gambar_opsi`, teks pertanyaan; kunci jawaban tidak diubah. Panduan FA/WU diberi gambar contoh dari halaman petunjuk PDF + penjelasan jawaban. Opsi gambar diperbesar (h-24/28), teks pertanyaan tampil. Font lapisan layar penuh Work Sans → Inter. |
| Verifikasi | 40 soal & 200 opsi bergambar, semua file ada di storage. Lembar kontak 55 potongan dicek visual satu per satu. Screenshot halaman soal FA (soal 132 memakai set opsi 2) & WU, serta panduan FA. Teks soal IST/EPPS/PAPI dibandingkan otomatis dengan PDF: sisa beda hanya pecahan/simbol ½ ¼ ¾ yang tak terbaca mesin, kalimat EPPS netral "lawan jenis" (PDF versi pria/wanita), PAPI 57 "hal-hal baru". Suite **86/86**. |
| Pelajaran | Soal Kraepelin di aplikasi berupa angka acak (0–9, 27 per lajur, sekali saat seeding, sama untuk semua peserta), berbeda dari lembar resmi (1–9, 28 per lajur). **Ini keputusan user, jangan diganti.** Lembar resmi sempat di-OCR (1.400/1.400 cocok) lalu dibatalkan. |
| Log Keyword | IST FA WU, pilihan_gambar, gambar_soal, gambar_opsi, IstGambarSeeder, Alat Tes IST.pdf, potong gambar, contoh panduan, Kraepelin acak |
| Deploy | Sudah dijalankan di lokal (`migrate`). Bila dipasang di komputer lain: `php artisan migrate` dan `php artisan storage:link`. |

---

### Fix #49 — Sisa halaman bergaya lama & istilah teknis di portal peserta (audit visual semua halaman)

| Field | Detail |
|---|---|
| Tanggal | 2026-11-29 |
| File | `resources/views/peserta/dashboard.blade.php`, `resources/views/profil/index.blade.php`, `resources/views/peserta/instruksi.blade.php`, `resources/views/peserta/panduan.blade.php`, `resources/views/admin/aktivitas/index.blade.php` (ditulis ulang), `resources/views/admin/master-data/index.blade.php` (dihapus) |
| Masalah | Audit screenshot 29 halaman (admin, peserta, auth) setelah Fix #47 menemukan: dashboard peserta masih banner biru tua + kartu bergaris kuning; strip gradasi di kartu profil; halaman Aktivitas masih gaya Material 3 lama (warna hex langsung, judul kolom huruf kapital, "Showing x to y of z entries"); halaman peserta menampilkan format teknis alat tes ("Mixed", "Grid", "Forced Choice") dan profil peserta menulis "Dipakai untuk menentukan kelompok usia pada skor IST". |
| Akar | Fix #47 hanya menyentuh komponen bersama, dashboard admin, dan halaman hasil tes. Halaman yang memakai markup sendiri tidak ikut berubah. |
| Fix | Dashboard peserta: judul + ringkasan + tombol (Panduan/Mulai Tes) dan kartu progres biasa. Strip gradasi profil dihapus. Format teknis dihapus dari instruksi & panduan peserta, keterangan tanggal lahir jadi "Pastikan sesuai KTP." Aktivitas memakai komponen `x-ui` (badge status, tabel, empty state, teks Indonesia). View `admin/master-data/index.blade.php` tanpa rute/pemakai dihapus. |
| Verifikasi | Screenshot ulang halaman yang diubah: konsisten dengan halaman lain. Tampilan HP (iframe 390 px) detail hasil tes & dashboard tanpa potongan horizontal. Tidak ada lagi warna hex Material 3 lama di view (grep). Suite **85/85**. |
| Pelajaran | Chrome headless di Windows punya lebar jendela minimum ±500 px, sehingga screenshot `--window-size=390` terlihat terpotong. Uji tampilan HP lewat iframe selebar 390 px. |
| Log Keyword | audit visual, dashboard peserta, aktivitas, format_dasar, master-data, screenshot headless, iframe 390 |
| Deploy | `npm run build`. |

---

### Fix #48 — Soal ME 172–176: opsi kata ("bunga") tampil huruf kecil tanpa kelompok; test ME gagal acak ±1 dari 3 kali

| Field | Detail |
|---|---|
| Tanggal | 2026-11-29 |
| File | `resources/views/peserta/pengerjaan-soal.blade.php` |
| Masalah | `PengerjaanSoalTampilanTest::test_subtes_me_ada_panduan_dan_opsi_berlabel_kelompok` gagal acak (2/6 dan 1/3 kali). Peserta yang mendapat soal ME 172–176 melihat opsi "bunga / perkakas / …" huruf kecil, tidak seperti soal ME lain ("A · Bunga"). |
| Akar | Opsi soal ME 157–171 di bank berupa huruf kelompok (D/A/C/E), sedangkan 172–176 berupa nama kelompok. View Fix #42 hanya memetakan huruf. Urutan soal ME diacak, jadi test hanya gagal bila yang terambil soal 172–176. |
| Fix | View juga mengenali opsi berupa nama kelompok (dicari balik di `HAFALAN_ME`) sehingga tampil "A · Bunga" dengan pintasan huruf yang benar. Skoring tidak berubah (tetap memakai urutan opsi). |
| Verifikasi | Test ME 6/6 lolos berturut-turut (sebelumnya gagal 2/6). Suite 85/85. |
| Pelajaran | Test yang "flaky" dengan data acak biasanya menandai variasi data nyata. Cari variasinya di DB sebelum menganggapnya flaky. |
| Log Keyword | ME, HAFALAN_ME, opsi kelompok, flaky, data-pintasan |
| Deploy | Tanpa migrasi. |

---

### Fix #47 — Tampilan admin & laporan hasil tes belum standar perusahaan dan sulit dicerna HR

| Field | Detail |
|---|---|
| Tanggal | 2026-11-29 |
| File | `resources/css/app.css` (font Inter offline `public/fonts/Inter-*.woff2`, token status, hapus token Material 3 yang tak terpakai), `resources/views/layouts/panel.blade.php`, `resources/views/layouts/auth.blade.php`, `resources/views/components/ui/{badge,card,card-header}.blade.php`, `resources/views/admin/dashboard.blade.php`, `resources/views/admin/hasil-tes/detail.blade.php` (ditulis ulang), `resources/views/admin/hasil-tes/{print,pdf}.blade.php`, `resources/views/admin/hasil-tes/partials/{ringkasan,ist,epps,kraepelin}.blade.php`, `app/Http/Controllers/Admin/HasilTesController.php` (`susunRingkasan` terstruktur, rekomendasi, usia, pendidikan), `app/Http/Requests/SimpanCatatanHasilTesRequest.php`, `app/Models/PesertaSesiTes.php`, `app/helpers.php` (`daftar_rekomendasi`, `nama_bagian_laporan`, `label_klasifikasi_iq`), migrasi `2026_11_29_000004_add_rekomendasi_hr_to_peserta_sesi_tes_table.php`, test di `HasilTesHalamanTest` & `LaporanTanpaIstilahInternalTest` |
| Masalah | User menilai UI "belum standar UI perusahaan". Dashboard memakai banner gelap + kartu bergaris warna. Detail hasil tes panjang tanpa struktur. Ringkasan otomatis memuat angka teknis ("simpangan 1,22", "konsistensi 12 dari 15", "(SE)"). Laporan cetak memuat "Format: Mixed", "Jumlah Dimensi", "Durasi Aktual —", istilah Kraepelin Inggris (Mean/Panker, Sum of errors) dan klasifikasi IQ Inggris ("Mentally Defective"). Kesimpulan HR hanya teks bebas. |
| Akar | Tampilan bercampur dua sistem (token Material 3 + shadcn, font Work Sans/Inter tak termuat). Partial laporan ditulis untuk pemeriksa psikotes, bukan pembaca HR. |
| Fix | Arah UI disetujui lewat mockup (shadcn netral + hijau Jhonlin, Inter). Global: font Inter offline, latar #fafafa, badge pil dengan warna status tetap (baik/info/perhatian/masalah/netral), kartu tanpa bayangan, label grup sidebar huruf kapital. Dashboard: judul + aksi biasa, KPI bersih. Detail hasil tes: kartu profil (status, posisi, sesi, tanggal, usia, pendidikan, integritas), tab per bagian berbahasa HR (Kemampuan Umum/Kepribadian/Sikap Kerja/Gaya Kerja), ringkasan kartu "bagian · sorotan · penjelasan", **rekomendasi baku** Disarankan/Dipertimbangkan/Tidak disarankan (kolom baru `rekomendasi_hr`, tampil sebagai badge & centang di cetak/PDF). Laporan cetak/PDF: tabel "Hasil Utama" per bagian, identitas + usia & pendidikan, judul lampiran "Bagian – Alat tes", Kraepelin "Ringkasan Pengerjaan" berbahasa awam, EPPS kolom Kebutuhan/Skor, klasifikasi IQ Indonesia (Sangat Rendah…Genius). |
| Verifikasi | Screenshot Chrome headless dari HTML hasil render (dashboard, daftar kandidat, detail ringkasan & tab, cetak) dicek visual. Test baru: rekomendasi tidak valid ditolak, tersimpan, tampil di detail & cetak. Daftar kata terlarang laporan cetak ditambah: Mixed, Jumlah Dimensi, Durasi Aktual, Mentally, Panker, Janker, Tianker, Hanker, Sum of, Kolom ke-. Suite **85/85**. |
| Pelajaran | Fitur di mockup yang belum ada sistemnya (pencarian global, notifikasi) tidak dipasang, supaya tidak ada tombol palsu. "Lama pengerjaan" tidak ditampilkan karena waktu selesai tidak tersimpan. Pemakaian heredoc bash untuk skrip Python panjang gagal ("unexpected EOF"); tulis skrip ke file dulu. |
| Log Keyword | UI redesign, shadcn, Inter, badge status, detail hasil tes, tab, rekomendasi_hr, daftar_rekomendasi, nama_bagian_laporan, label_klasifikasi_iq, Hasil Utama, laporan HR |
| Deploy | `php artisan migrate`, `npm run build`. |

---

### Fix #46 — Laporan hasil tes memuat istilah internal (nama file patokan, norma, rumus, subtes, RW/SW, peringatan admin)

| Field | Detail |
|---|---|
| Tanggal | 2026-11-29 |
| File | `resources/views/admin/hasil-tes/partials/{ist,epps,kraepelin,papi}.blade.php`, `resources/views/admin/hasil-tes/detail.blade.php`, `app/Http/Controllers/Admin/HasilTesController.php` (ringkasan IST), `tests/Feature/LaporanTanpaIstilahInternalTest.php` (baru) |
| Masalah | Laporan detail/cetak/PDF (dibaca HR/manajemen) memuat catatan teknis: "Rumus dan kategori sesuai Kraepelin.xls (N = 50 kolom)", "Norma pendidikan: SMA pria", "norma usia 19–20 tahun", "GE: skor mentah 0–32", "regresi linier y = a + bx", "Interpretasi mengikuti kolom Analisis Papi Kostick.xls", judul "Skor Subtes", kolom RW/SW, kode & nama Jerman subtes IST (SE · Satzergänzung), dan peringatan pendidikan kosong. Sebagian ditambahkan sendiri di Fix #43–#45. |
| Akar | Catatan metodologi untuk verifikasi ditulis di partial laporan bersama, yang dipakai juga untuk cetak/PDF. |
| Fix | Catatan internal dihapus dari partial. IST: "Aspek Kemampuan", kolom Aspek/Yang Diukur/Benar/Skor, nama Indonesia saja ("Melengkapi Kalimat"), label grafik Kalimat/Kata/…/Ingatan, ringkasan tanpa kode. Kelompok norma tetap di judul kartu **layar detail admin**. Peringatan pendidikan kosong pindah ke alert layar detail (tidak tercetak). Teks interpretasi PAPI tetap versi Papi Kostick.xls (keputusan user), dicek 200/200 sama persis dengan Excel. |
| Verifikasi | Test baru: teks laporan cetak 4 peserta (Kraepelin 69/7, IST 1/11, EPPS 2/8, Kraepelin tanpa pendidikan 11/31) tidak memuat `.xls`, Patokan, Norma pendidikan, norma usia, kelompok norma, Subtes, regresi, Rumus, RW, "SW ", Sofware, Satzerg. PDF 200. Layar detail tetap menampilkan "norma usia 19–20" dan alert "Perlu dilengkapi". Suite **84/84**. |
| Pelajaran | Laporan hasil tes untuk pembaca non-psikolog: jangan tulis nama file patokan, norma/kelompok norma, rumus, istilah "subtes", RW/SW, atau catatan untuk admin. Info itu hanya di layar admin, di luar partial laporan. |
| Log Keyword | laporan internal, istilah teknis, partial hasil-tes, cetak PDF, subtes, norma, catatan_norma, LaporanTanpaIstilahInternalTest |
| Deploy | Tanpa migrasi. |

---

### Fix #45 — IST: peserta usia ≤ 20 memakai norma 21–25, kategori subtes "Sedang" dan "Cukup" digabung, Dominasi tidak ada

| Field | Detail |
|---|---|
| Tanggal | 2026-11-29 |
| File | `database/seeders/data/norma_ist_usia_muda.csv` + `database/seeders/IstNormaUsiaMudaSeeder.php` (baru), `database/migrations/2026_11_29_000003_norma_ist_usia_muda.php`, `database/seeders/DatabaseSeeder.php`, `app/Services/ScoringEngineService.php` (`kelompokSegmen` IST, `scoreIST` GE mentah + tahap 2 per kelompok), `app/helpers.php` (`kategori_subtes_ist` 6 tingkat, `label_kategori_subtes_ist`, `dominasi_ist`, `nama_kelompok_norma` usia tunggal), `resources/views/admin/hasil-tes/partials/ist.blade.php`, `app/Http/Controllers/Admin/HasilTesController.php` (ringkasan), `tests/Feature/SkoringPatokanTest.php` |
| Masalah | (1) Sofware IST.xlsx baru mulai 21 tahun, sehingga peserta ≤ 20 (lulusan SMA/SMK) dinormakan dengan 21–25. Contoh peserta 11 sesi 1 (19–20 th): IQ **67 → 64**, SE 71 → 70, WA 74 → 70, FA 79 → 82, WU 77 → 80, ME 84 → 81. (2) Kategori subtes 5 tingkat (SW 95–104 = "Sedang"), padahal IST_Norma_Usia.xls W27 punya 6: ≤99 Sedang, ≤104 Cukup. (3) Dominasi Eksak/Non Eksak (W38) tidak dihitung. |
| Akar | Fix #17 memilih Sofware IST.xlsx sebagai sumber utama, dan kelompok <21 dipetakan ke 21–25 ("ponytail"). IST_Norma_Usia.xls punya norma 13, 14, 15, 16, 17, 18, ≤20 tahun dengan metode berbeda: GE dinormakan dari skor mentah 0–32 (bukan konversi 0–20), jumlah RW → SW lewat tabel "Gesamt", SW → IQ lewat kolom IQ sendiri (beda dari "Norma IQ" Sofware IST di 34 baris, pembulatan .5). |
| Fix | 3.535 baris norma usia ≤ 20 diekstrak dari IST_Norma_Usia.xls ke CSV, dimuat sebagai kelompok `USIA_13_13`…`USIA_18_18`, `USIA_19_20`: tahap 1 subtes & Gesamt, tahap 2 SW → IQ. `scoreIST`: untuk kelompok ini GE = skor mentah, tahap 2 dicari di kelompoknya dulu lalu `default`. Usia ≥ 21 tidak berubah (Sofware IST). Kategori subtes 6 tingkat (kode S = Sedang, C = Cukup). Dominasi = (SW GE + SW RA) vs (SW AN + SW ZR), selisih ≤ 10 Seimbang, ditampilkan di tabel IST & ringkasan. Laporan menyebut norma usia dan cara hitung GE yang dipakai. |
| Verifikasi | CSV: 7 kelompok, monoton naik (0 pelanggaran), sel acak cocok dengan Excel (CJ6 = 68, CM27 = 108, CC38 = 128, Gesamt AI100 = 84, IQ AP119 = 60). `migrate` OK, `hitung-ulang` 31 hasil, 0 gagal. Peserta 11/1 dihitung ulang dengan reimplementasi VLOOKUP Excel di Python: **10/10 cocok** (9 SW + IQ 64). Peserta ≥ 21 (7/1, 18/16) tidak berubah. Laporan detail/print/pdf & halaman norma render. Suite **83/83**. |
| Pelajaran | Variabel di partial laporan (`$_sw`, sebelumnya `$rentang` di Fix #43) bentrok dengan variabel loop yang sudah ada dan baru ketahuan lewat test render → grep nama variabel di file sebelum menambah closure. GE raw 0 → 1 di jalur ≥ 21 **bukan bug**: tabel "NILAI KONVERSI GE" Sofware IST memetakan "< 1" → 1. |
| Log Keyword | IST usia muda, USIA_19_20, IST_Norma_Usia, Gesamt, GE mentah, convertGeRawToEquivalent, kategori_subtes_ist Sedang Cukup, dominasi_ist, Eksak Non Eksak |
| Deploy | `php artisan migrate` lalu `php artisan psikotes:hitung-ulang`. |

---

### Fix #44 — EPPS: peserta usia ≤ 20 dinilai dengan norma dewasa, 4 salah ketik persentil EPPS.xls ikut tersalin

| Field | Detail |
|---|---|
| Tanggal | 2026-11-29 |
| File | `app/Services/ScoringEngineService.php` (`kelompokSegmen` cabang forced choice), `database/seeders/data/norma_epps_full.csv`, `database/seeders/EppsNormaSeeder.php` (konstanta `KOREKSI`), `database/migrations/2026_11_29_000002_koreksi_salah_ketik_norma_epps.php`, `app/Http/Controllers/Admin/HasilTesController.php`, `resources/views/admin/alat-tes/norma.blade.php` (hapus "kolom tidak dipakai"), `resources/views/admin/hasil-tes/partials/epps.blade.php`, `tests/Feature/SkoringPatokanTest.php`, `tests/Feature/PsikogramHasilTesTest.php` |
| Masalah | (1) Kelompok norma EPPS selalu General Adult (3/4). EPPS Klasikal.xls memilih College Student (1/2) untuk usia ≤ 20. Peserta 8 & 12 (20 th) dinilai salah, contoh peserta 8: ord persentil 9 "Rendah", seharusnya 46 "Sedang"; het 91 "Tinggi", seharusnya 76 "Sedang". Total 10 kategori berubah di 2 sesi. (2) Salah ketik persentil EPPS.xls (juga ada di Klasikal) tersalin ke CSV/DB: Dewasa wanita end RS22 = 9 (tetangga 85/94); Mahasiswa pria aut RS11 = 38 (22/34), nur RS12 = 7 (31/46), het RS13 = 3 (19/27). |
| Akar | Fix #17 hanya membaca EPPS.xls, yang kodenya diisi manual oleh pemeriksa. EPPS Klasikal.xls (aturan otomatis usia + jenis kelamin) tidak dibaca. Pemeriksaan salah ketik saat itu hanya menemukan het 544. Tidak ada pengecekan monoton. |
| Fix | `kelompokSegmen`: usia (pada tanggal tes) ≤ 20 → 1/2, selebihnya 3/4, + 1 bila wanita. Tanpa tanggal lahir → dewasa. Koreksi salah ketik di CSV + `EppsNormaSeeder::KOREKSI` (satu digit hilang/tertukar, tepat di tengah tetangga: 90, 28, 37, 23; kelompok 1 perlu konfirmasi psikolog). Migrasi mengoreksi DB berjalan. Laporan EPPS menyebut kelompok norma yang dipakai. Halaman norma tidak lagi menandai kolom mahasiswa "tidak dipakai". |
| Verifikasi | `migrate` OK, 5 sel terkoreksi (dicek di DB). `hitung-ulang` 31 hasil, 0 gagal. 7 sesi × 16 kebutuhan dibandingkan dengan lookup VLOOKUP EPPS.xls (+koreksi) di Python: **112/112 cocok**; hanya sesi 8/2 & 12/2 berubah. Test baru: CSV persentil monoton naik per kelompok × kebutuhan, dan **terbukti gagal** saat CSV lama dikembalikan ("kelompok 1 aut RS 12"). Kelompok otomatis: 20 th wanita → 2, tepat 21 th → 4, tanpa tanggal lahir → 3. Halaman norma & laporan detail/print/pdf render. Suite **82/82**. |
| Pelajaran | **Koreksi Fix #43:** klaim "Suite 79/80, 1 gagal = flaky ME" keliru. `PsikogramHasilTesTest` juga error (`Undefined array key "Baik sekali"`, peta label Kraepelin lama di test) tapi terlewat karena hanya kolom `failures` JSON PHPUnit yang dibaca, bukan `errors`. Selalu baca `result` + jumlah `passed` vs `tests`. Untuk tabel norma salinan Excel, pasang test monoton agar salah ketik tertangkap otomatis. |
| Log Keyword | EPPS College Student, General Adult, usia 20, EPPS Klasikal, kelompokSegmen forced_choice, salah ketik persentil, KOREKSI, norma_epps_full.csv, monoton |
| Deploy | `php artisan migrate` lalu `php artisan psikotes:hitung-ulang`. |

---

### Fix #43 — Kraepelin: kategori dari data simulasi (bukan patokan), pendidikan peserta teks bebas sehingga norma per pendidikan tak bisa dipakai

| Field | Detail |
|---|---|
| Tanggal | 2026-11-29 |
| File | `database/seeders/KraepelinNormaSeeder.php` (baru, menggantikan `KraepelinLevelSeeder.php` yang dihapus), `database/migrations/2026_11_29_000001_norma_kraepelin_per_pendidikan.php`, `app/Services/ScoringEngineService.php` (`kelompokSegmen` cabang grid, `scoreGrid` lookup norma), `app/helpers.php` (`daftar_pendidikan`, `nama_kelompok_norma`), `app/Http/Controllers/Admin/HasilTesController.php`, `app/Http/Controllers/Admin/AlatTesController.php`, 5 FormRequest pendidikan, form register/kandidat/karyawan/profil, `resources/views/admin/alat-tes/norma.blade.php`, `resources/views/admin/hasil-tes/partials/kraepelin.blade.php`, `resources/views/admin/hasil-tes/detail.blade.php`, test di `SkoringPatokanTest` & `AlatTesHalamanTest` |
| Masalah | Kategori Kraepelin memakai ambang karangan "data simulasi n=117" (`KraepelinLevelSeeder`). Contoh peserta 7 sesi 69 (SMA, Tianker 44): app **Baik Sekali**, patokan **Kurang sekali**; Panker 15,1: app Cukup, patokan Baik sekali. Pendidikan terakhir disimpan sebagai teks bebas ("S1 Teknik Informatika", "awd"), jadi tidak bisa dipetakan ke norma. |
| Akar | **Kesalahan sesi sendiri (Fix #17/#32):** Kraepelin.xls dibaca lewat COM Excel SaveAs .xlsx, yang membuang macro VBA. Norma ada di macro `CommandButton1_Click` (tombol "Analisis"): batas Panker/Janker/Hanker/Tianker per kode pendidikan (SMEA, STM, SMA, Sarjana muda, Sarjana; sebagian L/P). Fix #32 lalu menulis "Kraepelin.xls tidak punya kategori", yang keliru. |
| Fix | Norma macro disalin ke `norma_konversi` (skor mentah → kode 1–5, 120 baris), dan `level_dimensi` 1–5 = Kurang sekali/Kurang/Sedang/Baik/Baik sekali (`arah_skor` semua tinggi_baik setelah konversi). Kelompok = pendidikan peserta: `SMA_L/SMA_P/SMK/D3_L/D3_P/SARJANA` dipilih otomatis dari `pendidikan_terakhir` + jenis kelamin. Kosong/tak dikenal → SARJANA (Case Else macro) + peringatan di laporan. Batas norma jadi `decimal(12,4)`; lookup memakai nilai belum dibulatkan (4 desimal), batas "<=" inklusif seperti macro. Pendidikan jadi dropdown SMA/SMK/D3/S1/S2 (`daftar_pendidikan()`, validasi `in:`). Migrasi memetakan teks lama dari awalannya; yang tak dikenali dibiarkan agar data tidak hilang. Halaman norma: tampilan per kelompok untuk norma yang rentangnya berbeda tiap kelompok, dengan label kategori dan rentang "≤ / > / ≥". |
| Verifikasi | `migrate` OK; `psikotes:hitung-ulang` → 31 hasil, 0 gagal. Kategori 11 sesi × 4 faktor dibandingkan dengan reimplementasi Python `Select Case` macro: **44/44 cocok** (sebelumnya level_id kosong/simulasi). Test batas: 12,483 → Sedang, 12,4831 → Baik (SMA); Tianker SMA wanita 28 → Kurang sekali, 3 → Baik sekali; rentang bersambung tanpa celah untuk 24 kombinasi faktor × kelompok. Laporan detail/print/pdf peserta 7/69 render dengan "Norma pendidikan: SMA pria"; user 31 (pendidikan kosong) mendapat peringatan. Suite 79/80: 1 gagal = `test_subtes_me_ada_panduan_dan_opsi_berlabel_kelompok`, **flaky sudah ada sebelumnya** (2 gagal dari 6 kali jalan, urutan soal ME acak; lolos juga saat perubahan di-stash). |
| Pelajaran | File .xls/.xlsm patokan **wajib dicek macro-nya** (`olevba --decode`) sebelum menyimpulkan "tidak ada norma". Dua kesimpulan sesi lama ternyata salah karena hanya membaca sel. Peserta 7 sesi 69: Tianker kini 44 (dulu 43) karena `hitung-ulang` merekap ulang kolom dari input mentah. Ini tidak terkait fix ini dan perlu dicek terpisah. |
| Log Keyword | Kraepelin norma pendidikan, macro VBA, olevba, CommandButton1_Click, Panker Janker Hanker Tianker, KraepelinNormaSeeder, SMA_L SARJANA, daftar_pendidikan, pendidikan_terakhir, decimal 12,4 |
| Deploy | `php artisan migrate` lalu `php artisan psikotes:hitung-ulang`. Admin perlu memilih ulang pendidikan peserta yang datanya tidak dikenali (contoh di DB lokal: "awd", "asdadw", "JASHD", kosong). |

---

### Fix #42 — IST: opsi soal ME hanya huruf tanpa kelompok, ME tanpa instruksi, panduan RA salah, durasi subtes ditulis mati

| Field | Detail |
|---|---|
| Tanggal | 2026-10-17 |
| File | `app/Http/Controllers/PengerjaanTesController.php` (konstanta `HAFALAN_ME`, `DURASI_HAFALAN_ME`, helper `infoSubtesIst`, guard `hafalanMe`), `resources/views/peserta/panduan-ist-subtes.blade.php`, `resources/views/peserta/hafalan-me.blade.php`, `resources/views/peserta/pengerjaan-soal.blade.php`, 2 test baru di `tests/Feature/PengerjaanSoalTampilanTest.php` |
| Masalah | (1) Opsi soal ME (157–176) di bank berupa huruf kelompok "D, A, C, E". Kunci soal 157 = d (ARCA → Kesenian), tetapi peserta hanya melihat huruf tanpa nama kelompok, jadi soal tidak bisa dijawab bermakna. (2) Subtes ME langsung membuka daftar hafalan dan waktu 3 menit berjalan tanpa instruksi. Daftar juga bisa dibuka lagi lewat URL `/hafalan-me` saat menjawab. (3) Panduan RA menyuruh "centang digit", padahal soal RA bertipe `isian_angka` (ketik angka). (4) Durasi dan jumlah soal di panduan subtes ditulis mati, tidak mengikuti `dimensi_alat_tes.durasi_detik` yang dipakai timer. (5) Halaman soal IST menampilkan "Soal 1 dari 176" dan 176 nomor walaupun subtes lain tidak bisa dibuka. |
| Akar | Daftar hafalan hanya ada di view hafalan dan tidak dipakai saat menampilkan opsi ME. View panduan memakai teks statis. |
| Fix | `HAFALAN_ME` jadi satu sumber (huruf → kelompok → kata) untuk halaman hafalan dan label opsi ME. Opsi tampil "D · Kesenian", dan tombol huruf memilih opsi menurut hurufnya (`data-pintasan`). Halaman ME diberi fase instruksi dulu: timer hafalan baru jalan setelah "Tampilkan Daftar Kata". `hafalanMe()` dialihkan ke soal bila hafalan sudah selesai. Panduan subtes membaca jumlah soal & durasi dari DB, dilengkapi urutan subtes, contoh, dan aturan per subtes. Teks RA diperbaiki. Nomor, progres, dan daftar soal IST hanya untuk subtes aktif. |
| Verifikasi | Test: RA durasi 330 dtk → "5 menit 30 detik", tanpa kata "centang"; soal ME menampilkan label kelompok untuk tiap `data-pintasan`; `/hafalan-me` setelah selesai → redirect. Suite 78/78. Browser (sesi sementara, sudah dihapus): panduan SE → soal "SE · Soal 1 dari 20", 20 nomor; timer SE habis → pindah ke panduan WA lewat body-swap (dokumen sama, layar penuh tidak lepas), langkah SE tercentang. Halaman ME: instruksi dulu, lalu daftar 25 kata dengan timer 2:59. |
| Pelajaran | Teks panduan harus dibaca dari data yang sama dengan mesin tes. Opsi yang berupa kode harus dilabeli di halaman soal. Catatan data: sebagian soal ME hanya punya 4 dari 5 huruf kelompok sebagai opsi. Ini perlu dicek di Bank Soal. |
| Log Keyword | `HAFALAN_ME`, `infoSubtesIst`, `data-pintasan`, `hafalan-me` |
| Deploy | Tanpa migrasi. `npm run build`. |

---

### Fix #41 — Kraepelin: ketikan di detik akhir kolom hilang, layar "membeku" ~1 detik saat ganti kolom

| Field | Detail |
|---|---|
| Tanggal | 2026-10-17 |
| File | `resources/views/peserta/kraepelin.blade.php` (script: `akhiriKolom`, `antre`, `kirimDenganUlang`, `muatDariServer`), `app/Http/Controllers/PengerjaanTesController.php` (`kerjakanGrid` kirim `kolomBerikut`; `simpanKolomGrid` tandai kolom kosong selesai, `jawaban` boleh kosong), 1 test baru di `tests/Feature/PengerjaanSoalTampilanTest.php` |
| Masalah | Saat waktu kolom habis, browser mengirim kolom lalu menunggu respons (diukur 1169 ms di lokal) sebelum menampilkan kolom baru. Selama itu `mengirim = true` membuat `ketik()` membuang semua tombol dan timer diam di 00:00. Repro (ketik tiap 700 ms): 2 ketikan hilang di setiap pergantian kolom. Di server yang lebih lambat, jedanya makin panjang. |
| Akar | Ganti kolom bergantung pada respons server karena angka kolom berikutnya baru diketahui dari respons itu. Input dikunci selama request berjalan. Regresi dari desain lama yang dibawa ke tampilan baru. |
| Fix | Server menyertakan angka kolom berikutnya (`data-kolom-berikut` / `data-angka-berikut`), jadi browser langsung pindah kolom saat waktu habis atau kolom penuh, dan input tidak pernah dikunci. Jawaban kolom lama dikirim lewat antrean berurutan (`antre`, dicoba ulang 3x; bila tetap gagal, dikirim dengan form biasa). Kolom yang dikirim tanpa isian ditandai selesai di server (sama seperti jalur waktu habis di `kerjakanGrid`), agar urutan kolom server = browser. Bila respons menunjuk kolom lain, browser mengikuti server. |
| Verifikasi | Browser (sesi sementara, sudah dihapus): ketik tiap 650 ms → ketikan di 00:01 masuk kolom lama, ketikan berikutnya langsung di kolom baru dengan timer 00:15. DB = ketikan persis: kolom 1 = 21 isian "012345678901234567890", kolom 2 = 23, kolom 3 = 6. Ketik cepat tiap 120 ms → kolom 4 dan 5 masing-masing 26/26 dengan urutan sama. Suite 75/75. |
| Pelajaran | Jangan mengunci input menunggu jaringan di tes berwaktu. Data yang dibutuhkan untuk langkah berikutnya dikirim di awal, dan penyimpanan dijalankan di belakang. |
| Log Keyword | `kolomBerikut`, `data-angka-berikut`, `akhiriKolom`, `antre(` |
| Deploy | Tanpa migrasi. `npm run build`. |

---

### Fix #40 — Kraepelin: peserta bisa membuat jawaban salah dihitung benar dengan mengubah `angka[]` di form

| Field | Detail |
|---|---|
| Tanggal | 2026-10-17 |
| File | `app/Http/Controllers/PengerjaanTesController.php` (`simpanKolomGrid`), `resources/views/peserta/kraepelin.blade.php` (`muat()` tidak lagi menyisipkan `angka[]`), test baru di `tests/Feature/PengerjaanSoalTampilanTest.php` |
| Masalah | `jawaban_benar` / `is_benar` dihitung dari `$request->input('angka')`, yaitu input hidden di `#form-kraepelin`. Peserta bisa mengubah nilainya lewat DevTools sehingga jawaban apa pun dinilai benar. Handler juga tidak memeriksa apakah peserta terdaftar di sesi dan apakah alat tes ditugaskan kepadanya. |
| Akar | Data soal (angka kolom) dipercaya dari klien, bukan diambil dari DB. |
| Fix | `simpanKolomGrid` memanggil `getSesiById` (peserta ada di sesi & sesi aktif), memastikan alat tes ber-format Grid dan ditugaskan, lalu mengambil `teks_soal` dari `Soal` dengan `nomor = kolom_ke`. Penilaian memakai angka itu. `angka` dihapus dari validasi dan diabaikan. `kolom_ke` yang tidak ada → redirect ke `peserta.tes.kraepelin` tanpa menyimpan. Indeks `jawaban` di luar rentang kolom dilewati. View tetap merender dari `#k-state data-angka`. |
| Verifikasi | Test `test_simpan_kolom_kraepelin_menilai_dari_angka_server_bukan_request` (payload `angka` palsu agar jawaban salah tampak benar). Sebelum fix (penilaian dari request): gagal, `is_benar = true`. Sesudah fix: lulus, `is_benar = false`, `jawaban_benar` = (angka[0]+angka[1]) % 10 dari DB; `kolom_ke = 9999` → 0 baris tersimpan. Suite 74/74. |
| Pelajaran | Kunci jawaban / data soal tidak boleh ikut dikirim balik dari form lalu dipakai menilai. Selalu ambil dari DB di server. |
| Log Keyword | `simpanKolomGrid`, `angka[`, `is_benar`, `teks_soal` |
| Deploy | Tanpa migrasi. |

---

### Fix #39 — Pengerjaan soal: jawaban hilang bila peserta pindah lewat daftar nomor / tombol Sebelumnya

| Field | Detail |
|---|---|
| Tanggal | 2026-10-17 |
| File | `app/Http/Controllers/PengerjaanTesController.php` (`jawab()` terima `tujuan_step`, helper `simpanJawabanTerisi`), `resources/views/peserta/pengerjaan-soal.blade.php` (input `tujuan-step`, `data-tujuan-step` di nomor & Sebelumnya, `onNavClick`), 2 test baru di `tests/Feature/PengerjaanSoalTampilanTest.php` |
| Masalah | Jawaban hanya disimpan lewat tombol Selanjutnya (POST `jawab`). Peserta yang memilih jawaban lalu klik nomor lain atau Sebelumnya kehilangan pilihannya, karena link itu GET `?step=` / `?prev=1` tanpa mengirim form. |
| Akar | Navigasi nomor dan Sebelumnya adalah link biasa, terpisah dari form jawaban. `jawab()` selalu maju +1 dan menolak jawaban kosong. |
| Fix | Bila alat tes tidak memakai timer per soal, klik nomor/Sebelumnya mengisi `tujuan_step` lalu mengirim form lewat AJAX yang sama. `jawab()` menyimpan jawaban bila terisi (boleh kosong), lalu set `current_step` ke tujuan. Server tetap menolak `tujuan_step` untuk alat tes ber-timer per soal dan untuk lintas subtes IST. Alat tes ber-timer per soal tetap hanya maju lewat Selanjutnya. |
| Verifikasi | Test: EPPS pilih opsi + `tujuan_step=5` → baris `jawaban_peserta` tersimpan, soal 6 terbuka; pindah tanpa jawaban → tidak ada error dan tidak ada baris; PAP (timer per soal) + `tujuan_step` → error, jawaban tidak tersimpan, tetap soal 1. Suite 72/72. Browser (sesi sementara, sudah dihapus): pilih A di soal 1 → klik nomor 10 → "1 terjawab", nomor 1 hijau; pilih B di soal 10 → Sebelumnya → soal 9, "2 terjawab". |
| Pelajaran | Setiap jalur pindah soal harus lewat endpoint yang menyimpan jawaban. Link GET hanya cadangan tanpa JS. |
| Log Keyword | `tujuan_step`, `simpanJawabanTerisi`, `data-tujuan-step` |
| Deploy | Tanpa migrasi. `npm run build`. |

---

### Fix #38 — Instruksi Tes & Panduan: jumlah soal/durasi angka karangan (50 soal, 60 menit), peraturan tidak sesuai mesin tes

| Field | Detail |
|---|---|
| Tanggal | 2026-10-17 |
| File | `app/Http/Controllers/DashboardController.php` (`instruksi`, `panduan`, method baru `ringkasanAlatTes`, hapus `getNamaAlatTesFull`), `app/Http/Controllers/PengerjaanTesController.php` (`getKodeSubtesIst` jadi `public static`), `resources/views/peserta/instruksi.blade.php` (tulis ulang x-ui), `resources/views/peserta/panduan.blade.php`, 1 test baru di `tests/Feature/DashboardPesertaHalamanTest.php` |
| Masalah | Instruksi EPPS tampil "50 soal · 60 menit" padahal bank berisi 225 soal. Kolom `alat_tes.jumlah_soal` NULL untuk keempat alat tes, jadi fallback `?? 50` selalu tampil. IST tampil 90 menit (`durasi_total_menit`) padahal timer nyata per subtes = 4140 dtk ≈ 69 menit. PAP/KRP dengan timer per soal 15 dtk berakhir jauh sebelum batas total (90×15 dtk ≈ 23 mnt, 50×15 dtk ≈ 13 mnt). Peraturan mengklaim "pilihan jawaban diacak" (opsi tidak diacak) dan "halaman tertutup otomatis" (tidak ada). |
| Akar | Controller membaca kolom statis + angka fallback, bukan aturan yang dipakai `PengerjaanTesController` (jumlah soal = isi bank, IST = `dimensi_alat_tes.durasi_detik` per subtes default 420, timer per soal pindah otomatis). |
| Fix | `ringkasanAlatTes()`: jumlah = `withCount('soal')` (satuan "kolom" untuk Grid), durasi IST = jumlah durasi subtes yang punya soal, non-IST = `durasi_total_menit` dipotong `jumlah × detik_per_soal` bila timer per soal aktif, navigasi (bebas / dalam subtes / maju saja) mengikuti aturan mesin. Halaman panduan memakai helper yang sama. Peraturan ditulis ulang sesuai `_monitor_tes` + `pengerjaan-soal`. Tambah peringatan tanggal lahir bila sesi berisi IST. |
| Verifikasi | Test: EPPS diset 45 mnt → "Maks. 45 menit" + 225 soal; PAP 30 mnt + 10 dtk/soal → "Maks. 15 menit", "Tidak bisa kembali"; tidak ada "50 soal". Suite 69/69. Browser: sesi 58 (EPPS) tampil 225 soal / 60 mnt; sesi 69 (KRP) 50 kolom / 13 mnt; tombol Mulai tetap nonaktif (`pointer-events: none`) sampai checkbox dicentang. |
| Pelajaran | Angka yang ditampilkan ke peserta harus dihitung dari sumber yang sama dengan mesin tes. Kolom `alat_tes.jumlah_soal` tidak dipakai mesin dan selalu NULL, jadi jangan dibaca. |
| Log Keyword | `peserta.tes.instruksi`, `ringkasanAlatTes`, `durasi_detik`, `batas_waktu_per_soal_detik` |
| Deploy | Tanpa migrasi. `npm run build`. |

---

### Fix #37 — Profil Saya: admin/staff dapat pesan "berhasil" padahal data diri tidak tersimpan, tanggal lahir masa depan diterima

| Field | Detail |
|---|---|
| Tanggal | 2026-10-17 |
| File | `resources/views/profil/index.blade.php` (tulis ulang x-ui), `app/Http/Controllers/ProfilController.php`, `app/Http/Requests/PerbaruiProfilRequest.php`, test baru `tests/Feature/ProfilHalamanTest.php` |
| Masalah | (1) Akun `custom` (admin/staff) melihat form Tanggal Lahir + No. HP; submit → flash "Data diri berhasil diperbarui." padahal tidak ada baris yang diubah. (2) `tanggal_lahir` besok diterima → umur negatif untuk norma IST. (3) Teks halaman bilang "hanya No. HP yang dapat diubah" padahal tanggal lahir juga. |
| Akar | `perbarui()` hanya punya cabang karyawan/kandidat tanpa `else`, lalu selalu redirect `sukses`. Rule `tanggal_lahir` hanya `nullable|date`. |
| Fix | Controller memilih `$profil` per tipe akun; tanpa profil → flash `error`, tidak `sukses`. View hanya merender form bila profil ada. Rule `before_or_equal:today` + pesan Indonesia. `tanggal_lahir` kosong tidak menimpa nilai lama (`filled`). |
| Verifikasi | `ProfilHalamanTest` 3 test / 21 assertion: PUT admin → `error`, bukan `sukses`; tanggal besok → error `tanggal_lahir`; kandidat simpan No. HP tersimpan. Suite penuh 68/68. Browser: desktop 1024 + mobile 375 dicek. |
| Pelajaran | Handler update multi-tipe akun wajib punya cabang "tidak ada yang bisa diubah"; jangan flash sukses di luar cabang yang benar-benar menulis. |
| Log Keyword | `profil.perbarui`, `Data diri berhasil diperbarui`, `tidak memiliki data diri` |
| Deploy | Tanpa migrasi. `npm run build`. |

---

### Fix #36 — Departemen & Peran: nama yang ada di Data Terhapus → 500, departemen yang masih dipakai karyawan bisa dihapus

| Field | Detail |
|---|---|
| Tanggal | 2026-10-16 |
| File | `resources/views/admin/departemen/index.blade.php` (tulis ulang), `app/Http/Controllers/Admin/DepartemenController.php`, `app/Http/Requests/PerbaruiDepartemenRequest.php`, `app/Models/Departemen.php` (relasi `dataKaryawan`), `app/Http/Requests/{Simpan,Perbarui}PeranRequest.php`, test baru `tests/Feature/DepartemenHalamanTest.php` + 1 test di `PeranHalamanTest.php` |
| Masalah | (1) `PerbaruiDepartemenRequest` memakai `unique ... whereNull('deleted_at')`, padahal indeks `departemen_nama_departemen_unique` global; repro mengganti nama "esfsef" menjadi "TEST_TRASH_DEPT" (ada di Data Terhapus) → 500. Form tambah sudah benar lewat `UniqueDepartemen`. Ini kembaran Fix #35 yang tidak tercakup sesi itu. (2) Hapus departemen hanya mengecek posisi; `data_karyawan.departemen_id` juga merujuk ke sini, dan soft delete tidak memicu FK. Repro: departemen dengan 1 karyawan → terhapus, karyawan kehilangan departemennya. (3) Validasi gagal tidak membuka ulang modal; UI memakai hex lepas, header sticky, dan `form.innerHTML` untuk hapus |
| Akar | Validasi unik menyalin filter tampilan, bukan batasan indeks; pengecekan "masih dipakai" hanya untuk satu dari tiga tabel yang merujuk |
| Fix | Rule unik ubah = global + pesan yang sama dengan `UniqueDepartemen` (arahkan ke Data Terhapus). Hapus ditolak bila masih ada posisi **atau** karyawan (jumlahnya disebut di pesan); di tabel, tombol hapus diganti ikon nonaktif dengan alasan. Peran: rule unik tambah & ubah `nama_peran` juga dibuat global (indeks `peran_nama_peran_unique` global, pola sama). Relasi `sesi tes` tetap boleh (hanya label) dan disebut di dialog konfirmasi. UI: ringkasan (departemen, posisi, karyawan, tanpa posisi), cari, tabel (ikon, 3 posisi pertama + tautan "+n lainnya" ke Posisi terfilter, jumlah karyawan), modal tambah/ubah tunggal yang terbuka lagi dengan isian lama saat validasi gagal, dialog `_konfirmasi` |
| Verifikasi | Repro sebelum: rename → 500, departemen berkaryawan → terhapus. Sesudah (test 3/3): jumlah posisi & karyawan per baris sama dengan DB; rename ke nama terhapus → error validasi, simpan nama sendiri lolos; departemen berkaryawan ditolak, departemen kosong terhapus. Peran: tambah/ubah ke nama peran yang ada di Data Terhapus → error validasi `nama_peran`. Browser: ringkasan sama dengan DB (7 departemen aktif, 29 posisi, 28 karyawan); modal ubah mengirim `PATCH /admin/departemen/3`. 375px tanpa elemen melebar, console error 0. `php artisan test` 62/62 |
| Pelajaran | Saat membereskan satu pola bug (Fix #35), cari semua `whereNull('deleted_at')` pada rule unik di seluruh `app/Http/Requests`, bukan hanya modul yang sedang disentuh. Catatan: "esfsef" dan "awdawd" terhapus pukul 20:23 oleh akun Super Admin dari luar sesi ini (data uji lama); bisa dipulihkan dari Data Terhapus bila perlu |
| Log Keyword | departemen, rename 500, nama departemen unik global, hapus departemen karyawan, data_karyawan departemen_id, UniqueDepartemen |
| Deploy | `npm run build`, `php artisan view:clear` |

---

### Fix #35 — Registrasi/Kandidat/Karyawan/Import: email, ID karyawan, atau NIK milik akun di Data Terhapus → 500 (validasi unik mengabaikan baris soft-delete)

| Field | Detail |
|---|---|
| Tanggal | 2026-10-16 |
| File | `app/Http/Requests/RegisterRequest.php`, `{Simpan,Perbarui}KandidatRequest.php`, `{Simpan,Perbarui}DataKaryawanRequest.php`, `app/Imports/DataKaryawanImport.php`, `app/Http/Controllers/Admin/DataKaryawanController.php` (pesan import), test baru `tests/Feature/UnikTermasukDataTerhapusTest.php` |
| Masalah | `SHOW INDEX`: `users_email_unique`, `users_id_karyawan_unique`, `data_karyawan_nik_unique` berlaku global, termasuk baris soft-delete. Validasi memakai `Rule::unique(...)->whereNull('deleted_at')`, jadi email/ID/NIK milik akun di Data Terhapus lolos validasi lalu INSERT/UPDATE gagal `UniqueConstraintViolationException` (500) di: registrasi publik `/daftar`, tambah & ubah kandidat, tambah & ubah karyawan. Tambahan: `SimpanKandidatRequest` hanya mengecek email di antara akun `kandidat` (email karyawan/admin juga → 500); `PerbaruiDataKaryawanRequest` tidak punya aturan unik email sama sekali (email milik siapa pun → 500); import Excel hanya mengecek NIK di baris yang belum terhapus dan tidak mengecek `id_karyawan` → satu baris bentrok menggagalkan import dengan 500 |
| Akar | Sama dengan Fix #34 (2): kondisi unik menyalin filter tampilan (`deleted_at IS NULL`, `tipe_akun`), bukan batasan indeks tabel |
| Fix | Semua `Rule::unique` pada ketiga kolom itu dijadikan global (hapus `whereNull('deleted_at')` & `where('tipe_akun','kandidat')`); `PerbaruiDataKaryawanRequest` ditambah `Rule::unique('users','email')->ignore($userId)`. Pesan admin: ":attribute sudah dipakai akun lain (termasuk yang ada di Data Terhapus)." Registrasi publik: "Email sudah terdaftar. Bila akun Anda pernah dihapus, hubungi HR." (tanpa istilah admin). Import: cek `DataKaryawan::withTrashed()` NIK **atau** `User::withTrashed()` ID karyawan, baris bentrok masuk `duplikat` (dilewati, tidak crash); pesan flash diperjelas: NIK atau ID karyawan sudah dipakai (termasuk Data Terhapus) |
| Verifikasi | Repro sebelum (test baru 0/5 lulus): registrasi & tambah kandidat → `Duplicate entry 'terhapus@uji.test' for key 'users.users_email_unique'`; tambah/ubah karyawan → `Duplicate entry 'UJI-HAPUS-1' for key 'users.users_id_karyawan_unique'`; import → `Duplicate entry 'NIK-HAPUS-1' for key 'data_karyawan.data_karyawan_nik_unique'`. Sesudah: 5/5, 25 assertion. Semua jalur → error validasi di field terkait (email/id_karyawan/nik_karyawan, termasuk email karyawan aktif di form kandidat & email akun lain di ubah karyawan); import 3 baris (NIK terhapus, ID terhapus, valid) → berhasil 1, duplikat 2, tanpa exception. `php artisan test` 58/58 (3336 assertion) |
| Pelajaran | Setelah menemukan satu validasi unik yang tidak sesuai indeks (Fix #34), grep `whereNull('deleted_at')` di semua `Rule::unique` lalu cocokkan dengan `SHOW INDEX`; jangan hanya membetulkan modul yang sedang dikerjakan. Pengecekan duplikat manual (import) juga harus `withTrashed()` |
| Log Keyword | unique soft delete, whereNull deleted_at, Data Terhapus, UniqueConstraintViolationException, users_email_unique, users_id_karyawan_unique, data_karyawan_nik_unique, registrasi, import Excel karyawan, withTrashed |
| Deploy | — (tanpa migrasi/aset) |

---

### Fix #34 — Admin & Staff: staf non-Super Admin bisa mengangkat diri jadi Super Admin & mengambil alih akunnya, email peserta → 500, Super Admin bisa menonaktifkan diri

| Field | Detail |
|---|---|
| Tanggal | 2026-10-16 |
| File | `resources/views/admin/pengguna-admin/index.blade.php` (tulis ulang), `app/Http/Controllers/Admin/PenggunaAdminController.php`, `app/Http/Requests/{Simpan,Perbarui}PenggunaAdminRequest.php`, test baru `tests/Feature/PenggunaAdminHalamanTest.php` |
| Masalah | (1) **Eskalasi hak akses**: izin `pengguna_admin.kelola` bisa diberikan ke peran apa pun lewat Peran & Izin. Repro dengan peran custom yang hanya punya izin itu + dashboard: staf mengubah perannya sendiri menjadi Super Admin, dan mengganti password akun Super Admin (`Hash::check` = true). Pengecekan lama `id === Auth::id() && peran !== 'Super Admin'` justru hanya mengizinkan perubahan diri bila memilih Super Admin. (2) Validasi email unik hanya di antara akun `custom` yang belum terhapus, padahal indeks `users_email_unique` global: email milik karyawan/kandidat atau akun di Data Terhapus → `UniqueConstraintViolationException` (500). (3) Super Admin bisa menonaktifkan akunnya sendiri lewat form ubah (toggle menolak, form tidak) → terkunci keluar. (4) Pengecekan "Super Admin terakhir" hanya di hapus/toggle, tidak saat menurunkan peran atau menonaktifkan lewat form. (5) UI: header sticky `-mx-6`, hex lepas, dua modal salinan, kolom No. |
| Akar | Aturan "siapa boleh memberi peran Super Admin" diasumsikan dari izin `pengguna_admin.kelola`, padahal izin itu dapat dimiliki peran lain; validasi email menyalin kondisi tampilan daftar, bukan batasan tabel |
| Fix | Hanya Super Admin yang boleh memberi peran Super Admin (`tolakPeran`) dan mengubah/menonaktifkan/menghapus akun Super Admin (`tolakKelolaSuper`). Untuk akun sendiri, peran & status selalu memakai nilai lama di server (UI: pilihan dikunci + penjelasan). Satu pengecekan "minimal 1 Super Admin aktif" dipakai untuk ubah, toggle, dan hapus. Email: `Rule::unique('users','email')` global dengan pesan "sudah dipakai akun lain (termasuk akun peserta atau yang ada di Data Terhapus)". UI pola Akun Kandidat: ringkasan Total/Aktif/Nonaktif (pintasan filter) + chip jumlah per peran (pintasan filter), toolbar cari/peran/status, tabel responsif (avatar, badge "Anda", peran bertaut ke Peran & Izin, status, tanggal ditambahkan, ubah + dropdown aktif/nonaktif/hapus; gembok untuk akun Super Admin bila yang login bukan Super Admin). Satu modal tambah/ubah: identitas, peran sebagai kartu radio dengan deskripsi (Super Admin nonaktif bagi non-Super Admin), status sebagai kartu radio, password dengan tombol tampil. `/tambah` & `/{id}/ubah` → `index?tambah=1` / `?ubah={id}` |
| Verifikasi | Repro sebelum: email karyawan → `UniqueConstraintViolationException`; Super Admin menonaktifkan diri → `nonaktif`; staf custom → peran "Super Admin"; password Super Admin terganti. Sesudah (test 5/5, 25 assertion): email karyawan → error validasi `email`; akun sendiri ganti nama tersimpan, peran & status tetap; staf custom tidak bisa mengangkat diri/orang lain, tidak bisa mengganti password/menonaktifkan/menghapus Super Admin; Super Admin tetap bisa menurunkan & menonaktifkan Admin HR. Browser: `?ubah=1` (diri sendiri) radio terkunci, form tetap mengirim `peran_id=1, status=aktif`; `?ubah=15` dengan `karyawan1@test.com` → modal terbuka lagi dengan pesan email. 375px tanpa elemen melebar di 4 URL, console error 0. `php artisan test` 53/53. Catatan: saat verifikasi, email Rina Astuti (id 15) sempat tersimpan sebagai `budi@test.com` karena alamat itu ternyata belum dipakai; sudah dikembalikan ke `adminhr1@test.com` (hanya `updated_at` yang berubah) |
| Pelajaran | Izin "kelola pengguna" ≠ izin "beri peran tertinggi": tanpa aturan terpisah, siapa pun yang memegang izin pertama bisa naik ke peran tertinggi. Validasi unik harus mengikuti indeks DB, bukan filter tampilan. Saat menguji jalur gagal di data nyata, pastikan dulu nilainya memang bentrok |
| Log Keyword | admin staff, pengguna admin, eskalasi Super Admin, ambil alih password, pengguna_admin.kelola, email unik global, UniqueConstraintViolationException, nonaktifkan diri sendiri, Super Admin terakhir |
| Deploy | `npm run build`, `php artisan view:clear` |

---

### Fix #33 — Peran & Izin: simpan peran mencabut izin kelola Alat Tes, peran Kandidat/Karyawan tak bisa diubah, nama peran sistem bisa diganti

| Field | Detail |
|---|---|
| Tanggal | 2026-10-16 |
| File | `resources/views/admin/peran/index.blade.php` (tulis ulang), `app/Http/Controllers/Admin/PeranController.php`, `app/Http/Requests/PerbaruiPeranRequest.php`, test baru `tests/Feature/PeranHalamanTest.php` |
| Masalah | (1) `kelompokkanIzin()` melewati prefix `kategori_tes`, jadi checkbox `kategori_tes.kelola` tidak pernah dirender. Setiap simpan peran mengirim izin tanpa itu dan `sync()` mencabutnya: repro simpan Admin HR apa adanya → `kategori_tes.kelola` hilang. Admin HR kehilangan tombol tambah/ubah/hapus alat tes, dimensi, dan norma (`alat-tes/index` memakai `hasIzin('kategori_tes.kelola')`). (2) `izin` wajib `min:1`, padahal peran Kandidat & Karyawan memang 0 izin → mengubah deskripsinya selalu gagal "Pilih minimal satu izin". (3) Nama Super Admin bisa diganti (repro: jadi "Pemilik"); proteksi Super Admin di Peran & Admin/Staff serta pencarian peran `Kandidat`/`Karyawan` saat registrasi, tambah kandidat, tambah karyawan, dan import Excel mencari berdasarkan nama, sehingga rename mematikan proteksi/registrasi. (4) Peran Kandidat/Karyawan bisa diberi izin admin, yang berlaku untuk semua akun peserta sekaligus. (5) UI: header sticky `-mx-6`, hex lepas, kolom No/Jumlah dalam tabel, kueri avatar di dalam loop view, dua modal terpisah |
| Akar | Kelompok izin disaring untuk tampilan tetapi dipakai juga sebagai sumber nilai form; aturan validasi tidak membedakan peran admin dan peran peserta |
| Fix | `kategori_tes.kelola` digabung ke kelompok "Alat Tes, Bank Soal & Penjadwalan" dengan label "Kelola alat tes, dimensi & norma". `PERAN_SISTEM` (Super Admin, Kandidat, Karyawan): nama tidak bisa diganti (input readonly, server mempertahankan nama lama) dan tidak bisa dihapus. `PERAN_PESERTA` (Kandidat, Karyawan): izin wajib hanya untuk peran non-peserta, sedangkan peran peserta dipaksa tanpa izin dan form menampilkan peringatan. Super Admin tetap dipaksa punya `peran.kelola` (checkbox terkunci + input tersembunyi). UI (revisi setelah masukan user: kartu chip teks terasa dipaksakan dan tidak menjelaskan aksesnya): master–detail — daftar peran di kiri, detail di kanan berisi kartu per modul dengan ikon menu sidebar, penjelasan modul, tingkat akses (Akses penuh / Sebagian n/m / Tidak ada akses) dan daftar aksi bertanda centang/tidak. Label & penjelasan tiap izin ditulis di `PeranController::PENJELASAN_IZIN` setelah dicek pemakaiannya di rute/view; `hasil_tes.review` ternyata tidak dipakai di mana pun dan ditandai "Belum dipakai". Modal tambah/ubah per modul: switch per modul + checkbox per aksi dengan penjelasan, penghitung izin aktif, Aktifkan semua/Kosongkan. Hapus hanya untuk peran non-sistem tanpa pengguna, lewat dialog `_konfirmasi`. `/tambah` & `/{id}/ubah` → `index?tambah=1` / `?ubah={id}`. Pencarian & paginasi dihapus (6 peran) |
| Verifikasi | Repro sebelum: Admin HR kehilangan `kategori_tes.kelola`, Kandidat ditolak "Pilih minimal satu izin", Super Admin berganti nama "Pemilik". Sesudah (test): simpan ulang Admin HR → izin identik (17); Kandidat simpan tanpa izin lolos, kirim `hasil_tes.lihat` → tetap 0 izin; Super Admin rename + izin dikurangi → nama tetap, `peran.kelola` tetap ada; hapus Karyawan ditolak; Admin HR tanpa izin → error. Browser: `?ubah=1` modal terisi 19 izin, nama readonly, `peran.kelola` disabled tetapi tetap terkirim; "Kosongkan" pada Super Admin menyisakan [16]; centang/lepas kelompok Admin & Staff 1→2→1. `?ubah=4` menampilkan peringatan peran peserta. 375px `scrollWidth` 375 di 4 URL, console error 0. `php artisan test` 48/48 |
| Pelajaran | Jangan menyaring daftar opsi form yang nilainya dikirim ulang lewat `sync()`: opsi yang tidak dirender = opsi yang dicabut. Nama yang dicari kode (`where('nama_peran', 'Kandidat')`) harus dikunci di UI dan server |
| Log Keyword | peran, izin, kategori_tes.kelola hilang, sync izin, Kandidat Karyawan tanpa izin, Pilih minimal satu izin, rename Super Admin, PERAN_SISTEM, PERAN_PESERTA |
| Deploy | `npm run build`, `php artisan view:clear` |

---

### Fix #32 — Psikogram: kategori Keajegan/Ketelitian Kraepelin terbalik (regresi tersembunyi dari Fix #31) + cek patokan zip

| Field | Detail |
|---|---|
| Tanggal | 2026-10-16 |
| File | `app/Http/Controllers/Admin/HasilTesController.php` (`hitungPsikogram`, `loadBidangMap`; `ambilSkorNumeric` & `hitungBerdasarkanTipe` dihapus), `tests/Feature/PsikogramHasilTesTest.php` |
| Masalah | Fix #31 menghitung kategori psikogram ulang dari ambang `skor_max` per label, menganggap skor naik = lebih baik. `KraepelinLevelSeeder` menyimpan Keajegan (Janker) & Ketelitian (Tianker) terbalik (Baik Sekali = skor terkecil), sehingga ambang "Rendah" = 999/9999 dan keduanya selalu "R". Peserta 69/7: psikogram Fix #31 = Kecepatan C, Keajegan **R**, Ketahanan BS, Ketelitian **R**; level tersimpan = C, C, BS, BS. Test Fix #31 hanya memeriksa huruf valid, jadi lolos |
| Akar | Kategori dihitung dua kali dengan logika berbeda: skoring memakai `skor_min ≤ skor ≤ skor_max` (benar untuk pita terbalik), psikogram memakai ambang naik. Label EPPS "Rendah" juga akan terpetakan ke R walau skalanya Sangat Rendah…Sangat Tinggi |
| Fix | Psikogram memakai level hasil skoring (`hasil_skor_peserta.level_id` → label) dan memetakan Rendah/Kurang/Cukup/Baik/Baik Sekali → R/K/C/B/BS. Hanya dimensi yang **semua** levelnya pada skala itu yang ikut (EPPS dan IST tanpa level otomatis tidak ikut). Cabang `klinis`/`skor_t` dihapus (tidak ada dimensi `klinis` di DB, `skor_t` tak pernah diisi) |
| Patokan zip | `4 ALAT TES.zip` dibaca ulang: **tidak ada aturan pemetaan bidang laporan (Intelektual/Sikap Kerja/Kepribadian/Potensi Kerja)** di file mana pun. "Panduan Software Psikotes.pdf" hanya cara input; kata "psikogram" hanya untuk MBTI (bukan alat di sini). Skala per alat: EPPS persentil ≤3/≤16/≤84/≤96 → Sangat Rendah…Sangat tinggi (EPPS.xls BN15); IST subtes SW ≤80/≤94/≤99/≤104/≤118 → Sangat Rendah/Rendah/Sedang/Cukup/Tinggi/Sangat Tinggi (IST_Norma_Usia.xls W27); `Sofware IST.xlsx` sheet USIA B53–B57 hanya daftar label Baik Sekali…Rendah tanpa batas angka; PAPI tidak punya kategori, hanya uraian teks per rentang nilai + 7 kelompok aspek (Arah kerja, Kepemimpinan, Aktivitas, Pergaulan, Gaya kerja, Sifat, Ketaatan — Papi.xls U15–U33); Kraepelin.xls tidak punya kategori sama sekali (level di DB berasal dari "data simulasi n=117" di seeder, bukan patokan) |
| Verifikasi | Bidang dipasang sementara ke semua dimensi (rollback): 58/7 EPPS 0 aspek, 16/18 IST 0, 23/18 PAP 0, 69/7 KRP 4 aspek C/C/BS/BS = level tersimpan. Test Kraepelin kini membandingkan kategori dengan level tersimpan per dimensi (logika Fix #31 gagal di sini). `php artisan test` 43/43 hijau |
| Pelajaran | Jangan menghitung ulang kategori yang sudah ditetapkan skoring — pakai hasilnya. Test kategori harus membandingkan nilai yang diharapkan, bukan sekadar "huruf valid" |
| Log Keyword | psikogram terbalik, Janker, Tianker, Keajegan, Ketelitian, KraepelinLevelSeeder, ambang, level_id, KATEGORI_PSIKOGRAM, patokan zip, bidang laporan |
| Deploy | Tanpa migrasi. Psikogram tetap kosong sampai `dimensi_bidang_laporan` diisi |

---

### Fix #31 — Psikogram laporan hasil tes selalu kosong: dicocokkan dengan nama tampilan alat, bidang laporan belum dikonfigurasi

| Field | Detail |
|---|---|
| Tanggal | 2026-10-16 |
| File | `app/Http/Controllers/Admin/HasilTesController.php` (`hitungPsikogram`, `loadBidangMap`, `cariSkor`, `hitungBerdasarkanTipe`; `injectHasilEpps` + constructor `FormatHasilEppsService` dihapus), test baru `tests/Feature/PsikogramHasilTesTest.php` |
| Masalah | Seksi Psikogram di detail/print/pdf tidak pernah tampil. Repro data nyata (`buildHasilTesData`): 58/7 EPPS, 16/18 IST, 23/18 PAP, 69/7 KRP → semua 5 bidang berisi 0 aspek |
| Akar | (1) `cariSkor()` hanya mencocokkan bila `$namaAlat === 'EPPS'`, padahal nama di DB "EPPS (Edwards Personal Preference Schedule)" — alat lain tak pernah dicocokkan sama sekali; `loadBidangMap()` dikunci per nama tampilan dan tidak membawa `kode_dimensi`. (2) **Data**: `bidang_laporan` = 0 baris, `dimensi_bidang_laporan` = 0 baris; tidak ada seeder maupun UI untuk mengisinya. (3) Ambang kategori dibaca dari label level `rendah/kurang/cukup/baik`; ambang yang hilang jadi `PHP_INT_MAX`, sehingga dimensi tanpa level itu dikategorikan palsu. Uji dengan semua dimensi dipasang sementara: IST 10/10 "R", PAP 27/27 "R", EPPS 15 "K" + 1 "R" (IST/PAP tak punya `level_dimensi`; EPPS berlabel Sangat Rendah…Sangat Tinggi) |
| Fix | Peta bidang dikunci `alat_tes.kode`, konfigurasi membawa `kode_dimensi`, `cariSkor()` mencocokkan `kode_dimensi` (cadangan: nama dimensi) untuk semua alat. Kategori psikogram hanya dihitung bila level R/K/C/B lengkap; selain itu aspek dilewati (tidak dikarang). `injectHasilEpps()` dihapus: tidak pernah jalan dan 16/16 skornya identik dengan `FormatHasilEppsService` (dicek di Fix #30). **Pemetaan dimensi → bidang laporan TIDAK diisi** — harus ditentukan psikolog/HR |
| Verifikasi | `PsikogramHasilTesTest` (3 test, data nyata + konfigurasi dalam transaksi): KRP 69/7 dipasang ke "Sikap Kerja" → 4/4 aspek tampil di detail & print dengan kategori R/K/C/B/BS (C:1, R:2, BS:1); EPPS 58/7 dipasang → 0 aspek (bukan 16 kategori palsu); tanpa konfigurasi → kosong. `php artisan test` 43/43 hijau. Data nyata saat ini tetap tanpa psikogram karena `dimensi_bidang_laporan` kosong |
| Pelajaran | Jangan pernah mencocokkan data dengan nama tampilan — pakai `kode`. Nilai bawaan `?? PHP_INT_MAX` di ambang kategori menghasilkan kategori palsu yang tampak sah; lebih baik "tidak ada kategori". Fitur yang bergantung pada tabel konfigurasi harus dicek isinya (`count()`), bukan hanya kodenya |
| Log Keyword | psikogram kosong, bidang_laporan, dimensi_bidang_laporan, cariSkor, loadBidangMap, injectHasilEpps, nama_alat_tes === 'EPPS', ambang_r, PHP_INT_MAX, level_dimensi |
| Deploy | Tanpa migrasi. Psikogram baru muncul setelah `dimensi_bidang_laporan` diisi dan dimensi punya level R/K/C/B/BS |

---

### Fix #30 — Hasil Tes: "pilih semua" mencetak peserta semua sesi, peserta bernama sama tergabung, tombol palsu, UI tidak konsisten

| Field | Detail |
|---|---|
| Tanggal | 2026-10-16 |
| File | `resources/views/admin/hasil-tes/{index,detail}.blade.php` (tulis ulang), `app/Http/Controllers/Admin/HasilTesController.php` (`index`, `jabatan()`, `kode` & `status_pengerjaan` di data laporan, 404 untuk bukan peserta sesi), test baru `tests/Feature/HasilTesHalamanTest.php`. `print.blade.php`, `pdf.blade.php` dan partial laporan tidak diubah |
| Masalah | (1) Centang "pilih semua" memilih `allRowIds` = peserta dari **semua** sesi (termasuk yang belum selesai), lalu "Cetak PDF Terpilih" membuka satu jendela per peserta → puluhan tab/popup diblokir. (2) Tab Per Peserta mengelompokkan berdasarkan **nama**, jadi dua akun bernama sama tergabung dan tombolnya menuju akun yang salah. (3) Tombol mati: Filter Lanjutan, Filter Dept, Export Semua, paginasi palsu 1/2/3. (4) Index memuat semua sesi + semua peserta lalu menyembunyikan dengan `x-show` (26 tabel di DOM); "Menampilkan 10 dari 8 peserta" karena memakai `jumlah_peserta` yang melenceng. (5) `/admin/hasil-tes/{sesi}/{user}` untuk user yang bukan peserta sesi tetap merender laporan kosong, dan simpan catatan mengembalikan "berhasil" tanpa menyimpan apa pun. (6) Detail menyuntik CSS global `table, td, th` ke seluruh halaman admin; jQuery + Select2 dari CDN hanya untuk satu dropdown; hex lepas, `Swal` |
| Akar | Index dibangun sebagai satu halaman Alpine untuk semua data; kunci kelompok memakai nama tampilan, bukan id |
| Fix | Index server-side: `?sesi=` memuat peserta satu sesi saja (bawaan: sesi terbaru yang punya peserta selesai), `?tab=peserta&cari=` mengelompokkan per `user_id` dan mencari nama/email. Per sesi: pemilih sesi (select biasa, label "n/m selesai"), info sesi + tautan Kelola sesi, ringkasan (peserta, selesai, ditandai integritas, penyelesaian + kode alat), tabel peserta dengan avatar, departemen/posisi, badge status & jumlah log mencurigakan; centang hanya untuk peserta Selesai di sesi itu, "Unduh n PDF" mengunduh berurutan lewat tautan unduhan (bukan popup). Detail: kepala (kembali ke sesi, avatar, tombol Cetak & Unduh PDF), peringatan integritas, kartu Ringkasan evaluasi, Psikogram (tabel x-ui, bidang sensitif tetap dikunci), satu kartu per alat tes berisi partial laporan yang sama dengan print/pdf (dibungkus `overflow-x-auto`), panel samping Identitas + lompat ke alat tes, Kesimpulan HR, Integritas tes. `PesertaSesiTes` dicari dengan `firstOrFail()` sehingga bukan peserta → 404 |
| Verifikasi | Test: untuk 26 sesi, `?sesi=` memuat tepat peserta sesi itu; tab peserta 1 kartu per akun dan total baris = jumlah `peserta_sesi_tes`; cari menyaring nama/email; detail semua peserta Selesai = 200; user bukan peserta → 404 (GET & POST catatan); simpan catatan tersimpan. Browser superadmin: sesi 58 → 1 peserta, 1 centang, URL PDF `/admin/hasil-tes/58/7/pdf`; sesi 1 → 10 peserta, 2 selesai (20%). Detail EPPS 58/7, PAPI 23/18, Kraepelin 69/7, IST 16/18 menampilkan partial masing-masing dan ringkasan. 375px & 1440px: 0 elemen melewati layar di 6 halaman. Console error 0. `php artisan test` 40/40, 3.254 assertion |
| Pelajaran | Kunci pengelompokan selalu id, bukan nama tampilan. "Pilih semua" harus memakai himpunan yang sedang tampil, bukan seluruh dataset di memori. `injectHasilEpps()` dan `cariSkor()` membandingkan nama alat dengan `'EPPS'` persis, padahal namanya "EPPS (Edwards …)" — injeksi tidak pernah jalan (dicek: 16/16 skor identik dengan `FormatHasilEppsService`, jadi tidak berdampak) dan psikogram bidang selalu kosong; dibiarkan, perlu ditinjau terpisah |
| Log Keyword | hasil tes, cetak pdf terpilih, pilih semua, per peserta nama sama, select2, jquery, laporan detail, psikogram, catatan HR, 404 bukan peserta, injectHasilEpps |
| Deploy | `npm run build`, `php artisan view:clear` |

---

### Fix #29 — Penjadwalan Tes: peserta selesai bisa dihapus (hasil hilang), calon peserta termasuk akun ditolak, jumlah_peserta melenceng, UI tidak konsisten

| Field | Detail |
|---|---|
| Tanggal | 2026-10-16 |
| File | `resources/views/admin/penjadwalan-tes/{index,detail}.blade.php` (tulis ulang), partial baru `_form.blade.php` (modal tambah/ubah + dialog konfirmasi), hapus `tambah.blade.php` & `edit.blade.php`, `app/Http/Controllers/Admin/PenjadwalanTesController.php`, `app/Http/Requests/{Simpan,Perbarui}SesiTesRequest.php`, `TambahPesertaSesiRequest.php`, test baru `tests/Feature/PenjadwalanTesHalamanTest.php` |
| Masalah | (1) Tombol hapus peserta tersedia juga untuk peserta yang sudah Selesai; `peserta_sesi_tes` dihapus permanen, `log_aktivitas_tes` ikut terhapus (cascade), dan peserta hilang dari Hasil Tes. (2) Daftar calon peserta memuat semua karyawan/kandidat, termasuk 3 kandidat `ditolak`, 1 `menunggu_verifikasi`, 3 karyawan `nonaktif`. (3) `sesi_tes.jumlah_peserta` (dibaca Hasil Tes) dikelola dengan increment/decrement dan sudah melenceng: sesi 1 tercatat 8 padahal ada 10, sesi 2–4 juga selisih 2. (4) Ubah sesi boleh tanpa alat tes, padahal tambah mewajibkannya. (5) Tambah peserta menerima alat tes di luar sesi. (6) Filter tidak punya status "Belum Dimulai"; detail menampilkan `status` mentah, bukan `status_display` seperti index. (7) `tambah`/`edit` dua salinan form, hex & `style` inline, `confirm()` |
| Akar | Hitungan peserta didenormalisasi tanpa sinkron ulang; aksi hapus peserta tidak membedakan status pengerjaan; kueri calon peserta hanya menyaring `tipe_akun` |
| Fix | Hapus peserta ditolak (flash error) bila `status_pengerjaan` ≠ Belum Mengerjakan atau `waktu_mulai` terisi; di tabel tampil ikon gembok. Calon peserta hanya `status = aktif`. `jumlah_peserta` dihitung ulang dari data setiap tambah/keluarkan peserta. `alat_tes_ids` wajib saat ubah; tambah peserta menolak alat tes di luar sesi. Index: ringkasan 4 status (pintasan filter, kueri sama dengan `statusDisplay`), filter cari + status, kartu sesi (badge status, periode, departemen, kode alat, progres), dropdown Ubah/Hapus. Satu modal tambah/ubah (`_form`) dipakai index & detail; `/tambah` → `index?tambah=1`, `/{id}/edit` → `detail?ubah=1`; validasi gagal membuka ulang modal dengan isian lama. Detail: kepala + peringatan Draft, ringkasan peserta/progres, tabel peserta, panel tambah peserta Alpine (tab Karyawan/Kandidat dengan jumlah, cari nama/email, pilih semua yang tampil, pilihan di tab lain tetap terkirim, alat tes sesi tercentang default) |
| Verifikasi | Ringkasan 3 aktif / 0 belum dimulai / 3 draft / 20 selesai = 26 sesi di DB; tiap filter status hanya memuat sesi dengan `status_display` itu (test). Sesi 1: 24 karyawan + 7 kandidat aktif sebagai calon, 2 baris peserta Selesai terkunci, memilih 7 kandidat lalu pindah ke tab Karyawan → 7 `user_ids[]` tetap terkirim. Modal ubah sesi 2 mengirim data identik DB → simpan, redirect ke detail dengan flash Berhasil. Tambah tanpa alat tes → modal terbuka lagi, nama/tanggal tetap, pesan "alat tes wajib diisi". 375px: 0 elemen melewati layar di index, detail 1/2/26 dan kedua modal (sebelumnya panel tambah peserta 413px karena nama alat panjang). Console error 0. `php artisan test` 36/36 |
| Pelajaran | (a) `@js()` tidak dikompilasi di atribut komponen `x-ui.*` (keluar mentah, Alpine error "calon is not defined"); pakai `{{ Js::from() }}`. (b) Atribut Alpine tanpa nilai pada komponen (`@keydown.enter.prevent`) dirender Blade jadi `="@keydown.enter.prevent"` sehingga Alpine SyntaxError; beri `=""`. (c) `grid` tanpa `grid-cols-*` membuat kolom `auto` yang melebar ke konten terpanjang; `truncate` baru bekerja dengan `grid-cols-1`/`min-w-0`. (d) Kolom hitungan denormalisasi: hitung ulang dari sumber, jangan increment |
| Log Keyword | penjadwalan tes, sesi tes, peserta, hapus peserta selesai, cascade log_aktivitas_tes, jumlah_peserta, calon peserta ditolak nonaktif, status_display, Belum Dimulai, @js atribut komponen, keydown.enter.prevent |
| Deploy | `npm run build`, `php artisan view:clear` |

---

### Fix #28 — Bank Soal: ubah soal IST selalu gagal tanpa pesan, form ganda, UI tidak konsisten

| Field | Detail |
|---|---|
| Tanggal | 2026-10-16 |
| File | `resources/views/admin/bank-soal/index.blade.php` & `partials/kartu-soal.blade.php` (tulis ulang), `form.blade.php` baru (gantikan `tambah.blade.php` + `edit.blade.php` yang dihapus), `app/Http/Controllers/Admin/BankSoalController.php`, `routes/web.php`, `resources/views/admin/alat-tes/index.blade.php` (tombol Soal), test baru `tests/Feature/BankSoalHalamanTest.php` |
| Masalah | (1) Simpan ubah soal IST (format Mixed, 176 soal) selalu ditolak: form edit tidak mengirim `tipe_format` padahal wajib, dan `kunci_jawaban` divalidasi `in:a,b,c,d,e` sehingga kunci isian ("35", JSON GE) ditolak. Form edit tidak menampilkan error, jadi gagalnya senyap. (2) Kalau lolos, update isian menulis `teks_soal = null` ke kolom NOT NULL (pasangan kata GE "mawar - melati" hilang/500). (3) Format Pilihan Ganda: form kirim `kunci` + `opsi[A..D]` tapi controller membaca `kunci_jawaban` + `opsi[a..e]` → kunci & opsi tak tersimpan. (4) Kode alat di kartu hardcode `EPPS`, alat lain tampil "?". (5) `tambah`/`edit` dua salinan 280 baris; hex lepas, header sticky `-mx-6`, `Swal`, tombol Import Excel mati. (6) Izin `soal.tambah/edit/hapus` ada di seeder tapi tidak dicek |
| Akar | Form edit dan rules validasi Mixed berkembang terpisah; rules kunci hanya memikirkan tipe pilihan |
| Fix | Satu `form.blade.php` untuk tambah & ubah (x-ui, Alpine `tipe`, bagian tak aktif di `<fieldset disabled>` sehingga hanya satu `kunci_jawaban` terkirim; kunci GE dirakit dengan urutan key asli `{"2":..,"1":..}`). Rules Mixed: kunci `in:a..e` hanya untuk tipe pilihan, isian `required|max:255`; `teks_soal` disimpan apa adanya. Pilihan Ganda pakai nama field yang sama dengan Mixed (a–d). Index: kartu alat tes (termasuk yang 0 soal), halaman per alat dengan kepala gaya Alat Tes, tab pindah alat, cari teks soal/opsi, saring subtes IST (rentang dari `SUBTES_IST`, salinan `ScoringEngineService`), kartu soal dengan badge subtes/tipe, penanda "Gambar belum diunggah", dialog hapus `_konfirmasi`. Route tambah/ubah/hapus diberi `izin:soal.*` (semua peran ber-`soal.lihat` sudah punya ketiganya). `mapSoalUntukView` dihapus, kartu membaca model langsung. Skala Likert (tak ada alat yang memakainya; enum `tipe_format` tak punya nilainya) kini menampilkan peringatan alih-alih form yang pasti gagal |
| Verifikasi | Sebelum: PUT soal 379/439/455 dengan isian form lama → 3/3 ditolak (`tipe_format` wajib; 2 juga kunci). Sesudah: test simpan ulang isian_teks/isian_angka/pilihan_ganda IST lolos, teks/kunci/jumlah opsi identik. Browser superadmin: IST 176 kartu, subtes GE = nomor 61–76, FA 121 bertanda gambar belum diunggah (40 soal FA/WU tanpa gambar di DB); form soal 61 mengirim `kunci_jawaban` byte-identik dengan DB, simpan → redirect ke index, data tidak berubah. 375px `scrollWidth` 375 di 10 halaman (index, 3 alat, 2 edit, 3 tambah, alat tes). Hex lepas 0, console error 0. `php artisan test` 30/30, 3.138 assertion |
| Pelajaran | Uji form edit dengan mengirim ulang isian apa adanya — "simpan tanpa perubahan harus lolos & tidak mengubah data" menangkap field wajib yang tidak dirender dan rules yang terlalu sempit sekaligus. Objek JS mengurutkan key angka (`{2:..,1:..}` jadi `{"1":..,"2":..}`), rakit string JSON manual bila urutan harus dipertahankan |
| Log Keyword | bank soal, IST, Mixed, tipe_format wajib, kunci_jawaban in:a,b,c,d,e, isian GE, teks_soal null, Pilihan Ganda kunci, SUBTES_IST, izin soal.edit |
| Deploy | `npm run build`, `php artisan view:clear`, `php artisan route:clear` |

---

### Fix #27 — Halaman Norma membingungkan: ribuan baris panjang → matriks per dimensi seperti buku manual

| Field | Detail |
|---|---|
| Tanggal | 2026-10-16 |
| File | `app/Http/Controllers/Admin/AlatTesController.php` (`norma()`), `resources/views/admin/alat-tes/norma.blade.php`, `tests/Feature/AlatTesHalamanTest.php` |
| Masalah | User bingung membaca norma: IST 1.310 baris & EPPS 1.608 baris ditampilkan sebagai daftar berhalaman (65 halaman), padahal isinya tabel konversi seperti di buku manual |
| Akar | Satu baris DB = satu sel tabel manual (dimensi × kelompok × skor mentah); tampilan menyalin struktur DB apa adanya |
| Fix | Hanya tampilan: pilih dimensi lewat tab kode (SE, WA, …, IQ), lalu satu tabel per tahap dengan baris = skor mentah, kolom = kelompok, sel = skor hasil. Kepala & kolom skor mentah lengket saat digulir. Nama kelompok dibuat terbaca (USIA_21_25 → "Usia 21–25", EPPS 3/4 → "Dewasa pria/wanita"; EPPS 1/2 diabukan karena tidak dipakai `kelompokSegmen()`); dimensi IQ diberi judul alur "Tahap 1 RW → SW" dan "Tahap 2 SW → IQ"; kotak "Cara membaca". Import CSV dipindah ke panel lipat (terbuka otomatis bila import gagal) dengan arti tiap kolom. Tabel `norma_konversi` & semua lookup `ScoringEngineService` tidak disentuh. Alternatif penggabungan skor berurutan menjadi rentang dicek dan ditolak: hanya 2.969 → 2.665 baris (−10%) dengan risiko mengubah data |
| Verifikasi | Tidak ada baris duplikat (dimensi, kelompok, tahap, min, max): 2.969 = 2.969 unik, jadi matriks tidak menimpa sel. Browser 1440px: IST SE 21 × 6 kolom (Usia 21–25 skor 0 → 68, sesuai DB); IQ tampil 2 tahap (18 baris × 6 kelompok, 68 baris × 1); EPPS ach 4 kolom dengan kelompok 1–2 abu. 375px `scrollWidth` 375 (tabel bergulir di dalam kotaknya). Test baru membuka norma setiap pasangan alat tes–dimensi dan mencocokkan setiap sel dengan baris DB-nya: `php artisan test` 27/27, 3.098 assertion |
| Pelajaran | Sebelum mengusulkan "ringkas data", ukur dulu manfaatnya (di sini −10%) — sering yang perlu diringkas cuma penyajiannya. Ditemukan 51 baris norma milik alat tes yang sudah dihapus (soft delete); tidak tampil di mana pun, dibersihkan oleh `PurgeSoftDeletes` saat alat tes di-purge |
| Log Keyword | norma, matriks, kelompok segmen, tahap, IQ, SW, buku manual, norma_konversi |
| Deploy | `npm run build`, `php artisan view:clear` |

---

### Fix #26 — Alat Tes: deskripsi tidak pernah tersimpan, dimensi baru selalu urutan 0, UI tidak konsisten

| Field | Detail |
|---|---|
| Tanggal | 2026-10-16 |
| File | `resources/views/admin/alat-tes/{index,dimensi,norma}.blade.php` (tulis ulang), partial baru `_kepala.blade.php` & `_konfirmasi.blade.php`, hapus `tambah.blade.php` & `edit.blade.php`, `app/Http/Controllers/Admin/AlatTesController.php`, `app/Http/Requests/{Simpan,Perbarui}AlatTesRequest.php`, `app/Models/AlatTes.php` (relasi `normaKonversi`), `resources/views/vendor/pagination/tailwind.blade.php`, test baru `tests/Feature/AlatTesHalamanTest.php` |
| Masalah | (1) Form alat tes punya kolom Deskripsi, tetapi `deskripsi` tidak ada di `rules()` maupun `create/update` → isian dibuang diam-diam (EPPS masih `null`). (2) Form tambah dimensi mengirim `urutan=0` sebagai nilai bawaan, sehingga fallback `max+1` di controller tidak pernah jalan. (3) `instruksi_subtes` (terisi di 9 dimensi IST) divalidasi tetapi tidak ada di form, jadi tak bisa dilihat/diedit. (4) Kartu "Aktif" menampilkan total alat, bukan `is_aktif`. (5) Halaman `tambah`/`edit` alat tes menduplikasi modal dan tidak ditautkan. (6) Dimensi & norma memakai hex lepas dan `confirm()`/`Swal` |
| Akar | Form dan request validasi berkembang terpisah; nilai bawaan input `urutan` menimpa logika "taruh di akhir" |
| Fix | `deskripsi` masuk rules + disimpan; input urutan dikosongkan (placeholder "Otomatis"); `instruksi_subtes` ditambahkan ke modal dimensi; ringkasan pakai hitungan nyata (alat, aktif, soal, dimensi, baris norma). Index jadi kartu per instrumen (kode, format, pola, deskripsi, soal/dimensi/norma, durasi, tombol Dimensi & Norma); satu modal tambah/ubah, `/tambah` & `/{id}/edit` redirect ke `index?tambah=1` / `?ubah={id}`. Dimensi: kepala bersama + tab Dimensi/Norma, daftar `<details>` (PAPI 27 dimensi tidak lagi memanjang), editor level dengan penanda "Belum disimpan" + Batalkan, modal ubah dimensi, dialog hapus. Norma: area unggah, peringatan "ganti semua" yang menyebut jumlah baris, panduan kolom, tabel ringkas (min–maks digabung). Paginasi bersama diberi `flex-wrap` (norma 65 halaman melebar 9px di 375px). Controller juga memakai `?? null` untuk `durasi_total_menit`/`batas_waktu_per_soal_detik` (sebelumnya 500 bila field tidak dikirim) |
| Verifikasi | Browser superadmin 1440px: 4 kartu (EPPS 225/17/1.608, IST 176/10/1.310, KRP 50/4/0, PAPI 90/27/0), ringkasan 4/541/58/2.918; `/2/edit` membuka modal terisi; simpan deskripsi "UJI DESKRIPSI" → DB terisi (lalu dikembalikan ke `null`); modal dimensi IST SE menampilkan instruksi 145 karakter & durasi 420; editor level: "Level bawaan" → 5 level + badge, "Batalkan" → kembali 0 (tidak disimpan ke data asli karena simpan level me-reset `level_id` hasil skor). 375px: index, dimensi IST/PAPI, norma `scrollWidth` 375. Emoji 0. `php artisan test` 26/26 (3 test baru: render + redirect, deskripsi tersimpan, dimensi tanpa urutan = maks+1) |
| Pelajaran | Jangan menaruh `"..."` di dalam `{{ }}` pada atribut komponen `x-ui.*` yang berkutip ganda — parser tag komponen Blade terpotong dan muncul `ParseError: unexpected endif` jauh dari baris penyebab; pakai string kutip tunggal. Saat menguji form Alpine via JS, ubah state dan submit di dua langkah terpisah — `x-model` baru menulis ke DOM di tick berikutnya |
| Log Keyword | alat tes, deskripsi tidak tersimpan, urutan dimensi 0, instruksi_subtes, level dimensi, norma CSV, ParseError endif, Js::from kutip ganda, paginasi flex-wrap |
| Deploy | `npm run build`, `php artisan view:clear` |

---

### Fix #25 — Halaman Akun Kandidat tidak konsisten, halaman tambah/ubah ganda, baris "menunggu" melebar di ponsel

| Field | Detail |
|---|---|
| Tanggal | 2026-10-16 |
| File | `resources/views/admin/data-kandidat/index.blade.php` (tulis ulang), hapus `admin/data-kandidat/{tambah,ubah}.blade.php`, `app/Http/Controllers/Admin/DataKandidatController.php` (`ringkasan`, `bukaTambah`/`bukaUbah`, status `nonaktif` boleh difilter, `tambah()`/`ubah()` jadi redirect), `tests/Feature/SeederCekTest.php`, test baru `tests/Feature/AkunKandidatHalamanTest.php` |
| Masalah | Sama dengan Akun Karyawan sebelum Fix #24 (hex lepas, header sticky `-mx-6`, tabel ber-scroll, dua salinan form modal); ditambah dua halaman terpisah `tambah.blade.php` (226 baris) dan `ubah.blade.php` (234 baris) yang menduplikasi form modal: `ubah` tidak ditautkan dari mana pun, `tambah` hanya dari tombol dashboard |
| Akar | Form kandidat pernah dibuat sebagai halaman lalu dipindah ke modal tanpa membuang versi halaman |
| Fix | Pola Fix #24: ringkasan 4 sel (total, menunggu, aktif, ditolak) yang sekaligus jadi pintasan filter status; toolbar filter; tabel responsif; tombol Setujui/Tolak tampil di baris "menunggu verifikasi" (baris disorot amber), aksi lain di dropdown; satu dialog form tambah/ubah (Identitas / Lamaran / Akun & kontak, password wajib hanya saat tambah); satu dialog konfirmasi untuk setujui/tolak/hapus. `/tambah` dan `/{id}/ubah` kini redirect ke `index?tambah=1` / `index?ubah={id}` yang langsung membuka modal, jadi tautan lama tetap jalan. Nama field, route POST/PUT, dan validasi tidak berubah |
| Verifikasi | Browser superadmin: 1440px rapi; 375px `scrollWidth` 375, tabel 358 ≤ kartu 359; baris "menunggu" sempat 414 > 359 (4 tombol sejajar), setelah aksi jadi grid 2 kolom di ponsel = 358. Ringkasan 17/1/13/3 sesuai data; `/tambah` membuka modal (password required = true); `/20/ubah` membuka modal terisi (Finance / Chief Financial Officer / 1999-05-15, password required = false) dan simpan memberi toast "Berhasil"; tambah dengan email duplikat + konfirmasi password beda kembali ke modal dengan 2 pesan error, departemen & posisi tetap. Emoji 0; `php artisan test` 22/22 |
| Pelajaran | Saat memindah form ke modal, hapus halaman lamanya dan ubah route-nya jadi redirect; dua salinan form pasti divergen. Kolom aksi yang jumlah tombolnya berbeda per status harus diuji pada baris dengan tombol terbanyak |
| Log Keyword | akun kandidat, data-kandidat, verifikasi, setujui, tolak, modal, redirect tambah ubah, 375px |
| Deploy | `npm run build`, `php artisan view:clear` |

---

### Fix #24 — Halaman Akun Karyawan tidak konsisten & fitur import Excel tak punya tombol

| Field | Detail |
|---|---|
| Tanggal | 2026-10-16 |
| File | `resources/views/admin/akun-karyawan/index.blade.php` (tulis ulang), `app/Http/Controllers/Admin/DataKaryawanController.php` (`index` kirim `ringkasan`), `resources/views/components/ui/field.blade.php` (`content-start`), test baru `tests/Feature/AkunKaryawanHalamanTest.php` |
| Masalah | Halaman memakai warna hex lepas (`#191c1e`, `#c0c8cb`, blue/violet/amber) dan header sticky `-mx-6` (melebar di ponsel karena `main` ber-padding `px-4`); tabel 8 kolom ber-scroll di dalam kotak `max-height`; modal Tambah & Ubah dua salinan form ~100 baris; reset password memakai `confirm()` browser; route `import` & `template` sudah ada di backend tetapi tidak ada tombol di UI |
| Akar | Halaman belum dimigrasi ke komponen `x-ui.*` dan token brand (Fix #23 baru mencakup dashboard) |
| Fix | Header + tombol Import Excel / Tambah Karyawan; strip ringkasan (total, aktif, nonaktif, belum ganti password) warna brand; toolbar filter dalam kartu dengan tombol Cari; tabel responsif (kolom ID/NIK/Departemen/Status disembunyikan bertahap, di ponsel info pindah ke bawah nama) tanpa wrapper overflow sehingga menu aksi (`x-ui.dropdown-menu`: aktif/nonaktifkan, reset password, hapus) tidak terpotong; satu `x-ui.dialog` form untuk tambah & ubah (dikelompokkan Identitas/Penempatan/Kontak); dialog konfirmasi bersama untuk reset password & hapus; dialog import (unduh template + unggah). Nama field, route, dan validasi tidak berubah |
| Verifikasi | Browser superadmin 1440px & 375px: `scrollWidth` = `clientWidth` (375 = 375), tabel 358 ≤ kartu 359 setelah email diberi `break-all` (sebelumnya 366 > 359); ringkasan 28/25/3/16 sesuai data; Ubah baris 1 memuat posisi "Legal Manager" (sebelumnya kosong, lihat Pelajaran) dan PUT `/admin/akun-karyawan/13` berhasil; Tambah dengan ID duplikat kembali ke modal dengan "ID karyawan sudah terdaftar." dan posisi tetap terpilih; template unduh 200 (xlsx 6,8 KB); console tanpa error; emoji 0; `php artisan test` 19/19 |
| Pelajaran | `x-model` pada `<select>` yang opsinya dimuat async tidak memilih ulang bila nilainya tidak berubah — kosongkan nilai dulu, pasang lagi setelah `$nextTick`. Menu dropdown di tabel butuh tabel tanpa `overflow-x-auto`; sembunyikan kolom bertahap, jangan andalkan scroll horizontal |
| Log Keyword | akun karyawan, import excel, template, modal, dropdown aksi, x-model select posisi, responsif, 375px |
| Deploy | `npm run build`, `php artisan view:clear` |

**Revisi Fix #24 (2026-10-16, laporan user):** kartu ringkasan Akun Karyawan tidak bisa diklik untuk filter, beda dengan Akun Kandidat (Fix #25). Kartu dijadikan tautan filter `?status=aktif|nonaktif|wajib_ganti` (filter lain ikut terbawa, kartu terpilih bergaris hijau), ditambah select Status di toolbar; `DataKaryawanController::index` memfilter lewat `user.status` / `user.must_change_password`. Verifikasi: browser, kartu Nonaktif = 3 dan tabel 3 baris; Belum ganti password = 16 dan footer "dari 16 karyawan"; 375px `scrollWidth` 375; test baru membandingkan angka kartu dengan total hasil filter untuk ketiga status; `php artisan test` 23/23. Catatan: sempat muncul 500 `rename(...storage/framework/views...): Access is denied` tepat setelah `view:clear` — kunci file Windows saat kompilasi view, hilang setelah muat ulang, bukan dari kode.

---

### Fix #23 — Dashboard admin generik & warna lepas dari logo: rombak UI dengan palet Jhonlin Group

| Field | Detail |
|---|---|
| Tanggal | 2026-10-16 |
| File | `resources/css/app.css` (token `--brand-*`, `.bg-brand-gradient`), `resources/views/admin/dashboard.blade.php` (tulis ulang tampilan), `resources/views/layouts/panel.blade.php` (latar #f6f7f9, garis gradasi di atas sidebar) |
| Masalah | Dashboard tampak generik (shadcn polos, abu semua); warna tidak mengikuti logo (hanya hijau, indigo `#2E3192` tak tepat); tabel Sesi Aktif & Hasil Terbaru di ponsel bergantung pada scroll horizontal di dalam kartu; KPI 1 kolom di 375px memanjang ~4 layar |
| Akar | Tidak ada token palet brand; warna dipilih per elemen (emerald/amber/zinc Tailwind) |
| Fix | Palet diambil dari sampel piksel `public/images/logo.png`: hijau `#00A651` (swoosh), indigo `#2D3194`, biru `#114D8B`, teal `#00737D` (gradasi wordmark), plus ink `#171A4D` dan `--brand-gradient`. Dashboard: hero ink dengan motif lengkung (gema swoosh), ringkasan kalimat dari data asli, cincin tingkat penyelesaian SVG; KPI berwarna urut gradasi logo (2 kolom di ponsel); status pengerjaan = bar komposisi + legenda; grafik tren warna brand (hijau / biru per seri); Sesi Aktif & Hasil Terbaru jadi daftar grid responsif (tanpa tabel); ringkasan pengguna jadi 4 kartu ikon. Ikon Material Symbols saja, nol emoji. Controller & query tidak diubah |
| Verifikasi | Browser (preview `laravel`, superadmin): 1440px `scrollWidth` main 1146 = `clientWidth` 1146; 375px `scrollWidth` 375 = 375, tidak ada elemen melewati tepi; angka sama dengan data (3 sesi berjalan, 42 peserta, 25 selesai = 60%, 16 tidak selesai, 1 kandidat menunggu, 16 peringatan); console tanpa error; scan emoji di view = 0; `php artisan test` 17/17 (termasuk `DashboardAdminTest` HR Viewer tanpa tombol verifikasi) |
| Pelajaran | Warna brand harus satu sumber token (`--brand-*`) dan diambil dari logo, bukan ditebak; daftar di kartu sempit lebih baik grid responsif daripada tabel ber-scroll |
| Log Keyword | dashboard, palet logo, brand, warna, hero, KPI, responsif, 375px, gradasi |
| Deploy | `npm run build`, `php artisan view:clear` |

**Revisi Fix #23 (2026-10-16, permintaan user):** Ringkasan Pengguna dipindah dari paling bawah ke tepat di bawah kartu KPI, dipadatkan jadi satu kartu 4 sel (2x2 di ponsel, 4 kolom di desktop). Verifikasi: 1440px dan 375px `scrollWidth` = `clientWidth`, angka sama (28 karyawan, 17 kandidat, 3 nonaktif, 5 admin); test 17/17.

---

### Fix #22 — Laporan PAPI: grafik radar JavaScript tidak ikut PDF, tanpa kontrol kelengkapan, 3 salinan kode

| Field | Detail |
|---|---|
| Tanggal | 2026-10-16 |
| File | partial baru `admin/hasil-tes/partials/papi.blade.php`, `app/helpers.php` (`faktor_papi()`), `app/Http/Controllers/Admin/HasilTesController.php` (hapus `buildPapScores` yang tak terpakai), view `admin/hasil-tes/{detail,print,pdf}` |
| Masalah | Grafik radar PAPI memakai Chart.js (JavaScript) → tidak muncul di PDF dompdf; laporan tidak memeriksa kelengkapan jawaban sehingga sesi rusak (mis. 82/90, 18/90) tetap tampil seolah normal; data faktor (nama, kode DB, kelompok) disalin di 3 view (layar 163 baris, cetak 144, pdf 34 + array global) |
| Akar | Tampilan dibuat per view tanpa komponen bersama; kontrol "Total Atas/Bawah harus 45" dari Papi Kostick.xls tidak diterapkan |
| Fix | Partial bersama: (A) tabel 20 faktor per aspek (Arah Kerja … Ketaatan) dengan skor, batang 0–9, interpretasi kolom Analisis Excel; (B) roda profil SVG 20 jari-jari skala 0–9 (tampil di layar, cetak, dan dompdf); (C) kontrol total atas (G L I T V S R D C E) & bawah (N A P X B O Z K F W) masing-masing 45 dengan peringatan bila tidak lengkap. Satu sumber data faktor `faktor_papi()` |
| Verifikasi | Sesi 4 user 10: 45/45 "Lengkap", Z=6 → "Mudah menyesuaikan diri", K=7 → "Agresi pribadi…" sesuai ambang Excel; skor faktor cocok dengan hitung ulang Python dari kunci Excel (Fix #17). 30 render (10 sesi × layar/cetak/pdf) tanpa error; teks PDF memuat tabel, label roda, dan "45 / 45". `php artisan test` 17/17 |
| Pelajaran | Kontrol kelengkapan yang ada di patokan (total 210 EPPS, 45/45 PAPI) wajib ikut tampil di laporan agar data rusak tidak terbaca sebagai hasil sah |
| Log Keyword | PAPI, roda profil, radar, Chart.js, dompdf, total atas bawah 45, faktor_papi, laporan |
| Deploy | `php artisan view:clear` |

**Revisi Fix #22 (2026-10-16, laporan user dari screenshot sesi 20 user 18):** roda profil terlihat seperti jarum tanpa struktur, dan faktor E = 10 (mustahil, maksimal 9; data rusak, lihat Fix #17) membuat batang keluar kolom dan titik menembus lingkaran. Roda dibuat ulang: 7 sektor aspek berwarna (isian tipis + pita tepi + nama aspek), cincin 1–9 (5 & 9 tegas), huruf faktor di tepi, nilai di setiap titik. Skor > 9 dibatasi di cincin terluar, ditandai merah, dan Kontrol Jawaban menyebut "Skor melebihi 9 pada faktor E = 10 — data jawaban tidak valid". Verifikasi: screenshot sesi 20/18 (data rusak) & 4/10 (45/45, layar + cetak); teks PDF memuat nama aspek dan pesan kontrol; 33 render tanpa error; test 17/17.

---

### Fix #21 — Laporan IST tanpa skor RW/SW & profil, subtes WU salah label "Kecerdasan Umum"

| Field | Detail |
|---|---|
| Tanggal | 2026-10-16 |
| File | partial baru `admin/hasil-tes/partials/ist.blade.php`, `app/helpers.php` (`subtes_ist()`), `app/Http/Controllers/Admin/HasilTesController.php` (`kelompok_norma`, nama aspek ringkasan), view `admin/hasil-tes/{detail,print,pdf}` |
| Masalah | Lampiran IST hanya centang SR/R/C/T/ST; RW/SW tersembunyi di bagian "Lihat skor detail" (layar) dan tidak ada di cetak/PDF; tidak ada profil subtes; norma usia yang dipakai tidak disebut. Label aspek buatan: WU (Würfelaufgaben = soal kubus/spasial) disebut "Kecerdasan Umum", FA disebut "Daya Kreativitas", ZR "Berpikir Praktis". Kesimpulan IST ganda dengan Ringkasan Evaluasi |
| Akar | Psikogram IST meniru template perusahaan lama tanpa acuan nama subtes Amthauer; tiga view punya salinan blok IST sendiri (layar 156 baris, cetak 100, pdf 74) |
| Fix | Partial bersama: (A) tabel 9 subtes — kode + nama Jerman/Indonesia, aspek yang diukur + kelompok (Verbal/Numerik/Figural/Ingatan), RW, SW, kategori (patokan IST_Norma_Usia.xls), baris Jumlah RW → IQ → klasifikasi; (B) profil SW SVG (pita Sedang 95–104, garis rata-rata 100, titik berwarna per kategori); (C) tabel klasifikasi IQ dengan baris peserta disorot. Norma usia (mis. "usia 21–25 tahun") diambil dari `ScoringEngineService::kelompokSegmen()` pada tanggal tes. Nama aspek ringkasan diselaraskan (WU = kemampuan ruang) |
| Verifikasi | Sesi 1 user 7 (norma 21–25): SE RW3→SW76, WA 3→74, AN 3→83, GE 1→72, RA 11→105, ZR 13→108, FA 4→81, WU 5→86, ME 4→84, jumlah RW 47 → SW 82 → IQ 73 Borderline — semua cocok dengan tabel "USIA 21 - 25" & "Norma IQ" Sofware IST.xlsx. 27 render (9 sesi × layar/cetak/pdf) tanpa error, screenshot layar & cetak dicek, teks PDF memuat ketiga bagian. `php artisan test` 17/17 |
| Pelajaran | Nama & arti subtes psikotes harus mengikuti manual alat tesnya; label "versi perusahaan" boleh ditambahkan, bukan menggantikan |
| Log Keyword | IST, RW, SW, profil IST, taraf kecerdasan, klasifikasi IQ, WU kubus, norma usia, laporan |
| Deploy | `php artisan view:clear` |

---

### Fix #20 — Laporan Kraepelin mentah ala Excel (7 desimal, tanpa interpretasi), grafik tidak ikut PDF, regresi beda dengan skor

| Field | Detail |
|---|---|
| Tanggal | 2026-10-16 |
| File | `app/Http/Controllers/Admin/HasilTesController.php` (`buildGridExtra`, ringkasan Kraepelin), partial baru `admin/hasil-tes/partials/kraepelin.blade.php`, view `admin/hasil-tes/{detail,print,pdf}` |
| Masalah | Uji Kraepelin lengkap via browser (kandidat1, sesi 69, 50 kolom; kolom 1 dibiarkan habis waktu). Laporan menampilkan istilah Excel mentah ("speed factor", "ausdeur factor"), y(0) = 13.8987755, kategori tanpa penjelasan; grafik Chart.js (JavaScript) sehingga tidak muncul di PDF dompdf. `buildGridExtra` menghitung regresi hanya atas kolom tersimpan, berbeda dengan skor KETAHANAN (N = 50, kolom kosong = 0) bila ada kolom tak tersimpan |
| Akar | View meniru lembar Excel apa adanya; tiga view punya blok Grid sendiri-sendiri (detail 149 baris, print 120, pdf 88) |
| Fix | Partial bersama: (A) rekap skoring sesuai kotak SCORING lembar jawab (Mean/Panker, Range + kolom tertinggi/terendah, Av. Deviation/Janker, Sum of errors, Sum of skippeds, Tianker, Hanker = y(50) − y(0) + tren), angka 2 desimal format Indonesia; (B) grafik kerja SVG (titik per kolom + garis tren regresi) di `<img>` data-URI → tampil di layar, cetak, dan dompdf; (C) tabel interpretasi 4 faktor dengan teks per kategori. `buildGridExtra` memakai N = jumlah kolom soal & kolom kosong = 0 (sama dengan `scoreGrid`), tren menurun hanya bila selisih < 0 (Kraepelin.xls). Ringkasan: satuan jelas + peringatan jumlah kolom tanpa jawaban benar |
| Verifikasi | Sesi 69: 50 kolom, 755 benar, 43 salah, 0 terlampaui; 69 input "0" (63 benar — dulu dihitung terlewat, lihat Fix #17). Hitung ulang Python dari y per kolom: Panker 15,1 · Janker 1,22 · Hanker 2,36 · Range 18 = sama persis dengan laporan. 27 render (9 sesi × detail/print/pdf) tanpa error; teks PDF memuat "Kolom ke-" (SVG ter-render dompdf). Screenshot layar & cetak dicek. `php artisan test` 17/17 |
| Pelajaran | Grafik untuk dokumen cetak/PDF jangan bergantung JavaScript — SVG statis tampil sama di semua keluaran. Rumus tampilan harus memanggil definisi yang sama dengan rumus skor (N kolom) |
| Log Keyword | Kraepelin, Panker, Janker, Hanker, Tianker, grafik kerja, SVG, dompdf, regresi, buildGridExtra, laporan |
| Deploy | `php artisan view:clear` |

---

### Fix #19 — Laporan hasil tes berisi teks contoh & EPPS tanpa skor: format laporan standar

| Field | Detail |
|---|---|
| Tanggal | 2026-10-16 |
| File | `app/Http/Controllers/Admin/HasilTesController.php` (`susunRingkasan`, identitas), `app/Services/FormatHasilEppsService.php` (`NAMA_KEBUTUHAN`, `INTERPRETASI`), partial baru `admin/hasil-tes/partials/{epps,ringkasan}.blade.php`, view `admin/hasil-tes/{detail,print,pdf}` |
| Masalah | Uji EPPS lengkap via browser (kandidat1, sesi 58): laporan menulis "Rekrutmen Staff Finance Batch 1", tanggal TTD "28 Juli 2026", dan **Ringkasan Evaluasi yang sama untuk semua peserta** ("taraf kecerdasan umum baik…") padahal peserta hanya tes EPPS. Posisi/Departemen selalu "—". Tabel EPPS hanya centang tanpa RS/persentil, nama kebutuhan asli tidak tampil, tanpa grafik profil. Seksi PSIKOGRAM kosong tetap tampil. Di halaman cetak, seksi EPPS **tidak pernah muncul** (`nama_alat_tes === 'EPPS'`, padahal namanya "EPPS (Edwards…)"). `catatan_hr` dicetak dengan `<br />` mentah |
| Akar | View dibuat dari mockup dengan teks statis; tiga view (layar/cetak/pdf) menyalin array & markup sendiri-sendiri sehingga berbeda isi |
| Fix | Identitas dari data (posisi & departemen dari profil, tujuan tes per jenis peserta, pemeriksa = admin login, tanggal cetak = hari ini). Ringkasan disusun dari skor tiap alat tes (EPPS: kebutuhan tinggi/rendah + konsistensi; IST: IQ, klasifikasi, aspek kuat/lemah; Kraepelin: 4 faktor; PAPI: 3 faktor tertinggi) + kontrol kelengkapan dari Excel (EPPS total 210, PAPI total 90). Partial EPPS dipakai 3 view: tabel No/Aspek (nama asli)/RS/Persentil/Kategori/Interpretasi, grafik profil persentil dengan pita Sedang 17–84, kotak validitas (konsistensi x/15 + kontrol 210). Partial ringkasan: ringkasan, kesimpulan dari Catatan HR, tanda tangan. PSIKOGRAM hanya tampil bila ada isinya |
| Verifikasi | 18 render (6 peserta × detail/print/pdf) tanpa error. Sesi 58: "EPPS: kebutuhan menonjol pada Kreativitas… Konsistensi 7 dari 15 (Sangat Rendah)", tabel 15 baris, kontrol "210 dari 210". Sesi 10 user 31 (4 jawaban): "hanya 4 dari 210 soal terskor — hasil belum dapat ditafsirkan". Sesi 22 user 18 (data rusak Fix #17): "PAPI hanya 82 dari 90". Screenshot layar & cetak dicek; teks PDF dompdf memuat semua seksi. `php artisan test` 17/17 |
| Pelajaran | Teks laporan psikologi tidak boleh statis — narasi yang sama untuk semua peserta menyesatkan. Satu komponen dipakai bersama oleh layar/cetak/pdf agar tidak berbeda |
| Log Keyword | laporan hasil tes, ringkasan evaluasi, teks contoh, EPPS persentil, grafik profil, validitas, print EPPS tidak muncul, partial |
| Deploy | `php artisan view:clear` |

---

### Fix #18 — Peserta bisa membuka Hasil Tes, Alat Tes, Bank Soal & Penjadwalan admin

| Field | Detail |
|---|---|
| Tanggal | 2026-10-16 |
| File | `routes/web.php`, `app/Http/Middleware/CekIzin.php`, `tests/Feature/SmokeHalamanTest.php` |
| Masalah | Login sebagai kandidat (kandidat1@test.com) lalu buka `/admin/hasil-tes/1/7` → laporan hasil psikotes peserta lain tampil penuh. Sama untuk `/admin/alat-tes`, `/admin/bank-soal` (kunci jawaban!), `/admin/penjadwalan-tes`, `/admin/aktivitas` |
| Akar | Grup rute tersebut hanya dibungkus `auth`, tanpa middleware `izin:` — padahal kode izin `hasil_tes.lihat` & `soal.lihat` sudah ada dan dipakai menu sidebar (menu tersembunyi, URL tetap terbuka) |
| Fix | `izin:hasil_tes.lihat` di grup hasil-tes; `izin:soal.lihat,kategori_tes.kelola` di alat-tes/bank-soal/penjadwalan; `izin:dashboard.lihat` di aktivitas. `CekIzin` menerima beberapa izin (cukup salah satu, sama dengan aturan sidebar) |
| Verifikasi | Browser: kandidat → `/admin/hasil-tes/1/7` & `/admin/penjadwalan-tes` = 403 "Anda tidak punya akses"; super admin tetap bisa buka hasil sesi 58. Test baru `test_peserta_ditolak_dari_semua_halaman_admin` (semua GET `admin/*` + 3 URL berparameter); `php artisan test` 17/17 |
| Pelajaran | Menyembunyikan menu ≠ mengamankan halaman. Setiap grup rute admin wajib punya middleware izin; test smoke peserta-vs-admin menjaga ini |
| Log Keyword | 403, izin, CekIzin, hasil_tes.lihat, soal.lihat, kandidat buka admin, akses tanpa izin |
| Deploy | `php artisan route:clear` (bila route di-cache) |

---

### Fix #17 — Skoring tidak sesuai patokan "4 ALAT TES.zip": kunci EPPS buatan, IQ IST belum dikonversi, Kraepelin "0" = terlewat, jawaban tersimpan ke soal salah

| Field | Detail |
|---|---|
| Tanggal | 2026-10-16 |
| File | `app/Services/ScoringEngineService.php`, `app/Http/Controllers/PengerjaanTesController.php`, `app/helpers.php`, `routes/console.php` (cmd `psikotes:hitung-ulang`), `database/migrations/2026_10_16_000001_koreksi_skoring_sesuai_patokan.php`, seeder `EppsSoalSeeder`/`EppsSeeder`/`EppsNormaSeeder`/`EppsLevelSeeder`/`ISTSeeder`/`KraepelinLevelSeeder`, `data/norma_epps_full.csv`, view `admin/hasil-tes/{detail,print,pdf}`, `peserta/pengerjaan-soal`, hapus `EppsKonsistensiSoalSeeder` & `EppsSimulasiKonsistensiSeeder`, test `SkoringPatokanTest` |
| Masalah | **EPPS**: 221/225 item dipetakan ke kebutuhan yang salah (soal 1 "menolong teman" dihitung *ach*); skor konsistensi tidak pernah dihitung; kategori 0-10/11-30/31-70/71-90/91-100; soal 7–12 punya 4 opsi (2 asli + "Pilihan A/B" tanpa bobot); kebutuhan skor 0 tidak tersimpan; nama int/suc salah (Introjection/Success). **IST**: dimensi IQ berisi SW total (mis. 132) bukan IQ (148); kunci 18/93/96 salah; 6 kunci GE menyimpang dari "Kunci Soal 4"; 3 sel norma salah ketik & WA usia 51–60 RW 19–20 kosong → SW 0; klasifikasi IQ & kategori subtes beda dari patokan. **Kraepelin**: jawaban "0" (4+6) dihitung terlewat & tidak dihitung salah; pita level kecepatan berlubang (8.5 → tanpa kategori); pembagi = jumlah kolom tersimpan, bukan 50. **PAPI**: interpretasi cetak memakai skala R/K/C/B/T & teks karangan; data radar di print tidak sesuai urutan label. **Simpan jawaban**: 90/90 jawaban PAPI user 18 sesi 21 (dan 11 lain) tersimpan dengan opsi milik soal lain |
| Akar | Kunci EPPS di seeder dibuat mekanis (loop i×j), bukan dari EPPS.xls; `dispatch()` tidak memanggil `scoreConsistency`; seeder konsistensi lama menimpa soal 7–12; tahap "Norma IQ" (SW→IQ) di Sofware IST.xlsx tidak diimplementasikan; query `jawaban_peserta = 0` dianggap kosong; `jawab()` memakai soal dari `current_step` session tanpa memastikan opsi yang dikirim milik soal itu (klik ganda/back/2 tab menggeser langkah) |
| Fix | Kunci EPPS = EPPS.xls (`EppsSoalSeeder::KUNCI`, 15 soal diagonal tak diskor, total 210) + 15 pasangan konsistensi (`duplikat_dari_soal_id`), con dihitung di `dispatch`; kategori persentil ≤3/≤16/≤84/≤96; typo het 544→54. IST: `normaTerdekat()` 2 tahap (JUMLAH per usia → "Norma IQ"), kunci 18=e, 93=24, 96=3 (diselesaikan dari isi soal), `ISTSeeder::KUNCI_GE` sesuai Kunci Soal 4 + variasi ejaan IST_Norma_Usia.xls, typo norma AN/GE diperbaiki, WA 51–60 RW19–20=135; helper `klasifikasi_iq()`/`kategori_subtes_ist()`. Kraepelin: rumus Kraepelin.xls (N=50, kolom kosong y=0), salah = `is_benar=0`, terlampaui = `MAX(baris)-COUNT`. PAPI: `interpretasi_papi()` dari kolom Analisis Papi Kostick.xls. `jawab()` menolak `soal_id`/opsi yang tidak sesuai soal aktif |
| Verifikasi | Skrip Python menghitung ulang semua hasil langsung dari rumus/tabel Excel: EPPS 80/80, IST 30/30, Kraepelin 28/28 cocok; PAPI 167/200 (33 sisanya = 3 sesi user 18 yang jawabannya sudah rusak tersimpan, tidak bisa dipulihkan). Kunci di DB vs Excel: EPPS 0 selisih, PAPI 0 selisih. `psikotes:hitung-ulang`: 172 kolom Kraepelin direkap, 25 hasil dihitung ulang, 0 gagal; berubah EPPS 45/80, PAPI 45/270, KRP 21/28, IST 20/30. `php artisan test` 16/16. Halaman detail/print/pdf dirender tanpa error |
| Pelajaran | Kunci & norma psikotes wajib diambil dari file patokan lalu dicek otomatis (tes `SkoringPatokanTest`), jangan digenerate. Bila sumber patokan saling beda, pilih yang terbukti benar dari isi soal. Server tidak boleh percaya halaman yang dikirim klien sinkron dengan session |
| Log Keyword | EPPS kunci, konsistensi con, persentil, IST IQ, Norma IQ, SW, GE, Kraepelin Panker Janker Hanker Tianker, terlampaui, PAPI interpretasi, opsi soal lain, current_step, hitung-ulang |
| Deploy | Backup DB → `php artisan migrate` → `php artisan psikotes:hitung-ulang` → `php artisan view:clear`. Backup lokal: `storage/app/backup_sebelum_koreksi_skoring_2026-10-16.sql` |

---

### Fix #16 — Portal peserta: sidebar gelap beda sendiri & tidak responsif di HP

| Field | Detail |
|---|---|
| Tanggal | 2026-10-12 |
| File | `layouts/panel.blade.php` (baru), `layouts/admin.blade.php`, `layouts/peserta.blade.php`, `peserta/dashboard.blade.php`, `tests/Feature/SmokeHalamanTest.php` |
| Masalah | (1) Sidebar peserta gelap (CSS kustom ~150 baris) beda dari admin. (2) Di HP sidebar 280px selalu tampil dan memakan layar, tanpa tombol buka/tutup. (3) SweetAlert dimuat dari CDN. (4) 3 kartu statistik dashboard peserta terpotong di 375px ("Total Ditugas…") |
| Akar | Dua layout ditulis terpisah; admin sudah pindah ke shadcn (Fix #8–#11), peserta tidak ikut. Grid `grid-cols-3` tanpa breakpoint |
| Fix | Kerangka bersama `layouts.panel` (sidebar, topbar, notifikasi, flash); `admin`/`peserta` hanya menyusun menu lalu `@extends('layouts.panel')`. Peserta dapat drawer mobile + collapse desktop; SweetAlert CDN diganti `x-ui.notifikasi` (shim `window.Swal` menangani 4 dialog di halaman pengerjaan tes). Mode fokus (halaman tes) tetap tanpa sidebar, topbar menampilkan logo + judul. Grid kartu `grid-cols-1 sm:grid-cols-3` |
| Verifikasi | `php artisan test` 14/14 (tes baru: dashboard/panduan/profil peserta render dengan `sb-item`). Browser: 1440px sidebar identik admin, collapse tersimpan; 375px sidebar tersembunyi, drawer terbuka via tombol, scrollWidth 375 = innerWidth; `Swal.fire(...)` buka dialog "Oke" → `isConfirmed: true`, 0 script SweetAlert; dashboard admin tetap sama (badge Data Terhapus 11) |
| Pelajaran | Layout yang mirip harus berbagi satu kerangka — kalau tidak, satu sisi tertinggal saat redesain |
| Log Keyword | layout peserta, sidebar, panel, mobile, drawer, SweetAlert, Swal shim, modeFokus |
| Deploy | `npm run build && php artisan view:clear` |

---

### Fix #15 — Dashboard admin: status peserta menyesatkan, tombol verifikasi 403 untuk HR Viewer, warna teal sisa

| Field | Detail |
|---|---|
| Tanggal | 2026-10-12 |
| File | `DashboardController.php`, `admin/dashboard.blade.php`, `AppServiceProvider.php`, `resources/js/app.js`, `package.json`, `resources/css/app.css`, 59 view (recolor), `tests/Feature/DashboardAdminTest.php` |
| Masalah | (1) Saat 0 sesi berjalan, dashboard menampilkan "Sedang Mengerjakan 3", "Belum mulai 26 (48%)", deskripsi "sesi tes aktif"; peserta sesi Draft ikut terhitung; grafik (25) ≠ KPI. (2) HR Viewer melihat tombol Setujui/Tolak & "Lihat kandidat lainnya" → klik 403. (3) Kartu "Data Karyawan Tanpa Akun" selalu 0. (4) 674 kode teal `#2C5F6F` di 42+ file tidak ikut tema hijau |
| Akar | (1) Status dihitung hanya dari `waktu_mulai`, tanpa melihat apakah sesinya masih berjalan; filter Draft tidak ada. (2) View tidak cek `pengguna.verifikasi`/`pengguna.lihat`. (3) Sejak Fix #1 akun karyawan dibuat otomatis → konsep usang. (4) Warna di-hardcode per halaman |
| Fix | (1) Status per sesi: berjalan = `status='Aktif' AND tanggal_selesai >= hari ini` → Sedang/Belum mulai; selain itu → **Tidak selesai** (kategori baru); Draft dikecualikan di KPI, grafik, hasil terbaru. (2) Tombol digating izin. (3) Diganti "Karyawan Nonaktif" (akun buatan HR, belum bisa login) + jumlah belum ganti password. (4) Skrip recolor: class `-[#2C5F6F]`→`-primary`, hover gelap→`-primary/90`, header tabel gelap→token `muted`. Juga: Chart.js CDN → npm (chunk lazy 196KB, offline-safe), `puppeteer` (tak terpakai) dihapus, locale Carbon `id` dipindah ke `AppServiceProvider` (global), N+1 kandidat menunggu, kartu tanpa izin bukan link `#` |
| Verifikasi | `DashboardAdminTest`: kode lama 0/2, baru 2/2. Total `php artisan test` 13/13. Data nyata: Selesai 23 · Sedang 0 · Belum 0 · Tidak selesai 16 (dulu 25/3/26), grafik 23 = KPI 23. Recolor 921 penggantian, sisa `#2C5F6F` = 0, smoke semua halaman admin tanpa 5xx |
| Pelajaran | Status "belum/sedang" tidak bermakna tanpa konteks periode sesi. Sembunyikan aksi yang tidak diizinkan, jangan biarkan berakhir 403. Penulisan file via Python di Windows bisa gagal `Errno 22` saat file dikunci server — cek isi file sesudahnya |
| Log Keyword | dashboard, status pengerjaan, tidak selesai, Draft, HR Viewer, pengguna.verifikasi, recolor, #2C5F6F, Chart.js, puppeteer, setLocale |
| Deploy | `npm install && npm run build && php artisan view:clear` |

---

### Fix #14 — Redesain halaman auth (hijau Jhonlin): `php artisan test` mati & pesan validasi register berbahasa Inggris

| Field | Detail |
|---|---|
| Tanggal | 2026-10-12 |
| File | `phpunit.xml`, `app/Http/Requests/RegisterRequest.php`, `resources/views/layouts/auth.blade.php`, `resources/views/auth/*.blade.php`, `components/ui/{input,select,alert,input-password}.blade.php`, `resources/css/app.css`, `admin/dashboard.blade.php` |
| Masalah | (1) `php artisan test` berhenti: `Test directory "tests/Unit" not found`. (2) Register NIK salah → "The nik KTP field must be 16 digits." (Inggris), pesan lain diawali huruf kecil |
| Akar | (1) **Regresi Fix #13**: `tests/Unit` dihapus tapi testsuite `Unit` di `phpunit.xml` tidak ikut dihapus. (2) `RegisterRequest::messages()` tidak punya terjemahan `digits/integer/exists/date` (APP_LOCALE=en) dan memakai `:attribute`, bukan `:Attribute` |
| Fix | (1) Hapus testsuite `Unit`. (2) Tambah 4 pesan + pakai `:Attribute`. Sekaligus: `--primary` shadcn → hijau Jhonlin `#00843D` (logo `#00A651` digelapkan, kontras putih 4.8:1 AA); 5 halaman auth ditulis ulang pakai `x-ui.*`; error field tampil inline (`aria-invalid`); grafik dashboard ambil warna dari `--primary` |
| Verifikasi | `php artisan test` 11/11 lulus. Browser 1440px & 375px: 5 halaman auth 200, tanpa scroll horizontal (scrollWidth 375 = innerWidth); submit register invalid → 8 pesan Indonesia, baris grid tetap sejajar (`items-start`); toggle password jalan; login admin akun uji → dashboard hijau |
| Pelajaran | Saat menghapus folder test, cek `phpunit.xml`. Atribut Alpine `:type` di tag `<x-ui.*>` dievaluasi Blade sebagai PHP — pakai `x-bind:type` |
| Log Keyword | phpunit, tests/Unit, digits, :Attribute, auth, login, register, hijau, primary |
| Deploy | `npm run build && php artisan view:clear` |

---

### Fix #13 — Audit kebersihan: seeder rusak, kolom redundan kandidat, kode & relasi mati

| Field | Detail |
|---|---|
| Tanggal | 2026-10-12 |
| File | `database/seeders/DummyDataSeeder.php`, `app/Models/DataKaryawan.php`, `app/Models/ProfilKandidat.php`, `DataKandidatController.php`, `HasilTesController.php`, `admin/data-kandidat/index.blade.php`, 8 model (relasi mati), `AlatTesController.php`, `DashboardController.php`, `PengerjaanTesController.php`, migration `2026_10_12_000001_bersihkan_kolom_dan_tabel_tidak_terpakai.php`, `tests/Feature/SmokeHalamanTest.php`, `tests/Feature/SeederCekTest.php` |
| Masalah | (1) `php artisan db:seed` gagal: `Unknown column 'nama_karyawan' in 'field list'`. (2) `profil_kandidat.departemen` (string nama) NULL untuk 9 dari 17 kandidat (semua yang daftar sendiri) → modal Ubah kandidat tidak memilih departemen; basi bila departemen di-rename. (3) Banyak kode tak terpakai |
| Akar | (1) Fix #1 memindahkan nama/departemen/jabatan ke `users`/FK, tapi `DummyDataSeeder` tetap menulis kolom lama; commit e9a6c32 malah menambah kolom hantu itu ke `$fillable` sehingga error pindah ke SQL. (2) Departemen disimpan dua kali (string + `posisi.departemen_id`), hanya alur admin yang mengisi string. (3) Sisa refactor |
| Fix | (1) Seeder buat karyawan seperti alur HR (`users` + `data_karyawan.user_id`, login via `id_karyawan`); `$fillable` dibersihkan. (2) Departemen kandidat diturunkan dari `profilKandidat.posisi.departemen`; kolom di-drop via migration. (3) Hapus method mati `AlatTesController::restore` (tanpa route; restore lewat Data Terhapus), `DashboardController::mulaiTes`, `PengerjaanTesController::getSesiPeserta`, 21 relasi Eloquent tak dipakai; drop tabel kosong `interpretasi_teks`, `standar_kompetensi_posisi` |
| Verifikasi | `php artisan test`: 12/12 lulus (baseline 10/10). `SeederCekTest` tanpa fix seeder 1/2, dengan fix 2/2 (dalam transaksi, DB asli tidak berubah — dicek 0 baris sisa). Smoke semua route GET `admin/*` tanpa 5xx; `php artisan view:cache` sukses. Relasi semua model divalidasi terhadap skema DB (kolom FK/pivot ada) |
| Pelajaran | Setelah ubah skema, jalankan `migrate:fresh --seed` — seeder ikut rusak diam-diam. Jangan tambah kolom ke `$fillable` untuk membungkam error. Cek pemakaian relasi lewat nama relasi (`with('x.y')`), bukan hanya nama kelas: `bidang_laporan` tampak tak terpakai padahal dipakai psikogram |
| Log Keyword | seeder, nama_karyawan, fillable, profil_kandidat.departemen, redundan, relasi mati, dead code |
| Deploy | `php artisan migrate` (drop kolom `profil_kandidat.departemen` + 2 tabel kosong) |

---

### Fix #12 — Login super admin membuka halaman peserta: precedence OR di query login peserta

| Field | Detail |
|---|---|
| Tanggal | 2026-10-11 |
| File | `app/Http/Controllers/AutentikasiController.php`, `tests/Feature/LoginPortalTest.php` (baru) |
| Masalah | Super admin login lewat `/login` (portal peserta) berhasil masuk dan diarahkan ke `/peserta/dashboard` |
| Akar | (1) `loginPeserta`: `where(email)->orWhere(id_karyawan)->whereIn(tipe_akun)` jadi SQL `email = ? OR (id_karyawan = ? AND tipe_akun IN …)` → filter tipe akun tidak berlaku untuk pencocokan email, akun `custom` (admin) lolos. (2) `loginAdmin`: `redirect()->intended()` memakai `url.intended` sisa akses `/peserta/...` sebelum login → admin dibuang ke halaman peserta |
| Fix | (1) Bungkus email/id_karyawan dalam closure `where(fn ($q) => …)`. (2) Buang `url.intended` sebelum redirect admin bila path bukan `/admin` |
| Verifikasi | `php artisan test --filter=LoginPortalTest`: tanpa fix 0/2 lulus (tidak ada error session; redirect `/peserta/dashboard`), dengan fix 2/2 lulus. Tes pakai `DatabaseTransactions` (password super admin di-rollback) |
| Pelajaran | Kombinasi `orWhere` + filter lain WAJIB dibungkus closure. `intended()` lintas portal harus difilter per prefix |
| Log Keyword | login, super admin, peserta, orWhere, precedence, intended, tipe_akun |
| Deploy | Tidak perlu build; cukup deploy file PHP |

---

### Fix #11 — Dashboard/notifikasi shadcn: konten keluar kartu & tombol Batal nyangkut

| Field | Detail |
|---|---|
| Tanggal | 2026-10-07 |
| File | `resources/views/admin/dashboard.blade.php`, `resources/views/components/ui/notifikasi.blade.php` (branch `ui-shadcn`) |
| Masalah | (1) Baris "Peringatan Integritas" melebar keluar kartu di desktop; di layar 390px seluruh halaman scroll horizontal (scrollWidth 551 > 390). (2) Dialog pemberitahuan (tanpa batal) yang dibuka tepat setelah dialog konfirmasi masih menampilkan tombol "Batal" |
| Akar | (1) Container `grid` tanpa `grid-cols-*` → track `auto` ikut lebar konten `truncate`/tabel `whitespace-nowrap`. (2) `x-show` pada tombol tidak sempat diterapkan saat dialog ditutup & dibuka di tick yang sama |
| Fix | (1) List → `flex flex-col`; grid responsif → `grid grid-cols-1 … xl:grid-cols-3` (minmax(0,1fr)). (2) Ganti `x-show` → `:hidden` (preflight Tailwind v4 `[hidden]{display:none!important}`) |
| Verifikasi | 0 elemen melewati batas kartu di 1440px; main 390/390 di mobile, tabel scroll di dalam kartu; urutan konfirmasi→info→konfirmasi: tombol `[Batal, Ya, Hapus]` → `[Mengerti]` → `[Batal, Ya]`; 18 halaman admin GET + 6 halaman detail render 200 di layout baru |
| Pelajaran | Setiap `grid` yang anaknya berisi teks panjang/tabel wajib `grid-cols-1` (atau flex-col). Untuk tampil/sembunyi yang dibuka-tutup cepat, pakai `:hidden` |
| Log Keyword | overflow, grid-cols-1, truncate, x-show, Batal, konfirmasi |
| Deploy | `npm run build && php artisan view:clear` |

---

### Fix #10 — Label grafik dashboard berbahasa Inggris

| Field | Detail |
|---|---|
| Tanggal | 2026-10-06 |
| File | `app/Http/Controllers/DashboardController.php` |
| Masalah | Sumbu grafik "Pendaftaran 7 Hari" tampil "Wed, 30 Sep … Tue, 06 Oct", padahal tanggal header sudah "Selasa, 6 Oktober 2026" |
| Akar | `Carbon::setLocale('id')` dipanggil setelah loop label (`translatedFormat('D, d M')`); `APP_LOCALE=en` jadi label memakai locale default |
| Fix | Pindahkan `Carbon::setLocale('id')` ke sebelum loop label |
| Verifikasi | Render /admin/dashboard: labels `["Rab, 30 Sep",…,"Sel, 06 Okt"]`, header tetap "Selamat malam, Super Admin" + tanggal Indonesia |
| Pelajaran | `setLocale` di tengah method hanya berlaku untuk baris sesudahnya — taruh di awal |
| Log Keyword | `translatedFormat`, `setLocale`, label grafik |
| Deploy | — |

---

### Fix #9 — Komponen UI shadcn: tombol Edit mati & override class tidak berlaku

| Field | Detail |
|---|---|
| Tanggal | 2026-10-06 |
| File | `resources/views/admin/alat-tes/index.blade.php`, `resources/views/components/ui/*` (branch `ui-shadcn`) |
| Masalah | (1) Klik Edit di tabel Alat Tes tidak membuka dialog. (2) `class="w-36"` / `whitespace-normal` yang dikirim ke `<x-ui.input>` / `<x-ui.td>` tidak berpengaruh → input tetap lebar penuh, tabel scroll horizontal (scrollWidth 1367 > 1110) |
| Akar | (1) `@js(...)` di dalam atribut komponen Blade (`<x-ui.button @click="...@js(..)">`) **tidak dikompilasi** — terkirim mentah ke browser → JS error. (2) `$attributes->class()` hanya menggabung class; `w-full` bawaan vs `w-36` → yang menang ditentukan urutan CSS, bukan urutan atribut |
| Fix | (1) Di atribut komponen pakai `{{ Js::from($x) }}`; `@js` hanya boleh di elemen HTML biasa. (2) Override class bawaan komponen pakai suffix important Tailwind v4: `w-36!`, `whitespace-normal!` |
| Verifikasi | Dialog Edit terbuka & terisi (kode IST, format Mixed, durasi 90, action `/admin/alat-tes/5`); tabel muat tanpa scroll di 1280px; Escape menutup dialog |
| Pelajaran | Saat migrasi halaman ke `<x-ui.*>`: grep `@js` di dalam tag `<x-` dan pakai `!` untuk menimpa class bawaan komponen |
| Log Keyword | `@js`, `x-ui`, Js::from, class override, `!` |
| Deploy | `npm run build && php artisan view:clear` |

---

### Fix #8 — Rollback migrasi admin Filament → kembali ke Tailwind

| Field | Detail |
|---|---|
| Tanggal | 2026-10-06 |
| File | Semua perubahan sejak commit `f96adf8` (app/Filament, composer.json/lock, routes/web.php, User.php, views filament, dll.) |
| Masalah | Migrasi panel admin ke Filament v3 memunculkan banyak regresi (Kelola Dimensi level kosong, Alpine tidak jalan, redirect ke `/livewire/update` 405, layout grid tidak ter-compile, login admin nonaktif lolos) dan UI tidak sesuai sistem lama |
| Akar | Fitur admin lama (Alpine + Blade custom) tidak bisa dipetakan 1:1 ke komponen Filament; tiap halaman custom perlu ditulis ulang |
| Fix | `git stash push -u` (stash: "backup: migrasi Filament") → working tree kembali ke `f96adf8`; `composer install` (vendor/filament terhapus); `.env` APP_LOCALE=en; `optimize:clear` |
| Verifikasi | `vendor/filament` tidak ada; 80 route `admin.*` kembali; `/login` 200, `/admin/login` 200 ("Login Admin"), halaman admin tanpa sesi → 302 ke `/login` |
| Pelajaran | Migrasi UI besar dikerjakan di branch terpisah dan di-commit bertahap, bukan langsung di `main` tanpa commit |
| Log Keyword | Filament, rollback, stash |
| Deploy | `composer install && php artisan optimize:clear`. Pulihkan Filament: `git stash apply stash@{0}` lalu `composer install` |

---

### Fix #7 — Randomisasi opsi jawaban A-E dihapus, hanya urutan soal yang diacak

| Field | Detail |
|---|---|
| Tanggal | 2026-09-02 |
| File | `PengerjaanTesController.php` |
| Masalah | Opsi jawaban A-E ikut diacak per peserta, padahal soal standar psikotes memiliki kunci jawaban tetap per posisi opsi |
| Akar | `getOrCreateOpsiOrder()` + blok shuffle opsi salah diimplementasikan dari awal |
| Fix | Hapus method `getOrCreateOpsiOrder()` dan seluruh blok randomisasi opsi; urutan soal tetap diacak |
| Verifikasi | Soal ditampilkan A-E sesuai urutan DB, urutan soal antar peserta berbeda |
| Pelajaran | Randomisasi soal ≠ randomisasi opsi; untuk tes psikologi terstandar, posisi opsi tidak boleh berubah |

---

### Fix #6 — Timer hafalan-ME reset ke 3:00 saat refresh halaman

| Field | Detail |
|---|---|
| Tanggal | 2026-09-02 |
| File | `resources/views/peserta/hafalan-me.blade.php` |
| Masalah | Timer selalu mulai dari 3:00 saat peserta refresh, seolah waktu hafalan belum berjalan |
| Akar | Timer hanya memakai `DURASI * 1000` setTimeout tanpa menyimpan kapan mulai; setiap load halaman dianggap fresh start |
| Fix | Simpan timestamp mulai ke `sessionStorage` dengan key `hafalan_me_start_{sesiId}`; sisa waktu dihitung dari `Date.now() - startTs`; jika waktu sudah habis saat load, langsung submit |
| Verifikasi | Refresh saat timer 1:30 → halaman reload, timer lanjut dari ~1:30 |
| Pelajaran | Timer berbasis `setTimeout` tidak survive reload; selalu pakai timestamp epoch + `sessionStorage` untuk timer yang harus persist |

---

### Fix #5 — Tombol "Lanjut" hafalan-ME tidak aktif + error 405 saat timer habis

| Field | Detail |
|---|---|
| Tanggal | 2026-09-02 |
| File | `resources/views/peserta/hafalan-me.blade.php`, `resources/views/peserta/pengerjaan-soal.blade.php` |
| Masalah | (1) Timer menunjukkan 0:00 tapi tombol "Lanjut ke Soal" tetap disabled dan tidak bisa diklik. (2) Setelah timer habis muncul error 405 Method Not Allowed |
| Akar | (1) `form.submit()` tidak memicu event `submit` → `_monitor_tes` AJAX handler tidak intercept → browser submit native → halaman navigasi keluar fullscreen. `setTimeout` untuk enable tombol terpicu bersamaan dengan timer habis sehingga racing condition. (2) `swapContent` di `navigatePost` tidak ada guard `!res.ok`; saat server return non-redirect (misal CSRF 419), `window.location.href` di-set ke POST URL yang sama → browser GET ke URL POST → 405 |
| Fix | Ganti `form.submit()` → `form.requestSubmit()` agar event submit terpicu dan `_monitor_tes` bisa intercept. Tambah guard `if (!res.ok) { window.location.reload(); return; }` di `navigatePost`. Tambah `data-panduan-form` ke form hafalan-ME agar `swapContent` mengenalinya sebagai panduan page |
| Verifikasi | Timer habis → form submit via AJAX → body swap tanpa keluar fullscreen. Tombol enable setelah waktu habis |
| Pelajaran | `form.submit()` dan `form.requestSubmit()` berbeda: yang pertama bypass event listener. Selalu pakai `requestSubmit()` jika ada handler di event `submit` |

---

### Fix #4 — Fullscreen keluar saat transisi subtes 8→9 (IST hafalan-ME)

| Field | Detail |
|---|---|
| Tanggal | 2026-09-02 |
| File | `resources/views/peserta/hafalan-me.blade.php`, `resources/views/peserta/pengerjaan-soal.blade.php` |
| Masalah | Berpindah dari subtes 8 (WU) ke subtes 9 (ME) menyebabkan browser keluar dari fullscreen |
| Akar | `swapContent` mendeteksi "panduan page" via atribut `data-panduan-form` pada form. `hafalan-me.blade.php` tidak memiliki atribut ini, sehingga `swapContent` tidak AJAX-swap melainkan navigasi biasa (`window.location.href`) yang me-reload halaman dan mengakhiri sesi fullscreen |
| Fix | Tambahkan `data-panduan-form` ke `<form id="form-lanjut">` di `hafalan-me.blade.php` |
| Verifikasi | Transisi WU → ME tetap dalam fullscreen; body swap via AJAX berjalan normal |
| Pelajaran | Setiap halaman interstitial (panduan/hafalan) yang diakses via AJAX swap harus memiliki `data-panduan-form` pada form submit-nya |

---

### Fix #3 — Sisa referensi `profilKaryawan` setelah refactor: 500 error di Hasil Tes & Pengerjaan Tes

| Field | Detail |
|---|---|
| Tanggal | 2026-08-29 |
| File | `HasilTesController.php`, `PengerjaanTesController.php`, `DummyHasilTesSeeder.php` |
| Masalah | `RelationNotFoundException: profilKaryawan` saat buka halaman Hasil Tes dan saat peserta mengerjakan tes IST |
| Akar | Relasi `profilKaryawan` (ke tabel `profil_karyawan`) sudah dihapus di Fix #1, tapi tiga file tidak ikut diupdate |
| Fix | Ganti semua `->profilKaryawan` → `->dataKaryawan`, update eager-load di HasilTesController |
| Verifikasi | Halaman `/admin/hasil-tes` terbuka, departemen & posisi peserta tampil benar |
| Pelajaran | Setelah hapus relasi Eloquent, wajib scan seluruh codebase (`grep profilKaryawan`) — jangan hanya update file yang sudah diketahui |
| Log Keyword | `RelationNotFoundException`, `profilKaryawan` |

---

### Fix #2 — Refactor `posisi_dilamar` varchar → FK `posisi_id` di profil_kandidat

| Field | Detail |
|---|---|
| Tanggal | 2026-08-29 |
| File | Migration, `ProfilKandidat.php`, semua view data-kandidat, `DataKandidatController`, `AutentikasiController`, `HasilTesController`, `DummyDataSeeder` |
| Masalah | Posisi kandidat disimpan sebagai teks (`posisi_dilamar = "Staff Keuangan"`), tidak konsisten dengan tabel `posisi` |
| Akar | Desain awal pakai string, bukan FK — rentan inkonsistensi kalau nama posisi berubah |
| Fix | Migration: tambah `posisi_id` FK, copy data via JOIN, hapus `posisi_dilamar`. Update semua controller & view untuk pakai relasi `posisi()` |
| Verifikasi | Filter posisi kandidat by ID bekerja, modal ubah auto-select posisi yang benar, display via `->posisi->nama_posisi` OK |
| Pelajaran | Hindari simpan nama entitas sebagai string kalau ada tabel master-nya — pakai FK sejak awal |
| Log Keyword | `posisi_dilamar`, `posisi_id` |

---

### Fix #1 — Refactor Double Database Karyawan: Hapus profil_karyawan, gabung Data + Akun Karyawan

| Field | Detail |
|---|---|
| **Tanggal** | 2026-08-29 |
| **Files** | migration `2026_08_29_000001_refactor_karyawan_schema.php`, `User.php`, `DataKaryawan.php`, `DataKaryawanController.php`, `AutentikasiController.php`, `ProfilController.php`, `DataTerhapusController.php`, `DataKaryawanImport.php`, `SimpanDataKaryawanRequest.php`, `PerbaruiDataKaryawanRequest.php`, `LoginPesertaRequest.php`, `PaksaGantiPassword.php` (new), `bootstrap/app.php`, `routes/web.php`, views: `admin/akun-karyawan/index.blade.php`, `profil/index.blade.php`, `auth/login.blade.php`, `admin/dashboard.blade.php`, `layouts/admin.blade.php` |
| **Masalah** | Pembimbing menemukan double database: `profil_karyawan` duplikasi data dari `data_karyawan`. Plus `data_karyawan` punya kolom string lama (departemen, jabatan) sekaligus FK baru (departemen_id, posisi_id). Menu "Data Karyawan" dan "Akun Karyawan" terpisah padahal satu entitas. |
| **Akar** | Arsitektur dua tahap (HR input data dulu, lalu karyawan daftar sendiri) menyebabkan profil_karyawan dibuat sebagai jembatan, padahal data_karyawan sudah ada. |
| **Fix** | Drop `profil_karyawan`. Tambah `user_id` FK ke `data_karyawan`. Tambah `id_karyawan` (format: tahun+urut, contoh 2026001) dan `must_change_password` ke `users`. Email jadi nullable. Login karyawan pakai `id_karyawan` bukan email. Auto-create user saat HR tambah karyawan. Hapus menu "Data Karyawan" di sidebar, gabung ke "Akun Karyawan". Password default = id_karyawan, wajib ganti saat login pertama. |
| **Verifikasi** | Migration berhasil (3 detik). `php artisan tinker` render view OK. Halaman `/admin/akun-karyawan` tampil dengan tabel ID Karyawan, NIK, nama, departemen/posisi, status. |
| **Pelajaran** | `orderByHas()` tidak ada di Laravel 13 — pakai subquery `orderBy(Model::select(...)->whereColumn(...)->limit(1))`. `tanggal_lahir` perlu cast `'date'` di model agar bisa `->format()`. Route lama yang direferensi di view lain (dashboard, sidebar) harus dicek setelah route group dihapus. |
| **Log Keyword** | `double database`, `profil_karyawan`, `id_karyawan`, `must_change_password`, `orderByHas` |
| **Deploy** | Local only, belum push |

---

### Fix #2 — Scoring IST salah: berbasis pendidikan, kunci jawaban keliru, GE tidak 0/1/2, norma tidak per usia

| Field | Detail |
|---|---|
| Tanggal | 2026-08-20 |
| File | `database/seeders/ISTSeeder.php`, `app/Services/ScoringEngineService.php`, `app/Http/Controllers/PengerjaanTesController.php`, `app/Models/ProfilKaryawan.php`, `app/Models/ProfilKandidat.php`, `database/migrations/2026_08_20_100000_add_tanggal_lahir_to_profil_tables.php` |
| Masalah | IST menggunakan norma berbasis pendidikan (SLTP/SLTA/SARJ) bukan usia. Kunci jawaban salah di 21+ soal. GE tidak menggunakan scoring 0/1/2 + NILAI KONVERSI GE. FA/WU tidak punya kunci jawaban. |
| Akar | File Excel referensi baru ditemukan dengan norma per usia (USIA_21_25 s.d. USIA_51_60) dan kunci jawaban yang berbeda dari implementasi lama. |
| Fix | (1) Migration tambah `tanggal_lahir` ke profil_karyawan dan profil_kandidat. (2) Norma seeder diganti sepenuhnya dengan 6 kelompok usia × 9 subtes + JUMLAH. (3) Kunci jawaban 21 soal diperbaiki dari Kunci Soal 1-3,7-9. (4) GE soal 61-76 diganti ke `isian_teks` dengan kunci JSON `{"2":[...],"1":[...]}`. (5) FA (117-136) dan WU (137-156) kunci jawaban ditambahkan. (6) `scoreIST` diperbarui: GE scoring 0/1/2 + `convertGeRawToEquivalent()`, IQ lookup langsung per usia. (7) `PengerjaanTesController` hitung usia dari `tanggal_lahir`, mapping ke kelompok segmen. |
| Verifikasi | `php artisan db:seed --class=ISTSeeder` sukses. Tinker check: soal 15=c, 91=120, 157=d, GE 61 tipe=isian_teks, JUMLAH norma USIA_21_25 SW=132. Norma records: 1240. |
| Pelajaran | IST norma berbasis usia, bukan pendidikan. GE subtes perlu scoring khusus 0/1/2 dengan NILAI KONVERSI GE (raw 0-32 → equivalent 1-20) sebelum lookup norma. |
| Log Keyword | IST, norma, usia, GE scoring, kunci jawaban |

---

### Fix #1 — Status "Belum Terpakai" tidak sinkron setelah restore akun karyawan

| Field | Detail |
|---|---|
| **Tanggal** | 2026-08-18 |
| **File** | `app/Http/Controllers/Admin/DataTerhapusController.php`, `app/Http/Controllers/Admin/PenggunaController.php` |
| **Gejala** | NIK yang sudah punya akun di Akun Karyawan tetap tampil "Belum Terpakai" di Data Karyawan |
| **Akar** | `DataTerhapusController::pulihkan()` hanya memanggil `$item->restore()` pada User, tanpa mengembalikan `DataKaryawan.status` ke `sudah_terpakai`. Status di-reset ke `belum_terpakai` saat hapus akun, tapi tidak dikembalikan saat restore. Bug sekunder: `PenggunaController::simpan()` tidak menyertakan `data_karyawan_id` saat `ProfilKaryawan::create()`. |
| **Fix** | Setelah restore karyawan, query ProfilKaryawan via user_id lalu update DataKaryawan.status ke sudah_terpakai via nik_karyawan. Tambah data_karyawan_id di ProfilKaryawan::create() pada admin flow. |
| **Verifikasi** | PENDING — perlu cek alur: buat akun → hapus akun → restore dari Data Terhapus → cek status di Data Karyawan |
| **Pelajaran** | Setiap operasi restore harus mempertimbangkan side-effect dari operasi hapus. Hapus akun mereset status, restore harus mengembalikannya. |
| **Log Keyword** | status belum_terpakai, restore karyawan, data_karyawan_id null |
