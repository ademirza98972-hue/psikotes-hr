<?php

namespace App\Http\Controllers;

use App\Models\GridInputPeserta;
use App\Models\HasilKolomGrid;
use App\Models\PesertaAlatTes;
use App\Models\PesertaSesiTes;
use App\Models\SesiTes;
use App\Models\Soal;
use App\Models\JawabanPeserta;
use App\Services\ScoringEngineService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;

class PengerjaanTesController extends Controller
{
    /**
     * Daftar hafalan subtes ME. Huruf = kode kelompok yang dipakai kunci & opsi soal ME
     * (soal 157: kata berawalan A -> ARCA -> D/Kesenian). Dipakai halaman hafalan dan label opsi soal ME.
     */
    public const HAFALAN_ME = [
        'A' => ['BUNGA', ['SOKA', 'LARAT', 'FLAMBOYAN', 'YASMIN', 'DAHLIA']],
        'B' => ['PERKAKAS', ['WAJAN', 'JARUM', 'KIKIR', 'CANGKUL', 'PALU']],
        'C' => ['BURUNG', ['ITIK', 'ELANG', 'WALET', 'TEKUKUR', 'NURI']],
        'D' => ['KESENIAN', ['QUINTET', 'ARCA', 'OPERA', 'UKIRAN', 'GAMELAN']],
        'E' => ['BINATANG', ['RUSA', 'MUSANG', 'BERUANG', 'HARIMAU', 'ZEBRA']],
    ];

    /** Lama fase hafalan ME (detik), terpisah dari waktu menjawab soal ME. */
    public const DURASI_HAFALAN_ME = 180;

    public function __construct(private ScoringEngineService $scoringService) {}

    private function getSesiById(int $sesiId): ?array
    {
        $userId = Auth::id();
        if (!$userId) return null;

        $pesertaSesi = PesertaSesiTes::where('sesi_tes_id', $sesiId)
            ->where('user_id', $userId)
            ->first();

        if (!$pesertaSesi) return null;

        $sesi = SesiTes::find($sesiId);
        if (!$sesi) return null;

        $today = now()->toDateString();
        if (
            $sesi->status === 'Draft' ||
            $sesi->tanggal_mulai?->toDateString() > $today ||
            $sesi->tanggal_selesai?->toDateString() < $today
        ) {
            return null;
        }

        $alatTesPeserta = PesertaAlatTes::where('peserta_sesi_tes_id', $pesertaSesi->id)
            ->with('alatTes:id,kode,nama,format_dasar')
            ->get()
            ->pluck('alatTes')
            ->filter()
            ->values();

        return [
            'id'                         => $sesi->id,
            'nama_sesi'                  => $sesi->nama_sesi,
            'peserta_sesi_tes_id'        => $pesertaSesi->id,
            'daftar_alat_tes_ditugaskan' => $alatTesPeserta->pluck('kode')->all(),
        ];
    }

    private function getSoalPeserta(): array
    {
        $userId = Auth::id();
        if (!$userId) return [];

        $pesertaSesiList = PesertaSesiTes::where('user_id', $userId)
            ->with(['alatTes.soal.opsiJawaban'])
            ->get();

        $result = [];
        foreach ($pesertaSesiList as $ps) {
            foreach ($ps->alatTes as $alat) {
                $kode = $alat->kode;
                if (isset($result[$kode])) continue;

                $isGrid = $alat->format_dasar === 'Grid' || ($alat->pola_skoring ?? '') === 'grid';

                if ($isGrid) {
                    $result[$kode] = [
                        'nama_lengkap' => $alat->nama,
                        'format_dasar' => $alat->format_dasar,
                        'jumlah_soal'  => $alat->soal->count(),
                        'pola_skoring' => $alat->pola_skoring ?? '',
                        'soal'         => $alat->soal
                            ->sortBy('nomor')
                            ->values()
                            ->map(fn($soal) => [
                                'id'          => $soal->id,
                                'nomor'       => $soal->nomor,
                                'angka'       => array_map('intval',
                                                    explode(',', $soal->teks_soal)),
                                'tipe_format' => 'grid',
                            ])->all(),
                    ];
                } else {
                    $result[$kode] = [
                        'nama_lengkap' => $alat->nama,
                        'format_dasar' => $alat->format_dasar,
                        'jumlah_soal'  => $alat->soal->count(),
                        'soal'         => $alat->soal
                            ->sortBy('nomor')
                            ->values()
                            ->map(function (Soal $soal) {
                                return [
                                    'id'          => $soal->id,
                                    'nomor'       => $soal->nomor,
                                    'teks_soal'   => $soal->teks_soal,
                                    'tipe_format' => $soal->tipe_format,
                                    'opsi'        => $soal->opsiJawaban
                                        ->sortBy('urutan')
                                        ->values()
                                        ->map(fn($opsi) => [
                                            'id'        => $opsi->id,
                                            'teks'      => $opsi->teks_opsi,
                                            'urutan'    => $opsi->urutan,
                                            'gambar'    => $opsi->gambar_opsi ?? null,
                                        ])->all(),
                                    'gambar_soal'   => $soal->gambar_soal ?? null,
                                    'kunci_jawaban' => $soal->kunci_jawaban ?? null,
                                ];
                            })->all(),
                    ];
                }
            }
        }

        return $result;
    }

    private function sessionKey(int $sesiId, string $name): string
    {
        return "pengerjaan_tes.sesi_{$sesiId}.{$name}";
    }

    public static function getKodeSubtesIst(int $nomor): string
    {
        return match(true) {
            $nomor <= 20  => 'SE',
            $nomor <= 40  => 'WA',
            $nomor <= 60  => 'AN',
            $nomor <= 76  => 'GE',
            $nomor <= 96  => 'RA',
            $nomor <= 116 => 'ZR',
            $nomor <= 136 => 'FA',
            $nomor <= 156 => 'WU',
            default       => 'ME',
        };
    }

    private function getAlatTesByKode(int $pesertaSesiTesId): \Illuminate\Support\Collection
    {
        return PesertaAlatTes::where('peserta_sesi_tes_id', $pesertaSesiTesId)
            ->with('alatTes:id,kode')
            ->get()
            ->pluck('alatTes')
            ->filter()
            ->keyBy('kode')
            ->map(fn ($a) => $a->id);
    }

    /**
     * Alat tes pertama (sesuai urutan penugasan peserta) yang belum selesai, atau null bila semua selesai.
     * Selesai = semua soal punya baris jawaban (boleh kosong) / semua kolom Kraepelin tersimpan,
     * atau ditandai selesai di session (mis. waktu Kraepelin habis).
     */
    private function alatTesBelumSelesai(int $sesiId, array $daftarAlatTes, array $soalDummy, \Illuminate\Support\Collection $alatTesByKode): ?string
    {
        $userId = Auth::id();
        $terjawab = JawabanPeserta::where('user_id', $userId)->where('sesi_tes_id', $sesiId)
            ->join('soal', 'soal.id', '=', 'jawaban_peserta.soal_id')
            ->whereIn('soal.alat_tes_id', $alatTesByKode->values())
            ->selectRaw('soal.alat_tes_id, COUNT(*) as jumlah')->groupBy('soal.alat_tes_id')
            ->pluck('jumlah', 'soal.alat_tes_id');
        $kolomGrid = \App\Models\GridInputPeserta::where('user_id', $userId)->where('sesi_tes_id', $sesiId)
            ->selectRaw('alat_tes_id, COUNT(DISTINCT kolom_ke) as jumlah')->groupBy('alat_tes_id')
            ->pluck('jumlah', 'alat_tes_id');

        foreach ($daftarAlatTes as $kodeAlat) {
            $alatTesId = $alatTesByKode[$kodeAlat] ?? null;
            if (!$alatTesId || !isset($soalDummy[$kodeAlat])) continue;

            $isGrid = ($soalDummy[$kodeAlat]['soal'][0]['tipe_format'] ?? '') === 'grid';
            $dikerjakan = (int) (($isGrid ? $kolomGrid : $terjawab)[$alatTesId] ?? 0);
            $selesaiViaFlag = Session::get($this->sessionKey($sesiId, 'alat_tes_selesai_' . $kodeAlat), false);
            if (!$selesaiViaFlag && $dikerjakan < count($soalDummy[$kodeAlat]['soal'])) {
                return $kodeAlat;
            }
        }

        return null;
    }

