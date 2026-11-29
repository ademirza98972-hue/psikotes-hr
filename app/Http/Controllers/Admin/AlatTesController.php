<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\PerbaruiAlatTesRequest;
use App\Http\Requests\SimpanAlatTesRequest;
use App\Http\Requests\SimpanDimensiAlatTesRequest;
use App\Http\Requests\SimpanLevelDimensiRequest;
use App\Http\Requests\UploadNormaAlatTesRequest;
use App\Models\AlatTes;
use App\Models\DimensiAlatTes;
use App\Models\LevelDimensi;
use App\Models\NormaKonversi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AlatTesController extends Controller
{
    public function index(Request $request): View
    {
        $perPage = $this->getPerPage($request, 12);

        $alatTes = AlatTes::withCount(['soal', 'dimensiAlatTes', 'normaKonversi'])
            ->orderBy('nama')
            ->paginate($perPage)
            ->withQueryString();

        return view('admin.alat-tes.index', [
            'alatTes'       => $alatTes,
            'ringkasan'     => [
                'alat'    => AlatTes::count(),
                'aktif'   => AlatTes::where('is_aktif', true)->count(),
                'soal'    => \App\Models\Soal::whereHas('alatTes')->count(),
                'dimensi' => DimensiAlatTes::whereHas('alatTes')->count(),
                'norma'   => NormaKonversi::whereIn('alat_tes_id', AlatTes::select('id'))->count(),
            ],
            'pilihanFormat' => ['Pilihan Ganda', 'Skala Likert', 'Forced Choice', 'Grid', 'Mixed'],
            // ?tambah=1 / ?ubah={id} → modal langsung terbuka (tautan lama /tambah & /{id}/edit diarahkan ke sini)
            'bukaTambah'    => $request->boolean('tambah'),
            'bukaUbah'      => $request->filled('ubah') ? AlatTes::find((int) $request->input('ubah')) : null,
        ]);
    }

    public function tambah(): RedirectResponse
    {
        return redirect()->route('admin.alat-tes.index', ['tambah' => 1]);
    }

    public function simpan(SimpanAlatTesRequest $request): RedirectResponse
    {
        $data = $request->validated();

        AlatTes::create([
            'nama' => $data['nama'],
            'kode' => $data['kode'],
            'deskripsi' => $data['deskripsi'] ?? null,
            'format_dasar' => $data['format_dasar'],
            'pola_skoring' => $data['pola_skoring'],
            'jumlah_soal' => $data['jumlah_soal'] ?? null,
            'durasi_total_menit' => $data['durasi_total_menit'] ?? null,
            'batas_waktu_per_soal_aktif' => $request->boolean('batas_waktu_per_soal_aktif'),
            'batas_waktu_per_soal_detik' => $data['batas_waktu_per_soal_detik'] ?? null,
            'is_sensitif' => $request->boolean('is_sensitif'),
            'is_aktif' => true,
        ]);

        return redirect()
            ->route('admin.alat-tes.index')
            ->with($this::FLASH_SUCCESS, "Alat tes '{$data['nama']}' berhasil disimpan.");
    }

    public function edit(int $id): RedirectResponse
    {
        AlatTes::findOrFail($id);

        return redirect()->route('admin.alat-tes.index', ['ubah' => $id]);
    }

    public function update(PerbaruiAlatTesRequest $request, int $id): RedirectResponse
    {
        $data = $request->validated();

        $alatTes = AlatTes::findOrFail($id);
        $alatTes->update([
            'nama' => $data['nama'],
            'kode' => $data['kode'],
            'deskripsi' => $data['deskripsi'] ?? null,
            'format_dasar' => $data['format_dasar'],
            'pola_skoring' => $data['pola_skoring'],
            'jumlah_soal' => $data['jumlah_soal'] ?? null,
            'durasi_total_menit' => $data['durasi_total_menit'] ?? null,
            'batas_waktu_per_soal_aktif' => $request->boolean('batas_waktu_per_soal_aktif'),
            'batas_waktu_per_soal_detik' => $data['batas_waktu_per_soal_detik'] ?? null,
            'is_sensitif' => $request->boolean('is_sensitif'),
        ]);

        return redirect()
            ->route('admin.alat-tes.index')
            ->with($this::FLASH_SUCCESS, "Alat tes '{$data['nama']}' berhasil diperbarui.");
    }

    public function hapus(int $id): RedirectResponse
    {
        $alatTes = AlatTes::findOrFail($id);
        $nama = $alatTes->nama;
        $alatTes->deleted_by = Auth::id();
        $alatTes->save();
        $alatTes->delete();

        return redirect()
            ->route('admin.alat-tes.index')
            ->with($this::FLASH_SUCCESS, "Alat tes '{$nama}' berhasil dihapus.");
    }

    public function norma(Request $request, int $id): View
    {
        $alatTes = AlatTes::findOrFail($id);
        $dimensi = DimensiAlatTes::where('alat_tes_id', $id)->orderBy('urutan')->get();
        $jumlahNorma = NormaKonversi::where('alat_tes_id', $id)->count();

        // Hanya dimensi yang punya norma yang jadi tab; jumlah baris per dimensi untuk label tab
        $barisPerDimensi = NormaKonversi::where('alat_tes_id', $id)
            ->selectRaw('dimensi_id, COUNT(*) as n')->groupBy('dimensi_id')->pluck('n', 'dimensi_id');
        $dimensiNorma = $dimensi->filter(fn ($d) => isset($barisPerDimensi[$d->id]))->values();
        $dipilih = $dimensiNorma->firstWhere('id', (int) $request->input('dimensi')) ?? $dimensiNorma->first();

        // Matriks seperti buku manual: per tahap, baris = skor mentah, kolom = kelompok, sel = skor hasil.
        // Hanya tampilan — data & lookup skoring tetap baris per baris di norma_konversi.
        $matriks = [];
        if ($dipilih) {
            $semua = NormaKonversi::where('alat_tes_id', $id)->where('dimensi_id', $dipilih->id)
                ->orderBy('tahap')->orderBy('skor_mentah_min')->orderBy('skor_mentah_max')
                ->get(['kelompok_segmen', 'tahap', 'skor_mentah_min', 'skor_mentah_max', 'skor_hasil']);

            foreach ($semua->groupBy('tahap') as $tahap => $baris) {
                $kolom = $baris->pluck('kelompok_segmen')->unique()->sort(SORT_NATURAL)->values();
                $sel = [];
                foreach ($baris as $n) {
                    $sel[$n->skor_mentah_min . '|' . $n->skor_mentah_max][$n->kelompok_segmen] = $n->skor_hasil;
                }
                $matriks[$tahap] = ['kolom' => $kolom, 'sel' => $sel, 'jumlah' => $baris->count()];
            }
        }

        // Label level untuk skor hasil norma (mis. Kraepelin: kode 1–5 → Kurang sekali … Baik sekali)
        $labelHasil = $dipilih
            ? LevelDimensi::where('dimensi_id', $dipilih->id)->get(['label', 'skor_min', 'skor_max'])
            : collect();

        return view('admin.alat-tes.norma', compact(
            'alatTes', 'dimensi', 'jumlahNorma', 'barisPerDimensi', 'dimensiNorma', 'dipilih', 'matriks', 'labelHasil'
        ));
    }

    /** Norma yang sedang dipakai, dalam format yang sama dengan import (cadangan / bahan revisi psikolog). */
    public function unduhNorma(int $id): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        $alatTes = AlatTes::findOrFail($id);
        $kode = DimensiAlatTes::where('alat_tes_id', $id)->pluck('kode_dimensi', 'id');

        return response()->streamDownload(function () use ($id, $kode) {
            $f = fopen('php://output', 'w');
            fwrite($f, "sep=,\n"); // agar Excel setelan Indonesia tetap memisah kolom dengan koma
            fputcsv($f, ['dimensi_kode', 'kelompok_segmen', 'tahap', 'skor_mentah_min', 'skor_mentah_max', 'skor_hasil']);
            NormaKonversi::where('alat_tes_id', $id)
                ->orderBy('dimensi_id')->orderBy('tahap')->orderBy('kelompok_segmen')->orderBy('skor_mentah_min')
                ->each(fn ($n) => fputcsv($f, [$kode[$n->dimensi_id] ?? '', $n->kelompok_segmen, $n->tahap,
                    (float) $n->skor_mentah_min, (float) $n->skor_mentah_max, (float) $n->skor_hasil]));
            fclose($f);
        }, 'norma-' . strtolower($alatTes->kode) . '-' . now()->format('Y-m-d') . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function uploadNorma(UploadNormaAlatTesRequest $request, int $id): RedirectResponse
    {
        $alatTes = AlatTes::findOrFail($id);

        // File dari Excel: boleh ada BOM, baris "sep=", pemisah ";" dan desimal koma (setelan Indonesia)
        $file = $request->file('file_csv');
        $teks = file($file->getRealPath(), FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        $teks[0] = preg_replace('/^\xEF\xBB\xBF/', '', $teks[0] ?? '');
        if (str_starts_with(strtolower($teks[0]), 'sep=')) {
            array_shift($teks);
        }
        $pemisah = str_contains($teks[0] ?? '', ';') && ! str_contains($teks[0] ?? '', ',') ? ';' : ',';
        $baris = array_map(fn ($b) => str_getcsv($b, $pemisah), $teks);
        $header = array_map(fn ($h) => strtolower(trim($h)), array_shift($baris) ?? []);
        $angka = fn ($v) => (float) str_replace(',', '.', trim((string) $v));

        $headerWajib = ['dimensi_kode','kelompok_segmen','tahap',
                        'skor_mentah_min','skor_mentah_max','skor_hasil'];
        $headerKurang = array_diff($headerWajib, $header);
        if (!empty($headerKurang)) {
            return back()->withErrors([
                'file_csv' => 'Header CSV kurang: ' . implode(', ', $headerKurang)
            ]);
        }

        $dimensiMap = \App\Models\DimensiAlatTes::where('alat_tes_id', $id)
            ->pluck('id', 'kode_dimensi');

        $rows = [];
        $errors = [];
        foreach ($baris as $i => $kolom) {
            if (count($kolom) !== count($header)) continue;
            $row = array_combine($header, $kolom);

            $dimensiId = $dimensiMap[$row['dimensi_kode']] ?? null;
            if (!$dimensiId) {
                $errors[] = "Baris " . ($i + 2) . ": kode dimensi '{$row['dimensi_kode']}' tidak ditemukan.";
                continue;
            }

            $rows[] = [
                'alat_tes_id'     => $id,
                'dimensi_id'      => $dimensiId,
                'kelompok_segmen' => trim($row['kelompok_segmen']),
                'tahap'           => (int) $row['tahap'],
                'skor_mentah_min' => $angka($row['skor_mentah_min']),
                'skor_mentah_max' => $angka($row['skor_mentah_max']),
                'skor_hasil'      => $angka($row['skor_hasil']),
                'created_at'      => now(),
                'updated_at'      => now(),
            ];
        }

        if (!empty($errors)) {
            return back()->withErrors(['file_csv' => implode(' | ', $errors)]);
        }

        DB::transaction(function () use ($id, $rows, $request) {
            if ($request->boolean('hapus_lama')) {
                NormaKonversi::where('alat_tes_id', $id)->delete();
            }
            foreach (array_chunk($rows, 500) as $chunk) {
                NormaKonversi::insert($chunk);
            }
        });

        $jumlah = count($rows);
        return redirect()
            ->route('admin.alat-tes.norma', $id)
            ->with($this::FLASH_SUCCESS, "{$jumlah} baris norma berhasil diimport.");
    }

    public function dimensi(int $id): View
    {
        $alatTes = AlatTes::findOrFail($id);
        $dimensi = DimensiAlatTes::where('alat_tes_id', $id)
            ->with('levelDimensi')
            ->orderBy('urutan')
            ->get();

        return view('admin.alat-tes.dimensi', compact('alatTes', 'dimensi'));
    }

    public function simpanDimensi(SimpanDimensiAlatTesRequest $request, int $id): RedirectResponse
    {
        AlatTes::findOrFail($id);

        $data = $request->validated();

        DimensiAlatTes::create(array_merge($data, [
            'alat_tes_id' => $id,
            'urutan'      => $data['urutan']
                ?? (DimensiAlatTes::where('alat_tes_id', $id)->max('urutan') + 1),
        ]));

        return redirect()
            ->route('admin.alat-tes.dimensi', $id)
            ->with($this::FLASH_SUCCESS, "Dimensi '{$data['nama_dimensi']}' berhasil ditambahkan.");
    }

    public function updateDimensi(SimpanDimensiAlatTesRequest $request, int $id, int $dimensiId): RedirectResponse
    {
        $dimensi = DimensiAlatTes::where('alat_tes_id', $id)
            ->findOrFail($dimensiId);

        $data = $request->validated();

        $dimensi->update($data);

        return redirect()
            ->route('admin.alat-tes.dimensi', $id)
            ->with($this::FLASH_SUCCESS, "Dimensi '{$data['nama_dimensi']}' berhasil diupdate.");
    }

    public function hapusDimensi(int $id, int $dimensiId): RedirectResponse
    {
        $dimensi = DimensiAlatTes::where('alat_tes_id', $id)
            ->findOrFail($dimensiId);
        $nama = $dimensi->nama_dimensi;
        $dimensi->delete();

        return redirect()
            ->route('admin.alat-tes.dimensi', $id)
            ->with($this::FLASH_SUCCESS, "Dimensi '{$nama}' berhasil dihapus.");
    }

    public function simpanLevel(SimpanLevelDimensiRequest $request, int $id, int $dimensiId): RedirectResponse
    {
        $dimensi = DimensiAlatTes::where('alat_tes_id', $id)
            ->findOrFail($dimensiId);

        $data = $request->validated();

        DB::transaction(function () use ($id, $dimensiId, $data) {
            $levelIds = LevelDimensi::where('dimensi_id', $dimensiId)->pluck('id');
            if ($levelIds->isNotEmpty()) {
                DB::table('hasil_skor_peserta')->whereIn('level_id', $levelIds)->update(['level_id' => null]);
            }
            LevelDimensi::where('dimensi_id', $dimensiId)->delete();

            foreach ($data['levels'] as $level) {
                LevelDimensi::create([
                    'alat_tes_id' => $id,
                    'dimensi_id'  => $dimensiId,
                    'label'       => $level['label'],
                    'skor_min'    => $level['skor_min'],
                    'skor_max'    => $level['skor_max'],
                    'urutan'      => $level['urutan'],
                ]);
            }
        });

        return redirect()
            ->route('admin.alat-tes.dimensi', $id)
            ->with($this::FLASH_SUCCESS, "Level dimensi '{$dimensi->nama_dimensi}' berhasil disimpan.");
    }
}