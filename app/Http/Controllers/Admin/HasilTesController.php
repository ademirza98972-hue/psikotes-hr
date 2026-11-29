<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SimpanCatatanHasilTesRequest;
use App\Models\DimensiAlatTes;
use App\Models\HasilKolomGrid;
use App\Models\HasilSkorPeserta;
use App\Models\PesertaSesiTes;
use App\Models\SesiTes;
use App\Models\User;
use App\Services\FormatHasilEppsService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HasilTesController extends Controller
{
    public function index(Request $request): View
    {
        $tab = $request->query('tab') === 'peserta' ? 'peserta' : 'sesi';
        $cari = trim((string) $request->query('cari', ''));
        $relasiPeserta = ['user.dataKaryawan.departemen', 'user.dataKaryawan.posisi', 'user.profilKandidat.posisi.departemen', 'alatTes'];

        $daftarSesi = SesiTes::withCount([
            'pesertaSesiTesRecords as peserta_count',
            'pesertaSesiTesRecords as selesai_count' => fn ($q) => $q->where('status_pengerjaan', 'Selesai'),
        ])->orderByDesc('tanggal_mulai')->get();

        $sesi = null;
        $peserta = collect();
        $perPeserta = collect();

        if ($tab === 'sesi') {
            // Bawaan: sesi terbaru yang sudah punya peserta selesai
            $sesi = $daftarSesi->firstWhere('id', $request->integer('sesi'))
                ?? $daftarSesi->firstWhere('selesai_count', '>', 0)
                ?? $daftarSesi->first();
            $sesi?->load(['departemen', 'alatTes']);
            $peserta = $sesi
                ? PesertaSesiTes::where('sesi_tes_id', $sesi->id)
                    ->with($relasiPeserta)
                    ->withCount(['logAktivitas as log_mencurigakan_count' => fn ($q) => $q->where('mencurigakan', true)])
                    ->get()
                    ->filter(fn ($p) => $p->user)
                    ->sortBy(fn ($p) => ($p->status_pengerjaan === 'Selesai' ? '0' : '1') . $p->user->name)
                    ->values()
                : collect();
        } else {
            $perPeserta = PesertaSesiTes::with(array_merge($relasiPeserta, ['sesiTes']))
                ->whereHas('sesiTes')
                ->whereHas('user', fn ($q) => $q->when($cari !== '', fn ($q) => $q->where(fn ($q) => $q
                    ->where('name', 'like', "%{$cari}%")->orWhere('email', 'like', "%{$cari}%"))))
                ->get()
                ->groupBy('user_id')
                ->map(fn ($baris) => ['user' => $baris->first()->user, 'sesi' => $baris->sortByDesc(fn ($p) => $p->sesiTes->tanggal_mulai)->values()])
                ->sortBy(fn ($x) => $x['user']->name)
                ->values();
        }

        return view('admin.hasil-tes.index', compact('tab', 'cari', 'daftarSesi', 'sesi', 'peserta', 'perPeserta'));
    }

    /** [departemen, posisi]: karyawan dari data karyawan, kandidat dari posisi yang dilamar. */
    public static function jabatan(User $user): array
    {
        $dk = $user->dataKaryawan;

        return [
            $dk?->departemen?->nama_departemen ?? $user->profilKandidat?->posisi?->departemen?->nama_departemen,
            $dk?->posisi?->nama_posisi ?? $user->profilKandidat?->posisi?->nama_posisi,
        ];
    }

    private function buildHasilTesData(int $sesiId, int $pesertaId): array
    {
        $sesi = SesiTes::with('departemen')->findOrFail($sesiId);
        $user = \App\Models\User::findOrFail($pesertaId);

        $pesertaSesi = PesertaSesiTes::where('user_id', $pesertaId)
            ->where('sesi_tes_id', $sesiId)
            ->firstOrFail();

        $currentUser = auth()->user();
        $bisaLihatSensitif = $currentUser->hasIzin('hasil_tes.lihat_sensitif');
        // Posisi dilamar (kandidat) / posisi karyawan; departemen mengikuti posisi
        $posisi = $user->profilKandidat?->posisi ?? $user->dataKaryawan?->posisi;

        $hasilTes = [
            'nama_peserta'       => $user->name,
            'no_peserta'         => 'HT-' . $sesiId . '-' . str_pad((string) $pesertaId, 3, '0', STR_PAD_LEFT),
            'jenis_peserta'      => ucfirst($user->tipe_akun ?? '—'),
            'departemen'         => $posisi?->departemen?->nama_departemen
                                    ?? $user->dataKaryawan?->departemen?->nama_departemen ?? '—',
            'posisi'             => $posisi?->nama_posisi ?? '—',
            'tujuan_tes'         => $user->tipe_akun === 'karyawan' ? 'Asesmen Karyawan' : 'Seleksi Karyawan Baru',
            'pemeriksa'          => $currentUser->name,
            'tanggal_cetak'      => now()->toDateString(),
            'tanggal_pengerjaan' => $pesertaSesi?->tanggal_pengerjaan,
            'catatan_hr'         => $pesertaSesi?->catatan_hr,
            'rekomendasi_hr'     => $pesertaSesi?->rekomendasi_hr,
            'pendidikan'         => daftar_pendidikan()[$user->dataKaryawan?->pendidikan_terakhir ?? $user->profilKandidat?->pendidikan_terakhir ?? ''] ?? null,
            'usia'               => ($lahir = $user->dataKaryawan?->tanggal_lahir ?? $user->profilKandidat?->tanggal_lahir)
                ? (int) \Carbon\Carbon::parse($lahir)->diffInYears($pesertaSesi?->tanggal_pengerjaan ?? now()) : null,
            'status_pengerjaan'  => $pesertaSesi->status_pengerjaan,
            'peserta_id'         => $pesertaId,
            'hasil_alat_tes'     => [],
        ];

        $hasilSkor = HasilSkorPeserta::where('user_id', $pesertaId)
            ->where('sesi_tes_id', $sesiId)
            ->with(['dimensi.alatTes', 'alatTes', 'level'])
            ->get();

        $grouped = $hasilSkor->groupBy(fn($h) =>
            $h->alatTes?->id ?? $h->dimensi?->alatTes?->id
        );

        $hasilAlatTes = [];
        foreach ($grouped as $alatTesId => $skorList) {
            $firstRow = $skorList->first();
            $alatTes = $firstRow->alatTes ?? $firstRow->dimensi?->alatTes;
            if (!$alatTes) continue;

            $skorRingkas = $skorList->map(fn($h) => [
                'dimensi'        => ($h->dimensi?->kode_dimensi ?? '') . ' - ' . ($h->dimensi?->nama_dimensi ?? '—'),
                'skor_mentah'    => $h->skor_mentah,
                'skor_skala'     => $h->skor_akhir,
                'skor_persentil' => $h->skor_akhir,
                'kategori'       => $h->level?->label ?? '—',
            ])->values()->all();

            $hasilAlatTes[] = [
                'nama_alat_tes'            => $alatTes->nama,
                'kode'                     => $alatTes->kode,
                'format_dasar'             => $alatTes->format_dasar,
                'durasi_pengerjaan_aktual' => '—',
                'skor_ringkas'             => $skorRingkas,
                // Kelompok norma yang dipakai saat skoring (IST: usia; EPPS: usia + jenis kelamin; Kraepelin: pendidikan)
                'kelompok_norma'           => $alatTes->kode === 'IST' || in_array($alatTes->pola_skoring, ['grid', 'forced_choice'], true)
                    ? app(\App\Services\ScoringEngineService::class)->kelompokSegmen(
                        $user, $alatTes, $pesertaSesi?->tanggal_pengerjaan ? \Carbon\Carbon::parse($pesertaSesi->tanggal_pengerjaan) : null)
                    : null,
                'catatan_norma'            => $alatTes->pola_skoring === 'grid'
                    && ! isset(daftar_pendidikan()[$user->dataKaryawan?->pendidikan_terakhir ?? $user->profilKandidat?->pendidikan_terakhir ?? ''])
                    ? 'Pendidikan peserta belum diisi atau belum dipilih dari daftar, dipakai norma Sarjana (bawaan). Lengkapi data peserta lalu hitung ulang.'
                    : null,
            ];

            if ($alatTes->format_dasar === 'Grid') {
                $lastIndex = count($hasilAlatTes) - 1;
                $gridRows = HasilKolomGrid::where('user_id', $pesertaId)
                    ->where('sesi_tes_id', $sesiId)
                    ->where('alat_tes_id', $alatTesId)
                    ->selectRaw('
                        COALESCE(SUM(jumlah_benar),0) as total_benar,
                        COALESCE(SUM(jumlah_salah),0) as total_salah,
                        COALESCE(SUM(jumlah_kelewat),0) as total_kelewat,
                        COUNT(kolom_ke) as total_kolom
                    ')->first();
                $gridExtra = $this->buildGridExtra($pesertaId, $sesiId, $alatTesId);
                $hasilAlatTes[$lastIndex]['grid_ringkasan'] = $gridRows ?? null;
                $hasilAlatTes[$lastIndex]['grid_chart']       = $gridExtra['chart'];
                $hasilAlatTes[$lastIndex]['grid_hanker']      = $gridExtra['hanker'];
                $hasilAlatTes[$lastIndex]['grid_titikTertinggi'] = $gridExtra['titikTertinggi'];
                $hasilAlatTes[$lastIndex]['grid_titikTerendah']  = $gridExtra['titikTerendah'];
                $hasilAlatTes[$lastIndex]['grid_range']       = $gridExtra['range'];
            }
        }

        $hasilTes['hasil_alat_tes'] = $hasilAlatTes;
        $psikogram = $this->hitungPsikogram($hasilTes['hasil_alat_tes']);
        $hasilTes['ringkasan'] = $this->susunRingkasan($hasilTes['hasil_alat_tes']);

        $logMencurigakan = $pesertaSesi
            ? \App\Models\LogAktivitasTes::where('peserta_sesi_tes_id', $pesertaSesi->id)
                ->where('mencurigakan', true)
                ->orderBy('created_at')
                ->get()
            : collect();

        return compact('sesi', 'user', 'hasilTes', 'psikogram', 'bisaLihatSensitif', 'logMencurigakan');
    }

    public function detail(int $sesiId, int $pesertaId): View
    {
        extract($this->buildHasilTesData($sesiId, $pesertaId));

        return view('admin.hasil-tes.detail', compact(
            'hasilTes', 'sesi', 'user', 'psikogram', 'bisaLihatSensitif', 'logMencurigakan'
        ));
    }

    public function exportPdf(int $sesiId, int $pesertaId): \Symfony\Component\HttpFoundation\Response
    {
        extract($this->buildHasilTesData($sesiId, $pesertaId));

        $pdf = Pdf::loadView('admin.hasil-tes.pdf', compact(
            'hasilTes', 'sesi', 'psikogram', 'bisaLihatSensitif'
        ));
        $pdf->setPaper('A4', 'portrait');
        $dompdf = $pdf->getDomPDF();
        $dompdf->set_option('defaultFont', 'DejaVu Sans');
        $dompdf->set_option('isRemoteEnabled', true);
        $dompdf->set_option('chroot', public_path());

        $namaFile = 'psikogram-' . str_replace(' ', '-', strtolower($user->name))
            . '-' . $sesiId . '.pdf';

        return $pdf->download($namaFile);
    }

    public function printView(int $sesiId, int $pesertaId): View
    {
        extract($this->buildHasilTesData($sesiId, $pesertaId));

        return view('admin.hasil-tes.print', compact(
            'hasilTes', 'sesi', 'psikogram', 'bisaLihatSensitif'
        ));
    }

    /**
     * Data grafik & rekap Kraepelin, sama dengan rumus Kraepelin.xls / ScoringEngineService::scoreGrid:
     * x = 1..N kolom (N = jumlah kolom soal), kolom tanpa jawaban bernilai y = 0.
     */
    private function buildGridExtra(int $userId, int $sesiId, int $alatTesId): array
    {
        $perKolom = HasilKolomGrid::where('user_id', $userId)
            ->where('sesi_tes_id', $sesiId)
            ->where('alat_tes_id', $alatTesId)
            ->pluck('jumlah_benar', 'kolom_ke');

        $n = max(\App\Models\Soal::where('alat_tes_id', $alatTesId)->count(), (int) $perKolom->keys()->max());
        $y = collect(range(1, max(1, $n)))->mapWithKeys(fn ($x) => [$x => (int) ($perKolom[$x] ?? 0)]);

        $chartData = $y->map(fn ($v, $x) => ['kolom' => $x, 'benar' => $v])->values()->all();
        $titikTertinggi = ['kolom' => $y->search($y->max()), 'benar' => $y->max()];
        $titikTerendah  = ['kolom' => $y->search($y->min()), 'benar' => $y->min()];

        $sumX = $y->keys()->sum();
        $sumY = $y->sum();
        $sumXY = $y->map(fn ($v, $x) => $x * $v)->sum();
        $sumX2 = $y->keys()->map(fn ($x) => $x * $x)->sum();
        $denom = $n * $sumX2 - $sumX * $sumX;
        $b = $denom != 0 ? ($n * $sumXY - $sumX * $sumY) / $denom : 0;
        $a = $sumY / $n - $b * $sumX / $n;
        $delta = 50 * $b;

        return [
            'chart'          => $chartData,
            'hanker'         => [
                'a' => $a, 'b' => $b,
                'y0' => round($a, 2), 'y50' => round($a + 50 * $b, 2), 'delta' => round($delta, 2),
                // Kraepelin.xls: y(50) − y(0) < 0 → menurun, selain itu meningkat
                'trend' => $delta < 0 ? 'menurun' : 'meningkat',
            ],
            'range'          => $y->max() - $y->min(),
            'titikTertinggi' => $titikTertinggi,
            'titikTerendah'  => $titikTerendah,
        ];
    }

    public function simpanCatatan(SimpanCatatanHasilTesRequest $request, int $sesiId, int $pesertaId): RedirectResponse
    {

        PesertaSesiTes::where('sesi_tes_id', $sesiId)
            ->where('user_id', $pesertaId)
            ->firstOrFail()
            ->update($request->only('catatan_hr', 'rekomendasi_hr'));

        return redirect()
            ->route('admin.hasil-tes.detail', [$sesiId, $pesertaId])
            ->with($this::FLASH_SUCCESS, 'Kesimpulan & rekomendasi berhasil disimpan.');
    }

    /**
     * Ringkasan evaluasi per bagian laporan, berbahasa awam untuk tim HR (tanpa angka teknis).
     * Tiap item: bagian (nama HR), sorotan (1 frasa), teks (1–3 kalimat). Kesimpulan akhir tetap ditulis HR/psikolog.
     *
     * @return list<array{bagian: string, sorotan: string, teks: string}>
     */
    protected function susunRingkasan(array $hasilAlatPeserta): array
    {
        $hasil = [];
        $daftar = fn (array $x) => count($x) > 1
            ? implode(', ', array_slice($x, 0, -1)) . ' dan ' . end($x)
            : ($x[0] ?? '');
        $belumLengkap = fn (string $bagian, int $terjawab, int $total) => [
            'bagian' => $bagian, 'sorotan' => 'Belum lengkap',
            'teks' => "Hanya {$terjawab} dari {$total} soal terjawab, sehingga hasil belum dapat ditafsirkan. Periksa kelengkapan pengerjaan.",
        ];

        foreach ($hasilAlatPeserta as $alat) {
            $nama = $alat['nama_alat_tes'] ?? '';
            $bagian = nama_bagian_laporan($alat);
            $skor = collect($alat['skor_ringkas'] ?? [])
                ->keyBy(fn ($s) => trim(explode(' - ', $s['dimensi'] ?? '')[0]));
            if ($skor->isEmpty()) {
                continue;
            }

            if (str_contains(strtoupper($nama), 'EPPS')) {
                // Kontrol EPPS.xls: total skor 15 kebutuhan harus 210
                $total = (int) $skor->except('con')->sum(fn ($s) => (float) $s['skor_mentah']);
                if ($total !== 210) {
                    $hasil[] = $belumLengkap($bagian, $total, 210);
                    continue;
                }
                $label = fn ($kode) => strtolower(FormatHasilEppsService::NAMA_KEBUTUHAN[$kode][0] ?? $kode);
                $tinggi = $skor->filter(fn ($s, $k) => $k !== 'con' && in_array($s['kategori'], ['Tinggi', 'Sangat Tinggi']))
                    ->sortByDesc('skor_skala')->keys()->map($label)->all();
                $rendah = $skor->filter(fn ($s, $k) => $k !== 'con' && in_array($s['kategori'], ['Rendah', 'Sangat Rendah']))
                    ->sortBy('skor_skala')->keys()->map($label)->all();
                $con = $skor->get('con');
                $kurangKonsisten = $con && in_array($con['kategori'], ['Rendah', 'Sangat Rendah']);

                $hasil[] = [
                    'bagian' => $bagian,
                    'sorotan' => $tinggi ? 'Menonjol pada ' . $tinggi[0] : 'Kebutuhan seimbang',
                    'teks' => ($tinggi ? 'Kebutuhan yang menonjol: ' . $daftar($tinggi) . '. ' : 'Tidak ada kebutuhan yang menonjol. ')
                        . ($rendah ? 'Kebutuhan yang rendah: ' . $daftar($rendah) . '. ' : '')
                        . ($con ? ($kurangKonsisten ? 'Jawaban kurang konsisten, hasil perlu ditafsirkan dengan hati-hati.' : 'Jawaban konsisten.') : ''),
                ];
            } elseif (str_contains(strtoupper($nama), 'IST')) {
                $aspek = ['SE' => 'penalaran praktis', 'WA' => 'pemahaman kata', 'AN' => 'fleksibilitas berpikir',
                    'GE' => 'abstraksi verbal', 'RA' => 'berhitung praktis', 'ZR' => 'berpikir dengan angka',
                    'FA' => 'membayangkan bentuk', 'WU' => 'kemampuan ruang', 'ME' => 'daya ingat'];
                $sw = fn ($kode) => (float) ($skor->get($kode)['skor_skala'] ?? 0);
                $kuat = collect($aspek)->filter(fn ($n, $k) => in_array(kategori_subtes_ist($sw($k)), ['T', 'ST']))->values()->all();
                $lemah = collect($aspek)->filter(fn ($n, $k) => in_array(kategori_subtes_ist($sw($k)), ['SR', 'R']))->values()->all();
                $iq = $sw('IQ');

                $hasil[] = [
                    'bagian' => $bagian,
                    'sorotan' => 'IQ ' . number_format($iq, 0) . ' · ' . label_klasifikasi_iq($iq),
                    'teks' => 'Cara berpikir ' . strtolower(dominasi_ist($sw('GE'), $sw('RA'), $sw('AN'), $sw('ZR'))) . '.'
                        . ($kuat ? ' Kuat pada ' . $daftar($kuat) . '.' : '')
                        . ($lemah ? ' Perlu dikembangkan: ' . $daftar($lemah) . '.' : ''),
                ];
            } elseif (($alat['format_dasar'] ?? '') === 'Grid') {
                $kat = fn ($kode) => strtolower($skor[$kode]['kategori'] ?? '-');
                $kosong = collect($alat['grid_chart'] ?? [])->where('benar', 0)->count();
                $hasil[] = [
                    'bagian' => $bagian,
                    'sorotan' => 'Kecepatan ' . $kat('KECEPATAN') . ', ketelitian ' . $kat('KETELITIAN'),
                    'teks' => 'Kecepatan kerja ' . $kat('KECEPATAN') . ', ketelitian ' . $kat('KETELITIAN')
                        . ', keajegan ' . $kat('KEAJEGAN') . ', dan ketahanan ' . $kat('KETAHANAN') . '. '
                        . 'Prestasi kerja cenderung ' . (($alat['grid_hanker']['delta'] ?? 0) < 0 ? 'menurun' : 'meningkat') . ' menjelang akhir tes.'
                        . ($kosong ? " Ada {$kosong} lajur tanpa jawaban benar, perlu diperhatikan." : ''),
                ];
            } elseif (str_contains(strtoupper($nama), 'PAPIKOSTIK')) {
                $kelompok = ['ARAH_KERJA', 'KEPEMIMPINAN', 'AKTIVITAS', 'PERGAULAN', 'GAYA_KERJA', 'SIFAT', 'KETAATAN'];
                // Kontrol Papi Kostick.xls: total 20 faktor harus 90 (45 atas + 45 bawah)
                $total = (int) $skor->except($kelompok)->sum(fn ($s) => (float) $s['skor_mentah']);
                if ($total !== 90) {
                    $hasil[] = $belumLengkap($bagian, $total, 90);
                    continue;
                }
                $top = $skor->except($kelompok)->sortByDesc(fn ($s) => (float) $s['skor_mentah'])->take(3)
                    ->map(fn ($s) => strtolower(trim(explode(' - ', $s['dimensi'])[1] ?? $s['dimensi'])))->values()->all();
                $hasil[] = [
                    'bagian' => $bagian,
                    'sorotan' => ucfirst($top[0] ?? '-'),
                    'teks' => 'Kecenderungan paling kuat pada ' . $daftar($top) . '.',
                ];
            } elseif ($iq = $skor->get('IQ')) {
                $nilai = (float) ($iq['skor_skala'] ?? 0);
                $hasil[] = ['bagian' => $bagian, 'sorotan' => 'IQ ' . number_format($nilai, 0) . ' · ' . label_klasifikasi_iq($nilai), 'teks' => ''];
            }
        }

        return $hasil;
    }

    /** Label level_dimensi yang setara skala psikogram R/K/C/B/BS. */
    private const KATEGORI_PSIKOGRAM = ['rendah' => 'R', 'kurang sekali' => 'R', 'kurang' => 'K', 'cukup' => 'C', 'sedang' => 'C', 'baik' => 'B', 'baik sekali' => 'BS'];

    /**
     * Psikogram per bidang laporan. Kategori diambil dari level yang sudah ditetapkan saat skoring
     * (hasil_skor_peserta.level_id) — bukan dihitung ulang dari ambang, karena sebagian dimensi
     * berskala terbalik (Kraepelin Keajegan/Ketelitian: skor kecil = Baik Sekali).
     */
    protected function hitungPsikogram(array $hasilAlatPeserta): array
    {
        $bidangMap = $this->loadBidangMap();

        $psikogram = [
            'Intelektual' => [],
            'Sikap Kerja' => [],
            'Kepribadian' => [],
            'Potensi Kerja' => [],
            'Sensitif'    => [],
        ];

        foreach ($hasilAlatPeserta as $alat) {
            foreach ($bidangMap[$alat['kode'] ?? ''] ?? [] as $konfigurasi) {
                $skorItem = $this->cariSkor($alat['skor_ringkas'] ?? [], $konfigurasi);
                $kategori = self::KATEGORI_PSIKOGRAM[strtolower($skorItem['kategori'] ?? '')] ?? null;
                if ($kategori === null || !array_key_exists($konfigurasi['bidang'], $psikogram)) {
                    continue;
                }

                $psikogram[$konfigurasi['bidang']][] = [
                    'nama_dimensi'    => $konfigurasi['nama_dimensi'],
                    'deskripsi_aspek' => $konfigurasi['deskripsi_aspek'],
                    'kategori_hasil'  => $kategori,
                    'sumber_alat_tes' => $alat['nama_alat_tes'] ?? '',
                ];
            }
        }

        return $psikogram;
    }

    /**
     * Dimensi alat tes aktif yang sudah dipetakan ke bidang laporan (dimensi_bidang_laporan)
     * dan levelnya berskala psikogram.
     *
     * @return array ['KODE_ALAT' => [['kode_dimensi'=>..., 'nama_dimensi'=>..., 'deskripsi_aspek'=>..., 'bidang'=>...], ...]]
     */
    protected function loadBidangMap(): array
    {
        $alatAktif = \App\Models\AlatTes::where('is_aktif', true)
            ->with(['dimensiAlatTes' => fn($q) => $q->whereHas('bidangLaporan')->with(['bidangLaporan.bidangLaporan', 'levelDimensi'])->orderBy('urutan')])
            ->get(['id', 'kode']);

        $map = [];
        foreach ($alatAktif as $alat) {
            // Hanya dimensi berskala Rendah…Baik Sekali; skala lain (EPPS Sangat Rendah…Sangat Tinggi, IST tanpa level) tidak dikarang
            $berskalaPsikogram = fn (DimensiAlatTes $dim) => $dim->levelDimensi->isNotEmpty()
                && $dim->levelDimensi->every(fn ($l) => isset(self::KATEGORI_PSIKOGRAM[strtolower($l->label)]));

            $map[$alat->kode] = $alat->dimensiAlatTes->filter($berskalaPsikogram)->map(fn (DimensiAlatTes $dim) => [
                'kode_dimensi'    => $dim->kode_dimensi,
                'nama_dimensi'    => $dim->nama_dimensi,
                'deskripsi_aspek' => $dim->deskripsi_aspek,
                'bidang'          => $dim->bidangLaporan->first()?->bidangLaporan?->nama ?? '',
            ])->all();
        }

        return $map;
    }

    protected function cariSkor(array $skorRingkas, array $konfigurasi): ?array
    {
        foreach ($skorRingkas as $score) {
            $match = false;

            if (isset($score['dimensi'])) {
                $parts = explode(' - ', trim($score['dimensi']), 2);
                $kodeDimensi = trim($parts[0] ?? '');
                $namaDimensi = trim($parts[1] ?? '');

                if (strcasecmp($kodeDimensi, $konfigurasi['kode_dimensi'] ?? '') === 0) {
                    $match = true;
                }
                if (!$match && strcasecmp($namaDimensi, $konfigurasi['nama_dimensi']) === 0) {
                    $match = true;
                }
            }

            if ($match) {
                return $score;
            }
        }

        return null;
    }
}