    /**
     * Tutup satu alat tes (waktu habis / soal terakhir terlewati): soal yang belum dijawab dicatat kosong,
     * jawaban yang sudah ada TIDAK diubah, lalu peserta lanjut ke alat tes berikutnya.
     */
    private function tutupAlatTes(int $sesiId, string $kodeAlat, array $soalDummy): void
    {
        if (($soalDummy[$kodeAlat]['soal'][0]['tipe_format'] ?? '') !== 'grid') {
            $userId = Auth::id();
            $soalIds = array_column($soalDummy[$kodeAlat]['soal'] ?? [], 'id');
            $sudah = JawabanPeserta::where('user_id', $userId)->where('sesi_tes_id', $sesiId)->whereIn('soal_id', $soalIds)->pluck('soal_id')->all();
            $kosong = array_map(fn ($id) => ['user_id' => $userId, 'sesi_tes_id' => $sesiId, 'soal_id' => $id,
                'waktu_jawab' => now(), 'created_at' => now(), 'updated_at' => now()], array_diff($soalIds, $sudah));
            foreach (array_chunk($kosong, 500) as $potongan) {
                JawabanPeserta::insert($potongan);
            }
        }

        Session::put($this->sessionKey($sesiId, 'alat_tes_selesai_' . $kodeAlat), true);
        Session::put($this->sessionKey($sesiId, 'current_step'), 0);
        Session::forget($this->sessionKey($sesiId, 'kode_alat_tes_aktif'));
    }

    private function reorderSoalFlat(array $flat, string $kode, int $sesiId): array
    {
        if ($kode === 'IST') {
            $subtesUrutan = ['SE','WA','AN','GE','RA','ZR','FA','WU','ME'];
            $perSubtes = [];
            foreach ($flat as $item) {
                $perSubtes[$this->getKodeSubtesIst($item['soal']['nomor'])][] = $item;
            }
            $flat = [];
            foreach ($subtesUrutan as $subtes) {
                if (empty($perSubtes[$subtes])) continue;
                $ids = array_map(fn($i) => $i['soal']['id'], $perSubtes[$subtes]);
                $idToItem = array_combine($ids, $perSubtes[$subtes]);
                foreach ($this->getOrCreateSoalOrder($sesiId, $kode, $ids, $subtes) as $id) {
                    if (isset($idToItem[$id])) $flat[] = $idToItem[$id];
                }
            }
        } elseif (in_array($kode, ['EPPS', 'PAP'])) {
            $ids = array_map(fn($i) => $i['soal']['id'], $flat);
            $idToItem = array_combine($ids, $flat);
            $flat = [];
            foreach ($this->getOrCreateSoalOrder($sesiId, $kode, $ids) as $id) {
                if (isset($idToItem[$id])) $flat[] = $idToItem[$id];
            }
        }
        return $flat;
    }

    private function getOrCreateSoalOrder(int $sesiId, string $kodeAlatTes, array $soalIds, ?string $kodeSubtes = null): array
    {
        $key = $kodeSubtes
            ? $this->sessionKey($sesiId, "soal_order_{$kodeAlatTes}_{$kodeSubtes}")
            : $this->sessionKey($sesiId, "soal_order_{$kodeAlatTes}");

        $stored = Session::get($key);
        if ($stored !== null) {
            return $stored;
        }

        $shuffled = $soalIds;
        shuffle($shuffled);
        Session::put($key, $shuffled);
        return $shuffled;
    }

    public function kerjakan(Request $request, int $sesiId)
    {
        $sesi = $this->getSesiById($sesiId);
        if (!$sesi) {
            return redirect()->route('peserta.dashboard')->with('error', 'Sesi tes tidak ditemukan.');
        }

        // Validasi: tanggal_lahir wajib diisi apabila ada IST di sesi ini
        $alatTesiAda = collect($sesi['daftar_alat_tes_ditugaskan'])->contains(fn(string $kode) => $kode === 'IST');
        if ($alatTesiAda) {
            $profilKandidat = Auth::user()->profilKandidat;
            $tanggalLahir   = Auth::user()->dataKaryawan?->tanggal_lahir ?? $profilKandidat?->tanggal_lahir;
            if (!$tanggalLahir) {
                return redirect()
                    ->route('profil.index')
                    ->with('warning', 'Tanggal lahir belum diisi. Silakan lengkapi profil terlebih dahulu sebelum mengerjakan tes IST.');
            }
        }

        $soalDummy     = $this->getSoalPeserta();
        $daftarAlatTes = $sesi['daftar_alat_tes_ditugaskan'];

        $pesertaSesiTesId = $sesi['peserta_sesi_tes_id'];
        $alatTesByKode = $this->getAlatTesByKode($pesertaSesiTesId);

        $kodeAlatTesAktif = $this->alatTesBelumSelesai($sesiId, $daftarAlatTes, $soalDummy, $alatTesByKode);
        if (!$kodeAlatTesAktif) {
            return redirect()->route('peserta.tes.selesai', $sesiId);
        }

        // Waktu mulai tes peserta (dipakai status "sedang mengerjakan" & penghapusan peserta), apa pun alat tes pertamanya
        PesertaSesiTes::whereKey($pesertaSesiTesId)->whereNull('waktu_mulai')
            ->update(['waktu_mulai' => now(), 'tanggal_pengerjaan' => now()->toDateString()]);

        $currentStep = (int) Session::get($this->sessionKey($sesiId, 'current_step'), 0);

        $kodeAlatTesSesiKey = $this->sessionKey($sesiId, 'kode_alat_tes_aktif');
        $kodeAlatTesSesiSebelumnya = Session::get($kodeAlatTesSesiKey);
        if ($kodeAlatTesSesiSebelumnya !== $kodeAlatTesAktif) {
            Session::put($kodeAlatTesSesiKey, $kodeAlatTesAktif);
            Session::put($this->sessionKey($sesiId, 'current_step'), 0);
            Session::forget($this->sessionKey($sesiId, 'timer_sesi_' . $kodeAlatTesSesiSebelumnya));
            Session::forget($this->sessionKey($sesiId, 'timer_sesi_' . $kodeAlatTesAktif));
            $currentStep = 0;
        }

        $daftarSoalFlat = [];
        foreach ($soalDummy[$kodeAlatTesAktif]['soal'] as $soal) {
            $daftarSoalFlat[] = ['kode_alat_tes' => $kodeAlatTesAktif, 'soal' => $soal];
        }

        $daftarSoalFlat = $this->reorderSoalFlat($daftarSoalFlat, $kodeAlatTesAktif, $sesiId);

        if ($request->query('prev') === '1' && $currentStep > 0) {
            $alatTesCheck = \App\Models\AlatTes::where('kode', $kodeAlatTesAktif)->first();
            $blockedPerSoal = $alatTesCheck?->batas_waktu_per_soal_aktif;
            $blockedIst = $kodeAlatTesAktif === 'IST'
                && $this->getKodeSubtesIst($daftarSoalFlat[$currentStep]['soal']['nomor'] ?? 0)
                   !== $this->getKodeSubtesIst($daftarSoalFlat[$currentStep - 1]['soal']['nomor'] ?? 0);
            if ($blockedPerSoal || $blockedIst) {
                $pesan = $blockedIst
                    ? 'Tidak dapat kembali ke subtes sebelumnya. Selesaikan subtes saat ini sesuai urutan.'
                    : 'Tidak dapat kembali ke soal sebelumnya karena timer per soal sedang aktif.';
                return redirect()->route('peserta.tes.kerjakan', $sesiId)->with('error', $pesan);
            }
            $currentStep--;
            Session::put($this->sessionKey($sesiId, 'current_step'), $currentStep);
        }

        if ($request->query('next') === '1' && $currentStep + 1 < count($daftarSoalFlat)) {
            $currentStep++;
            Session::put($this->sessionKey($sesiId, 'current_step'), $currentStep);
        }

        if ($request->query('step') !== null) {
            $targetStep = (int) $request->query('step');
            if ($targetStep >= 0 && $targetStep < count($daftarSoalFlat)) {
                $kodeTarget = $daftarSoalFlat[$targetStep]['kode_alat_tes'] ?? '';
                $alatTesTarget = \App\Models\AlatTes::where('kode', $kodeTarget)->first();
                $adaTimerPerSoal = $alatTesTarget?->batas_waktu_per_soal_aktif ?? false;
                $blockedIst = $kodeAlatTesAktif === 'IST'
                    && $this->getKodeSubtesIst($daftarSoalFlat[$currentStep]['soal']['nomor'] ?? 0)
                       !== $this->getKodeSubtesIst($daftarSoalFlat[$targetStep]['soal']['nomor'] ?? 0);
                if ($adaTimerPerSoal || $blockedIst) {
                    $pesan = $blockedIst
                        ? 'Tidak dapat pindah ke subtes lain. Selesaikan subtes saat ini terlebih dahulu sesuai urutan.'
                        : 'Tidak dapat berpindah soal karena timer per soal sedang aktif.';
                    return redirect()->route('peserta.tes.kerjakan', $sesiId)->with('error', $pesan);
                }
                $currentStep = $targetStep;
                Session::put($this->sessionKey($sesiId, 'current_step'), $currentStep);
            }
        }

        if ($currentStep >= count($daftarSoalFlat)) {
            return redirect()->route('peserta.tes.selesai', $sesiId);
        }

        $currentItem = $daftarSoalFlat[$currentStep];
        $kodeAlatTes = $currentItem['kode_alat_tes'];
        $soal        = $currentItem['soal'];

        if (($soal['tipe_format'] ?? '') === 'grid') {
            return redirect()->route('peserta.tes.kraepelin', $sesiId);
        }

        if ($kodeAlatTes === 'EPPS' && !Session::get($this->sessionKey($sesiId, 'epps_panduan_selesai'))) {
            return redirect()->route('peserta.tes.panduan-epps', $sesiId);
        }

        if ($kodeAlatTes === 'PAP' && !Session::get($this->sessionKey($sesiId, 'papi_panduan_selesai'))) {
            return redirect()->route('peserta.tes.panduan-papi', $sesiId);
        }

        if ($kodeAlatTes === 'IST') {
            $kodeSub = $this->getKodeSubtesIst($soal['nomor'] ?? 0);
            if ($kodeSub === 'ME') {
                if (!Session::get($this->sessionKey($sesiId, 'me_hafalan_selesai'))) {
                    return redirect()->route('peserta.tes.hafalan-me', $sesiId);
                }
            } else {
                if (!Session::get($this->sessionKey($sesiId, "ist_panduan_{$kodeSub}_selesai"))) {
                    return redirect()->route('peserta.tes.panduan-ist', [$sesiId, $kodeSub]);
                }
            }
        }

        $kodeSubtesSaat = $kodeAlatTes;
        $alatTesSaat = \App\Models\AlatTes::where('kode', $kodeSubtesSaat)->first()
            ?? \App\Models\AlatTes::find($alatTesByKode->get($kodeSubtesSaat) ?? 0);
        $isIST = ($alatTesSaat?->kode === 'IST' || str_contains($alatTesSaat?->nama ?? '', 'IST'));

        $detikPerSoal =($alatTesSaat?->batas_waktu_per_soal_aktif && $alatTesSaat?->batas_waktu_per_soal_detik)
            ? (int) $alatTesSaat->batas_waktu_per_soal_detik
            : null;

        $sisaDetikPerSoal = $detikPerSoal;
        if ($detikPerSoal) {
            $timerPerSoalKey = $this->sessionKey($sesiId, 'timer_per_soal_' . $soal['id']);
            $waktuMulaiPerSoal = Session::get($timerPerSoalKey);
            if (!$waktuMulaiPerSoal) {
                Session::put($timerPerSoalKey, now()->timestamp);
                $waktuMulaiPerSoal = now()->timestamp;
            }
            $sisaDetikPerSoal = max(0, $detikPerSoal - (now()->timestamp - $waktuMulaiPerSoal));
            if ($sisaDetikPerSoal <= 0) {
                Session::forget($timerPerSoalKey);
                $nextStep = $currentStep + 1;
                if ($nextStep < count($daftarSoalFlat)) {
                    Session::put($this->sessionKey($sesiId, 'current_step'), $nextStep);
                } else {
                    // Waktu soal terakhir habis: alat tes ini selesai (dulu kembali ke soal 1)
                    $this->tutupAlatTes($sesiId, $kodeAlatTesAktif, $soalDummy);
                }
                return redirect()->route('peserta.tes.kerjakan', $sesiId);
            }
        }

        $sisaWaktuDetik = null;
        $durasiSubtes = null;
        $kodeSubtesTimer = null;

        if ($isIST) {
            $kodeSubtesTimer = $this->getKodeSubtesIst($soal['nomor']);

            $dimensiSubtes = \App\Models\DimensiAlatTes::where('alat_tes_id', $alatTesSaat?->id)
                ->where('kode_dimensi', $kodeSubtesTimer)
                ->first();
            $durasiSubtes = $dimensiSubtes?->durasi_detik ?? 420;

            // IST subtes timer: session is primary, DB is crash-recovery fallback only.
            // Session is lost on refresh, so if missing we check DB timestamp.
            // After recovery, DB record is cleared so subsequent requests create fresh.
            $pesertaAlatTes = PesertaAlatTes::where('peserta_sesi_tes_id', $pesertaSesiTesId)
                ->where('alat_tes_id', $alatTesSaat->id)
                ->first();
            $timerKey = $this->sessionKey($sesiId, "timer_subtes_{$kodeSubtesTimer}");
            $waktuMulaiSubtes = Session::get($timerKey);

            // Crash recovery: only use DB if session is entirely empty (no subtest timers at all).
            // If any subtest timer key exists in session, the session is alive and the DB value is
            // stale — left over from a previous subtest's fresh-start write.
            $recoveredFromDb = false;
            if (!$waktuMulaiSubtes && $pesertaAlatTes && $pesertaAlatTes->waktu_mulai_subtes) {
                $anyTimerInSession = collect(['SE','WA','AN','GE','RA','ZR','FA','WU','ME'])
                    ->contains(fn($k) => Session::has($this->sessionKey($sesiId, "timer_subtes_{$k}")));
                if (!$anyTimerInSession) {
                    $waktuMulaiSubtes = $pesertaAlatTes->waktu_mulai_subtes->timestamp;
                    $recoveredFromDb = true;
                }
            }

            // Fresh start: no session and no DB record
            if (!$waktuMulaiSubtes) {
                $waktuMulaiSubtes = now()->timestamp;
                if ($pesertaAlatTes) {
                    $pesertaAlatTes->update(['waktu_mulai_subtes' => now()]);
                }
            }

            Session::put($timerKey, $waktuMulaiSubtes);

            // Clear DB after recovery so next request starts fresh
            if ($recoveredFromDb && $pesertaAlatTes) {
                $pesertaAlatTes->update(['waktu_mulai_subtes' => null]);
            }

            $sisaWaktuDetik = max(0, $durasiSubtes - (now()->timestamp - $waktuMulaiSubtes));

            if ($sisaWaktuDetik <= 0) {
                // Clear DB timer so the next subtest always starts fresh.
                // Without this, a browser crash between subtests would make crash-recovery
                // read this subtest's (expired) timestamp for the next one.
                if ($pesertaAlatTes) {
                    $pesertaAlatTes->update(['waktu_mulai_subtes' => null]);
                }

                $subtesUrutan = ['SE','WA','AN','GE','RA','ZR','FA','WU','ME'];
                $idxSubtesSaat = array_search($kodeSubtesTimer, $subtesUrutan);
                $kodeSubtesBerikutnya = $subtesUrutan[$idxSubtesSaat + 1] ?? null;

                if ($kodeSubtesBerikutnya) {
                    foreach ($daftarSoalFlat as $stepIdx => $item) {
                        $nomorItem = $item['soal']['nomor'];
                        $kodeItem = $this->getKodeSubtesIst($nomorItem);
                        if ($kodeItem === $kodeSubtesBerikutnya) {
                            Session::put($this->sessionKey($sesiId, 'current_step'), $stepIdx);
                            return redirect()->route('peserta.tes.kerjakan', $sesiId);
                        }
                    }
                }
                // Subtes terakhir habis: IST selesai, lanjut alat tes berikutnya (dulu GET ke rute POST → 405)
                $this->tutupAlatTes($sesiId, $kodeAlatTesAktif, $soalDummy);
                return redirect()->route('peserta.tes.kerjakan', $sesiId);
            }
        }

        $sisaWaktuSesiDetik = null;
        $durasiSesiDetik = null;

        if (!$isIST) {
            $alatTesAktif = \App\Models\AlatTes::where('kode', $kodeAlatTesAktif)->first();
            $durasiMenit = $alatTesAktif?->durasi_total_menit ?? 0;
            $durasiSesiDetik = $durasiMenit * 60;

            if ($durasiSesiDetik > 0) {
                // Prefer DB-persisted sesi start time; fall back to session
                $pesertaAlatTesSesi = PesertaAlatTes::where('peserta_sesi_tes_id', $pesertaSesiTesId)
                    ->where('alat_tes_id', $alatTesAktif?->id)
                    ->first();
                $waktuMulaiSesi = null;

                if ($pesertaAlatTesSesi && $pesertaAlatTesSesi->waktu_mulai_sesi) {
                    $waktuMulaiSesi = $pesertaAlatTesSesi->waktu_mulai_sesi->timestamp;
                } else {
                    $timerSesiKey = $this->sessionKey($sesiId, 'timer_sesi_' . $kodeAlatTesAktif);
                    $waktuMulaiSesi = Session::get($timerSesiKey);
                    if (!$waktuMulaiSesi) {
                        $waktuMulaiSesi = now()->timestamp;
                        Session::put($timerSesiKey, $waktuMulaiSesi);
                        if ($pesertaAlatTesSesi) {
                            $pesertaAlatTesSesi->update(['waktu_mulai_sesi' => now()]);
                        }
                    }
                }

                $sisaWaktuSesiDetik = max(0, $durasiSesiDetik - (now()->timestamp - $waktuMulaiSesi));

                if ($sisaWaktuSesiDetik <= 0) {
                    // Waktu alat tes ini habis: tutup alat tes ini saja, alat tes berikutnya tetap dikerjakan
                    $this->tutupAlatTes($sesiId, $kodeAlatTesAktif, $soalDummy);
                    return redirect()->route('peserta.tes.kerjakan', $sesiId);
                }
            }
        }

        $soalNomorAlatIni   = $soal['nomor'];
        $alatTesIndex       = 0;
        foreach ($daftarAlatTes as $idx => $kode) {
            if (isset($soalDummy[$kode]) && $kode === $kodeAlatTes) {
                $alatTesIndex = $idx;
                break;
            }
        }

        $alatTesDenganSoal = [];
        foreach ($daftarAlatTes as $kode) {
            if (isset($soalDummy[$kode])) {
                $alatTesDenganSoal[] = $kode;
            }
        }

        $jawabanRecord = JawabanPeserta::where('user_id', Auth::id())
            ->where('sesi_tes_id', $sesiId)
            ->where('soal_id', $soal['id'])
            ->first();
        $savedAnswer = $jawabanRecord?->opsi_dipilih_id;
        $savedAnswerTeks = $jawabanRecord?->jawaban_teks;

        $soalIds = collect($daftarSoalFlat)->pluck('soal.id')->filter()->values();
        $sudahDijawabIds = JawabanPeserta::where('user_id', Auth::id())
            ->where('sesi_tes_id', $sesiId)
            ->whereIn('soal_id', $soalIds)
            ->where(function($q) {
                $q->whereNotNull('opsi_dipilih_id')
                  ->orWhere(function($q2) {
                      $q2->whereNotNull('jawaban_teks')->where('jawaban_teks', '!=', '');
                  });
            })
            ->pluck('soal_id')
            ->toArray();

        $daftar_nomor_soal = collect($daftarSoalFlat)->map(function($item, $step) use ($currentStep, $sudahDijawabIds) {
            return [
                'step'          => $step,
                'nomor_soal'    => $item['soal']['nomor'],
                'kode_alat_tes' => $item['kode_alat_tes'],
                'sudah_dijawab' => in_array($item['soal']['id'], $sudahDijawabIds),
                'is_current'    => $step === $currentStep,
                'tipe_format'   => $item['soal']['tipe_format'] ?? 'pilihan_ganda',
            ];
        })->all();

        $sesiIdView           = $sesiId;
        $nama_sesi            = $sesi['nama_sesi'];
        $kode_alat_tes        = $kodeAlatTes;
        $nama_alat_tes        = $soalDummy[$kodeAlatTes]['nama_lengkap'];
        $format_dasar         = $soalDummy[$kodeAlatTes]['format_dasar'];
        $alat_tes_index       = $alatTesIndex;
        $total_alat_tes       = count($alatTesDenganSoal);
        $soal_nomor           = $currentStep + 1;
        $soal_total           = count($soalDummy[$kodeAlatTes]['soal']);
        $soal_posisi_global   = $currentStep;
        $soal_total_global    = count($daftarSoalFlat);
        $soal_data            = $soal;
        $saved_answer         = $savedAnswer;
        $is_first_soal        = $currentStep === 0;
        $is_last_soal         = $currentStep === count($daftarSoalFlat) - 1;

        $subtesUrutanIst = ['SE','WA','AN','GE','RA','ZR','FA','WU','ME'];
        $kode_subtes_index = $kodeSubtesTimer
            ? (array_search($kodeSubtesTimer, $subtesUrutanIst) + 1)
            : null;
        $kode_subtes_total = count($subtesUrutanIst);

        $is_last_soal_subtes = false;
        if ($kodeAlatTes === 'IST' && !$is_last_soal) {
            $nextIdx = $currentStep + 1;
            if ($nextIdx < count($daftarSoalFlat)) {
                $subtesNext = $this->getKodeSubtesIst($daftarSoalFlat[$nextIdx]['soal']['nomor'] ?? 0);
                $is_last_soal_subtes = ($kodeSubtesTimer !== $subtesNext);
            }
        }

        return view('peserta.pengerjaan-soal', [
            'sesiId'            => $sesiIdView,
            'nama_sesi'         => $nama_sesi,
            'kode_alat_tes'     => $kode_alat_tes,
            'nama_alat_tes'     => $nama_alat_tes,
            'format_dasar'      => $format_dasar,
            'alat_tes_index'    => $alat_tes_index,
            'total_alat_tes'    => $total_alat_tes,
            'soal_nomor'        => $soal_nomor,
            'soal_total'        => $soal_total,
            'soal_posisi_global' => $soal_posisi_global,
            'soal_total_global' => $soal_total_global,
            'soal_data'         => $soal_data,
            'saved_answer'      => $saved_answer,
            'saved_answer_teks' => $savedAnswerTeks,
            'is_first_soal'     => $is_first_soal,
            'is_last_soal'      => $is_last_soal,
            'daftar_nomor_soal' => $daftar_nomor_soal,
            'sisa_waktu_sesi_detik' => $sisaWaktuSesiDetik ?? null,
            'durasi_sesi_detik'     => $durasiSesiDetik ?? null,
            'sisa_waktu_detik'      => $sisaWaktuDetik ?? null,
            'durasi_subtes'         => $durasiSubtes ?? null,
            'kode_subtes_timer'     => $kodeSubtesTimer ?? null,
            'is_ist'                => $isIST ?? false,
            'detik_per_soal'        => $detikPerSoal ?? null,
            'sisa_detik_per_soal'   => $sisaDetikPerSoal ?? null,
            'is_last_soal_subtes'   => $is_last_soal_subtes,
            'kode_subtes_index'     => $kode_subtes_index,
            'kode_subtes_total'     => $kode_subtes_total,
        ]);
    }

    public function panduanPapi(int $sesiId)
    {
        $sesi = $this->getSesiById($sesiId);
        if (!$sesi) return redirect()->route('peserta.dashboard');
        $alatTes = \App\Models\AlatTes::where('kode', 'PAP')->first();
        return view('peserta.panduan-papi', ['sesiId' => $sesiId, 'info' => $alatTes?->ringkasanPengerjaan()]);
    }

    public function panduanPapiMulai(int $sesiId)
    {
        Session::put($this->sessionKey($sesiId, 'papi_panduan_selesai'), true);
        return redirect()->route('peserta.tes.kerjakan', $sesiId);
    }

    public function panduanKraepelin(int $sesiId)
    {
        $sesi = $this->getSesiById($sesiId);
        if (!$sesi) return redirect()->route('peserta.dashboard');
        $alatTes = \App\Models\AlatTes::where('kode', 'KRP')->orWhere('pola_skoring', 'grid')->first();
        $kolomPertama = $alatTes?->soal()->orderBy('nomor')->value('teks_soal');

        return view('peserta.panduan-kraepelin', [
            'sesiId' => $sesiId,
            'info' => $alatTes?->ringkasanPengerjaan(),
            // Satu kolom berisi N angka -> N-1 penjumlahan
            'jumlahPenjumlahan' => $kolomPertama ? count(explode(',', $kolomPertama)) - 1 : null,
        ]);
    }

    public function panduanKraepelinMulai(int $sesiId)
    {
        Session::put($this->sessionKey($sesiId, 'kraepelin_panduan_selesai'), true);
        return redirect()->route('peserta.tes.kraepelin', $sesiId);
    }

    public function panduanEpps(int $sesiId)
    {
        $sesi = $this->getSesiById($sesiId);
        if (!$sesi) return redirect()->route('peserta.dashboard');
        $alatTes = \App\Models\AlatTes::where('kode', 'EPPS')->first();
        return view('peserta.panduan-epps', [
            'sesiId'  => $sesiId,
            'info'    => $alatTes?->ringkasanPengerjaan(),
        ]);
    }

    public function panduanEppsMulai(int $sesiId)
    {
        Session::put($this->sessionKey($sesiId, 'epps_panduan_selesai'), true);
        return redirect()->route('peserta.tes.kerjakan', $sesiId);
    }

    /**
     * Data panduan satu subtes IST dari DB (bukan angka tetap): jumlah soal, durasi timer subtes
     * (dimensi_alat_tes.durasi_detik, default 420 dtk seperti di kerjakan()), dan urutan subtes.
     */
    private function infoSubtesIst(string $kodeSubtes): array
    {
        $ist = \App\Models\AlatTes::where('kode', 'IST')->first();
        $perSubtes = $ist ? $ist->soal()->pluck('nomor')->countBy(fn ($n) => self::getKodeSubtesIst((int) $n)) : collect();
        $urutan = collect(['SE', 'WA', 'AN', 'GE', 'RA', 'ZR', 'FA', 'WU', 'ME'])->filter(fn ($k) => $perSubtes->has($k))->values();
        $dimensi = $ist?->dimensiAlatTes()->where('kode_dimensi', $kodeSubtes)->first();

        return [
            'urutanSubtes' => $urutan->all(),
            'jumlahSoal' => $perSubtes[$kodeSubtes] ?? 0,
            'durasiDetik' => (int) ($dimensi?->durasi_detik ?? 420),
        ];
    }

    public function panduanIst(int $sesiId, string $kodeSubtes)
    {
        $sesi = $this->getSesiById($sesiId);
        if (!$sesi) return redirect()->route('peserta.dashboard');
        $valid = ['SE','WA','AN','GE','RA','ZR','FA','WU'];
        if (!in_array($kodeSubtes, $valid)) return redirect()->route('peserta.tes.kerjakan', $sesiId);
        return view('peserta.panduan-ist-subtes', ['sesiId' => $sesiId, 'kodeSubtes' => $kodeSubtes] + $this->infoSubtesIst($kodeSubtes));
    }

    public function panduanIstMulai(int $sesiId, string $kodeSubtes)
    {
        Session::put($this->sessionKey($sesiId, "ist_panduan_{$kodeSubtes}_selesai"), true);
        return redirect()->route('peserta.tes.kerjakan', $sesiId);
    }

    public function hafalanMe(int $sesiId)
    {
        $sesi = $this->getSesiById($sesiId);
        if (!$sesi) {
            return redirect()->route('peserta.dashboard');
        }
        // Setelah fase hafalan selesai, daftar kata tidak boleh dibuka lagi lewat URL
        if (Session::get($this->sessionKey($sesiId, 'me_hafalan_selesai'))) {
            return redirect()->route('peserta.tes.kerjakan', $sesiId);
        }
        return view('peserta.hafalan-me', ['sesiId' => $sesiId] + $this->infoSubtesIst('ME'));
    }

    public function hafalanMeSelesai(Request $request, int $sesiId)
    {
        Session::put($this->sessionKey($sesiId, 'me_hafalan_selesai'), true);
        return redirect()->route('peserta.tes.kerjakan', $sesiId);
    }

    public function timeoutSesi(Request $request, int $sesiId)
    {
        $sesi = $this->getSesiById($sesiId);
        if (!$sesi) {
            return redirect()->route('peserta.tes.kerjakan', $sesiId)->with('error', 'Sesi tes tidak ditemukan.');
        }

        // Waktu total alat tes aktif habis (dipanggil timer di browser). Dulu semua soal ditimpa kosong
        // sehingga jawaban yang sudah diisi hilang; sekarang hanya soal yang belum dijawab yang dicatat kosong.
        $soalDummy = $this->getSoalPeserta();
        $aktif = Session::get($this->sessionKey($sesiId, 'kode_alat_tes_aktif'));
        if ($aktif && isset($soalDummy[$aktif]) && in_array($aktif, $sesi['daftar_alat_tes_ditugaskan'], true)) {
            $this->tutupAlatTes($sesiId, $aktif, $soalDummy);
        }

        return redirect()->route('peserta.tes.kerjakan', $sesiId);
    }

    /** Simpan jawaban soal aktif bila peserta mengisinya. Mengembalikan false bila kosong. */
    private function simpanJawabanTerisi(Request $request, int $sesiId, int $soalId, string $tipeFormat): bool
    {
        $isian = in_array($tipeFormat, ['isian_teks', 'isian_angka']);
        $nilai = $request->input($isian ? 'jawaban_teks' : 'opsi_id');
        if ($nilai === null || $nilai === '') {
            return false;
        }

        JawabanPeserta::updateOrCreate(
            ['user_id' => Auth::id(), 'sesi_tes_id' => $sesiId, 'soal_id' => $soalId],
            $isian
                ? ['jawaban_teks' => $nilai, 'opsi_dipilih_id' => null, 'waktu_jawab' => now()]
                : ['opsi_dipilih_id' => (int) $nilai, 'jawaban_teks' => null, 'waktu_jawab' => now()]
        );

        return true;
    }

    public function jawab(Request $request, int $sesiId)
    {
        $sesi = $this->getSesiById($sesiId);
        if (!$sesi) {
            return redirect()->route('peserta.dashboard')->with('error', 'Sesi tes tidak ditemukan.');
        }

        $soalDummy     = $this->getSoalPeserta();
        $daftarAlatTes = $sesi['daftar_alat_tes_ditugaskan'];

        $kodeAlatTesAktif = Session::get($this->sessionKey($sesiId, 'kode_alat_tes_aktif'));
        $daftarSoalFlat = [];
        if ($kodeAlatTesAktif && isset($soalDummy[$kodeAlatTesAktif])) {
            foreach ($soalDummy[$kodeAlatTesAktif]['soal'] as $soal) {
                $daftarSoalFlat[] = [
                    'kode_alat_tes' => $kodeAlatTesAktif,
                    'soal'          => $soal,
                ];
            }
        }

        $daftarSoalFlat = $this->reorderSoalFlat($daftarSoalFlat, $kodeAlatTesAktif, $sesiId);

        $currentStep = (int) Session::get($this->sessionKey($sesiId, 'current_step'), 0);

        if ($currentStep >= count($daftarSoalFlat)) {
            return redirect()->route('peserta.tes.selesai', $sesiId);
        }

        $soal = $daftarSoalFlat[$currentStep]['soal'];
        $soalId = $soal['id'];
        $tipeFormat = $soal['tipe_format'] ?? 'pilihan_ganda';

        // Halaman yang dikirim harus = soal aktif di session. Bila tidak (klik ganda, tombol back,
        // dua tab, kirim ulang), jangan simpan: dulu opsi soal lain ikut tersimpan ke soal ini.
        $opsiDikirim = $request->input('opsi_id');
        $tidakSinkron = ($request->filled('soal_id') && (int) $request->input('soal_id') !== (int) $soalId)
            || ($opsiDikirim !== null && $opsiDikirim !== ''
                && ! \App\Models\OpsiJawaban::whereKey((int) $opsiDikirim)->where('soal_id', $soalId)->exists());
        if ($tidakSinkron) {
            return redirect()->route('peserta.tes.kerjakan', $sesiId);
        }

        // Pindah lewat daftar nomor / tombol Sebelumnya: simpan jawaban yang sudah dipilih (boleh kosong),
        // lalu buka soal tujuan. Tidak berlaku untuk alat tes ber-timer per soal (wajib maju lewat Selanjutnya).
        if ($request->filled('tujuan_step')) {
            $tujuan = (int) $request->input('tujuan_step');
            $timerPerSoal = (bool) \App\Models\AlatTes::where('kode', $kodeAlatTesAktif)->value('batas_waktu_per_soal_aktif');
            $lintasSubtes = $kodeAlatTesAktif === 'IST' && isset($daftarSoalFlat[$tujuan])
                && $this->getKodeSubtesIst($soal['nomor'] ?? 0) !== $this->getKodeSubtesIst($daftarSoalFlat[$tujuan]['soal']['nomor'] ?? 0);
            if (! isset($daftarSoalFlat[$tujuan]) || $timerPerSoal || $lintasSubtes) {
                return redirect()->route('peserta.tes.kerjakan', $sesiId)->with('error', $lintasSubtes
                    ? 'Tidak dapat pindah ke subtes lain. Selesaikan subtes saat ini terlebih dahulu sesuai urutan.'
                    : 'Tidak dapat berpindah ke soal tersebut.');
            }
            Session::forget($this->sessionKey($sesiId, 'timer_per_soal_' . $soalId));
            $this->simpanJawabanTerisi($request, $sesiId, $soalId, $tipeFormat);
            Session::put($this->sessionKey($sesiId, 'current_step'), $tujuan);

            return redirect()->route('peserta.tes.kerjakan', $sesiId);
        }

        Session::forget($this->sessionKey($sesiId, 'timer_per_soal_' . $soalId));

        $timerExpired = $request->boolean('timer_expired');
        $kosong = ! $this->simpanJawabanTerisi($request, $sesiId, $soalId, $tipeFormat);
        if ($kosong && ! $timerExpired) {
            $pesan = in_array($tipeFormat, ['isian_teks', 'isian_angka']) ? 'Silakan isi jawaban terlebih dahulu.' : 'Silakan pilih jawaban terlebih dahulu.';
            return redirect()->route('peserta.tes.kerjakan', $sesiId)->with('error', $pesan);
        }

        $nextStep = $currentStep + 1;
        if ($nextStep >= count($daftarSoalFlat)) {
            // Tandai alat tes ini selesai (penting untuk alat tes ber-timer-per-soal
            // yang soalnya boleh kosong, agar kerjakan() tidak load ulang dari Q1)
            $this->tutupAlatTes($sesiId, $kodeAlatTesAktif, $soalDummy);
            return redirect()->route('peserta.tes.kerjakan', $sesiId);
        }

        if ($kodeAlatTesAktif === 'IST' && isset($daftarSoalFlat[$nextStep])) {
            $nomorCurrent  = $daftarSoalFlat[$currentStep]['soal']['nomor'] ?? 0;
            $nomorNext     = $daftarSoalFlat[$nextStep]['soal']['nomor'] ?? 0;
            $subtesCurrent = $this->getKodeSubtesIst($nomorCurrent);
            $subtesNext    = $this->getKodeSubtesIst($nomorNext);

            if ($subtesCurrent !== $subtesNext) {
                $soalIdsSubtes = collect($daftarSoalFlat)
                    ->filter(fn($item) => $this->getKodeSubtesIst($item['soal']['nomor'] ?? 0) === $subtesCurrent)
                    ->pluck('soal.id')
                    ->all();

                $terjawabCount = JawabanPeserta::where('user_id', Auth::id())
                    ->where('sesi_tes_id', $sesiId)
                    ->whereIn('soal_id', $soalIdsSubtes)
                    ->where(function ($q) {
                        $q->whereNotNull('opsi_dipilih_id')
                          ->orWhere(fn($q2) => $q2->whereNotNull('jawaban_teks')->where('jawaban_teks', '!=', ''));
                    })
                    ->count();

                $belumDijawab = count($soalIdsSubtes) - $terjawabCount;
                if ($belumDijawab > 0) {
                    return redirect()->route('peserta.tes.kerjakan', $sesiId)
                        ->with('error', "Masih ada {$belumDijawab} soal di subtes {$subtesCurrent} yang belum dijawab. Silakan lengkapi terlebih dahulu.");
                }
            }
        }

        Session::put($this->sessionKey($sesiId, 'current_step'), $nextStep);

        return redirect()->route('peserta.tes.kerjakan', $sesiId);
    }

    public function selesai(int $sesiId)
    {
        $sesi = $this->getSesiById($sesiId);
        if (!$sesi) {
            return redirect()->route('peserta.dashboard')->with('error', 'Sesi tes tidak ditemukan.');
        }

        $soalDummy     = $this->getSoalPeserta();
        $daftarAlatTes = $sesi['daftar_alat_tes_ditugaskan'];
        $userId        = Auth::id();

        $pesertaSesiTesId = $sesi['peserta_sesi_tes_id'];
        $alatTesByKode = $this->getAlatTesByKode($pesertaSesiTesId);

        // Jangan menutup sesi selama masih ada alat tes yang belum dikerjakan (mis. URL dibuka langsung)
        if ($this->alatTesBelumSelesai($sesiId, $daftarAlatTes, $soalDummy, $alatTesByKode)) {
            return redirect()->route('peserta.tes.kerjakan', $sesiId);
        }

        $skorHasil = [];

        foreach ($daftarAlatTes as $kodeAlat) {
            if (!isset($soalDummy[$kodeAlat])) {
                continue;
            }

            $alatTesId = $alatTesByKode[$kodeAlat] ?? null;
            if (!$alatTesId) {
                continue;
            }

            $kelompokSegmen = $this->scoringService->kelompokSegmen(Auth::user(), \App\Models\AlatTes::findOrFail($alatTesId));

            $skorHasil[$kodeAlat] = $this->scoringService->dispatch(
                $userId,
                $sesiId,
                $alatTesId,
                $kelompokSegmen
            );
        }

        PesertaSesiTes::where('user_id', Auth::id())
            ->where('sesi_tes_id', $sesiId)
            ->update([
                'status_pengerjaan' => 'Selesai',
                'tanggal_pengerjaan' => now(),
            ]);

        return view('peserta.tes-selesai', [
            'sesiId'  => $sesiId,
            'namaSesi' => $sesi['nama_sesi'],
            'skorHasil' => $skorHasil,
        ]);
    }

    public function kerjakanGrid(Request $request, int $sesiId)
    {
        $sesi = $this->getSesiById($sesiId);
        if (!$sesi) {
            return redirect()->route('peserta.dashboard')->with('error', 'Sesi tes tidak ditemukan.');
        }

        if (!Session::get($this->sessionKey($sesiId, 'kraepelin_panduan_selesai'))) {
            return redirect()->route('peserta.tes.panduan-kraepelin', $sesiId);
        }

        $soalData = $this->getSoalPeserta();

        $alatTesGrid = null;
        $kodeGrid = null;
        foreach ($sesi['daftar_alat_tes_ditugaskan'] as $kode) {
            if (isset($soalData[$kode]) &&
                ($soalData[$kode]['format_dasar'] === 'Grid' ||
                 ($soalData[$kode]['pola_skoring'] ?? '') === 'grid')) {
                $alatTesGrid = $soalData[$kode];
                $kodeGrid = $kode;
                break;
            }
        }

        if (!$alatTesGrid) {
            return redirect()->route('peserta.tes.kerjakan', $sesiId)
                ->with('error', 'Tidak ada soal Kraepelin di sesi ini.');
        }

        $alatTesId = \App\Models\AlatTes::where('kode', $kodeGrid)->value('id');

        // Persistent countdown: set waktu_mulai saat pertama kali masuk
        $pesertaSesi = PesertaSesiTes::where('user_id', Auth::id())
            ->where('sesi_tes_id', $sesiId)
            ->first();

        if ($pesertaSesi && !$pesertaSesi->waktu_mulai) {
            $pesertaSesi->update([
                'waktu_mulai'         => now(),
                'tanggal_pengerjaan'  => now()->toDateString(),
            ]);
            $pesertaSesi->refresh();
        }

        $alatTesModel = \App\Models\AlatTes::find($alatTesId);
        $durasiDetik  = ($alatTesModel?->durasi_total_menit ?? 60) * 60;
        // Waktu Kraepelin dihitung sejak Kraepelin dimulai, bukan sejak awal sesi
        // (dulu peserta yang mengerjakan IST dulu langsung kehabisan waktu Kraepelin)
        $mulaiKraepelin = PesertaAlatTes::firstOrCreate(['peserta_sesi_tes_id' => $pesertaSesi->id, 'alat_tes_id' => $alatTesId]);
        if (!$mulaiKraepelin->waktu_mulai_sesi) {
            $mulaiKraepelin->update(['waktu_mulai_sesi' => now()]);
        }
        $detikBerjalan = (int) $mulaiKraepelin->waktu_mulai_sesi->diffInSeconds(now());
        $sisaDetik = (int) max(0, $durasiDetik - $detikBerjalan);

        if ($sisaDetik <= 0) {
            $this->tutupAlatTes($sesiId, $kodeGrid, $soalData);
            return redirect()->route('peserta.tes.kerjakan', $sesiId);
        }

        $sudahDikerjakan = \App\Models\GridInputPeserta::where('user_id', Auth::id())
            ->where('sesi_tes_id', $sesiId)
            ->where('alat_tes_id', $alatTesId)
            ->select('kolom_ke')
            ->distinct()
            ->pluck('kolom_ke')
            ->toArray();

        $semuaKolom = collect($alatTesGrid['soal'])->sortBy('nomor')->values();
        $kolomAktif = $semuaKolom->firstWhere(
            fn($k) => !in_array($k['nomor'], $sudahDikerjakan)
        );

        if (!$kolomAktif) {
            // Semua kolom selesai: lanjut ke alat tes berikutnya (kerjakan() ke halaman selesai bila tidak ada)
            return redirect()->route('peserta.tes.kerjakan', $sesiId);
        }

        $adaTimerPerKolom = $alatTesModel?->batas_waktu_per_soal_aktif ?? false;
        $detikPerKolom    = $alatTesModel?->batas_waktu_per_soal_detik ?? 60;

        $sisaDetikPerKolom = $detikPerKolom;
        if ($adaTimerPerKolom) {
            $pesertaAlatTes = PesertaAlatTes::where('peserta_sesi_tes_id', $pesertaSesi->id)
                ->where('alat_tes_id', $alatTesId)
                ->first();

            $kolomAktifNomor = (int) $kolomAktif['nomor'];

            if (!$pesertaAlatTes) {
                $pesertaAlatTes = PesertaAlatTes::create([
                    'peserta_sesi_tes_id' => $pesertaSesi->id,
                    'alat_tes_id'         => $alatTesId,
                    'waktu_mulai_kolom'   => now(),
                    'kolom_ke'            => $kolomAktifNomor,
                ]);
                $sisaDetikPerKolom = $detikPerKolom;
            } elseif (!$pesertaAlatTes->kolom_ke) {
                $pesertaAlatTes->update([
                    'waktu_mulai_kolom' => now(),
                    'kolom_ke'          => $kolomAktifNomor,
                ]);
                $sisaDetikPerKolom = $detikPerKolom;
            } elseif ($pesertaAlatTes->kolom_ke == $kolomAktifNomor) {
                if (!$pesertaAlatTes->waktu_mulai_kolom) {
                    $pesertaAlatTes->update(['waktu_mulai_kolom' => now()]);
                    $sisaDetikPerKolom = $detikPerKolom;
                } else {
                    $sisaDetikPerKolom = (int) max(0, $detikPerKolom - $pesertaAlatTes->waktu_mulai_kolom->diffInSeconds(now()));
                    if ($sisaDetikPerKolom <= 0) {
                        $sudahAda = \App\Models\GridInputPeserta::where('user_id', Auth::id())
                            ->where('sesi_tes_id', $sesiId)
                            ->where('alat_tes_id', $alatTesId)
                            ->where('kolom_ke', $kolomAktifNomor)
                            ->exists();

                        if (!$sudahAda) {
                            $barisPertama = $kolomAktif['angka'][0] ?? null;
                            if ($barisPertama !== null) {
                                \App\Models\GridInputPeserta::create([
                                    'user_id'          => Auth::id(),
                                    'sesi_tes_id'      => $sesiId,
                                    'alat_tes_id'      => $alatTesId,
                                    'kolom_ke'         => $kolomAktifNomor,
                                    'baris_ke'         => 1,
                                    'jawaban_peserta'  => 0,
                                    'jawaban_benar'    => 0,
                                    'is_benar'         => false,
                                    'waktu_input'      => now(),
                                ]);
                            }
                        }

                        $pesertaAlatTes->update([
                            'waktu_mulai_kolom' => now(),
                        ]);

                        return redirect()->route('peserta.tes.kraepelin', $sesiId);
                    }
                }
            } else {
                $pesertaAlatTes->update([
                    'waktu_mulai_kolom' => now(),
                    'kolom_ke'          => $kolomAktifNomor,
                ]);
                $sisaDetikPerKolom = $detikPerKolom;
            }
        }

        return view('peserta.kraepelin', [
            'sesiId'                 => $sesiId,
            'nama_sesi'              => $sesi['nama_sesi'],
            'kodeGrid'               => $kodeGrid,
            'alatTesId'              => $alatTesId,
            'kolomAktif'             => $kolomAktif,
            'totalKolom'             => $semuaKolom->count(),
            'kolomSelesai'           => count($sudahDikerjakan),
            'adaTimerPerKolom'       => $adaTimerPerKolom,
            'detikPerKolom'          => $detikPerKolom,
            'sisaDetikPerKolom'      => $sisaDetikPerKolom,
            'sisaDetikKeseluruhan'  => $sisaDetik,
            'angka'                  => $kolomAktif['angka'],
            // Kolom berikutnya dikirim di awal agar browser bisa langsung pindah kolom tanpa
            // menunggu respons simpan (selama menunggu, ketikan peserta dulu terbuang).
            'kolomBerikut'           => $semuaKolom->first(
                fn($k) => $k['nomor'] > $kolomAktif['nomor'] && !in_array($k['nomor'], $sudahDikerjakan)
            ),
        ]);
    }

    public function simpanKolomGrid(Request $request, int $sesiId)
    {
        $request->validate([
            'alat_tes_id' => 'required|integer|exists:alat_tes,id',
            'kolom_ke'    => 'required|integer|min:1',
            'jawaban'     => 'nullable|array',
            'jawaban.*'   => 'nullable|integer|min:0|max:9',
        ]);

        $sesi = $this->getSesiById($sesiId);
        if (!$sesi) {
            return redirect()->route('peserta.dashboard')->with('error', 'Sesi tes tidak ditemukan.');
        }

        $userId = Auth::id();
        $alatTesId = (int) $request->input('alat_tes_id');
        $kolomKe = (int) $request->input('kolom_ke');
        $jawaban = $request->input('jawaban', []);

        // Angka kolom diambil dari DB, bukan dari request: input hidden bisa diubah peserta.
        $alat = \App\Models\AlatTes::find($alatTesId);
        $isGrid = $alat && ($alat->format_dasar === 'Grid' || ($alat->pola_skoring ?? '') === 'grid');
        $teksSoal = $isGrid && in_array($alat->kode, $sesi['daftar_alat_tes_ditugaskan'], true)
            ? $alat->soal()->where('nomor', $kolomKe)->value('teks_soal')
            : null;
        if ($teksSoal === null) {
            return redirect()->route('peserta.tes.kraepelin', $sesiId);
        }
        $angka = array_map('intval', explode(',', $teksSoal));

        foreach ($jawaban as $barisKe => $jawabanPeserta) {
            if ($jawabanPeserta === null || $jawabanPeserta === '') continue;

            $i = (int) $barisKe;
            if ($i < 0 || $i >= count($angka) - 1) continue;
            $angkaBawah = $angka[$i];
            $angkaAtas  = $angka[$i + 1];
            $benar = ($angkaBawah + $angkaAtas) % 10;
            $isBenar = ((int) $jawabanPeserta) === $benar;

            \App\Models\GridInputPeserta::updateOrCreate(
                [
                    'user_id'     => $userId,
                    'sesi_tes_id' => $sesiId,
                    'alat_tes_id' => $alatTesId,
                    'kolom_ke'    => $kolomKe,
                    'baris_ke'    => $i + 1,
                ],
                [
                    'jawaban_peserta' => (int) $jawabanPeserta,
                    'jawaban_benar'   => $benar,
                    'is_benar'        => $isBenar,
                    'waktu_input'     => now(),
                ]
            );
        }

        // Kolom yang dikirim tanpa jawaban tetap ditandai selesai (sama seperti saat waktu kolom habis
        // di kerjakanGrid), agar urutan kolom di server selalu sama dengan yang tampil di browser.
        $adaIsian = \App\Models\GridInputPeserta::where('user_id', $userId)->where('sesi_tes_id', $sesiId)
            ->where('alat_tes_id', $alatTesId)->where('kolom_ke', $kolomKe)->exists();
        if (! $adaIsian) {
            \App\Models\GridInputPeserta::create([
                'user_id' => $userId, 'sesi_tes_id' => $sesiId, 'alat_tes_id' => $alatTesId,
                'kolom_ke' => $kolomKe, 'baris_ke' => 1, 'jawaban_peserta' => 0,
                'jawaban_benar' => 0, 'is_benar' => false, 'waktu_input' => now(),
            ]);
        }

        $this->scoringService->rekapKolomGrid($userId, $sesiId, $alatTesId, $kolomKe);

        return redirect()->route('peserta.tes.kraepelin', $sesiId);
    }

    public function logAktivitas(Request $request, int $sesiId): \Illuminate\Http\JsonResponse
    {
        $pesertaSesi = PesertaSesiTes::where('sesi_tes_id', $sesiId)
            ->where('user_id', Auth::id())
            ->first();

        if (!$pesertaSesi) {
            return response()->json(['ok' => false], 403);
        }

        $tipeMap = [
            'keluar_fullscreen' => true,
            'pindah_tab'        => true,
            'halaman_ditutup'   => true,
            'disconnect'        => false,
            'reconnect'         => false,
        ];

        $tipe = $request->input('tipe');
        if (!array_key_exists($tipe, $tipeMap)) {
            return response()->json(['ok' => false], 422);
        }

        \App\Models\LogAktivitasTes::create([
            'peserta_sesi_tes_id' => $pesertaSesi->id,
            'tipe_kejadian'       => $tipe,
            'mencurigakan'        => $tipeMap[$tipe],
            'keterangan'          => $request->input('keterangan'),
            'created_at'          => now(),
        ]);

        return response()->json(['ok' => true]);
    }
}
