<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\PerbaruiPeranRequest;
use App\Http\Requests\SimpanPeranRequest;
use App\Models\Izin;
use App\Models\Peran;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class PeranController extends Controller
{
    public const SUPER_ADMIN = 'Super Admin';
    // Nama-nama ini dicari langsung oleh kode (registrasi kandidat, import karyawan, proteksi Super Admin)
    public const PERAN_SISTEM = ['Super Admin', 'Kandidat', 'Karyawan'];
    // Peran akun peserta: izin admin apa pun akan membuka halaman admin untuk semua peserta
    public const PERAN_PESERTA = ['Kandidat', 'Karyawan'];
    protected const IZIN_WAJIB_SUPER_ADMIN = ['peran.kelola'];

    public function index(Request $request): View
    {
        $peran = Peran::withCount(['izin', 'pengguna'])->with('izin:id,kode_izin')->orderBy('id')->get();
        // ponytail: satu kueri per peran; jumlah peran sedikit
        $peran->each(fn ($p) => $p->setRelation('contohPengguna', $p->pengguna()->latest('id')->limit(4)->get(['id', 'name', 'foto_profil'])));

        $ubah = $request->filled('ubah') ? $peran->firstWhere('id', $request->integer('ubah')) : null;

        return view('admin.peran.index', [
            'peran'        => $peran,
            'modul'        => $this->kelompokkanIzin(Izin::orderBy('kode_izin')->get()),
            'formAwal'     => match (true) {
                (bool) old('_form') => null, // diisi ulang dari old() di view
                $ubah !== null      => ['mode' => 'ubah', 'id' => $ubah->id],
                $request->boolean('tambah') => ['mode' => 'tambah'],
                default             => null,
            },
        ]);
    }

    public function tambah(): RedirectResponse
    {
        return redirect()->route('admin.peran.index', ['tambah' => 1]);
    }

    public function simpan(SimpanPeranRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $peran = Peran::create([
            'nama_peran' => $data['nama_peran'],
            'deskripsi' => $data['deskripsi'] ?? null,
        ]);

        $peran->izin()->sync($data['izin']);

        return redirect()
            ->route('admin.peran.index')
            ->with($this::FLASH_SUCCESS, 'Peran baru berhasil ditambahkan.');
    }

    public function ubah(int $peran): RedirectResponse
    {
        return redirect()->route('admin.peran.index', ['ubah' => Peran::findOrFail($peran)->id]);
    }

    public function perbarui(PerbaruiPeranRequest $request, int $peran): RedirectResponse
    {
        $peran = Peran::findOrFail($peran);
        $data = $request->validated();

        $izinIds = match (true) {
            in_array($peran->nama_peran, self::PERAN_PESERTA, true) => [],
            $peran->nama_peran === self::SUPER_ADMIN => $this->paksaIzinWajibSuperAdmin($data['izin'] ?? []),
            default => $data['izin'],
        };

        $peran->update([
            'nama_peran' => in_array($peran->nama_peran, self::PERAN_SISTEM, true) ? $peran->nama_peran : $data['nama_peran'],
            'deskripsi' => $data['deskripsi'] ?? null,
        ]);

        $peran->izin()->sync($izinIds);

        return redirect()
            ->route('admin.peran.index')
            ->with($this::FLASH_SUCCESS, 'Peran berhasil diperbarui.');
    }

    public function hapus(int $peran): RedirectResponse
    {
        $peran = Peran::withCount('pengguna')->findOrFail($peran);

        if (in_array($peran->nama_peran, self::PERAN_SISTEM, true)) {
            return back()->with('error', "Peran {$peran->nama_peran} dipakai sistem dan tidak dapat dihapus.");
        }

        if ($peran->pengguna_count > 0) {
            return back()->with('error', "Peran ini masih dipakai oleh {$peran->pengguna_count} pengguna, tidak dapat dihapus.");
        }

        $peran->deleted_by = Auth::id();
        $peran->save();
        $peran->delete();

        return redirect()
            ->route('admin.peran.index')
            ->with($this::FLASH_SUCCESS, 'Peran berhasil dihapus.');
    }

    /** Modul = menu sidebar (urutan & ikon sama). Prefix kode izin => [label, ikon, penjelasan]. */
    protected const MODUL = [
        'dashboard'      => ['Dashboard', 'dashboard', 'Halaman ringkasan setelah login.'],
        'pengguna'       => ['Akun Karyawan & Kandidat', 'badge', 'Akun peserta tes: karyawan dan pelamar.'],
        'soal'           => ['Alat Tes, Bank Soal & Penjadwalan', 'quiz', 'Instrumen tes, butir soal, dan sesi tes.'],
        'hasil_tes'      => ['Hasil Tes', 'analytics', 'Laporan psikogram peserta.'],
        'peran'          => ['Peran & Izin', 'admin_panel_settings', 'Hak akses setiap peran.'],
        'pengguna_admin' => ['Admin & Staff', 'manage_accounts', 'Akun pengelola sistem.'],
        'departemen'     => ['Departemen', 'apartment', 'Master data departemen.'],
        'posisi'         => ['Posisi', 'work', 'Master data posisi/jabatan.'],
        'data_terhapus'  => ['Data Terhapus', 'delete', 'Data yang dihapus sementara.'],
    ];

    /** Kode izin => [label singkat, apa yang dibuka]. Dicek terhadap pemakaian di rute & view. */
    protected const PENJELASAN_IZIN = [
        'dashboard.lihat'          => ['Buka dashboard', 'Menu Dashboard.'],
        'pengguna.lihat'           => ['Lihat daftar akun', 'Menu Akun Karyawan dan Akun Kandidat.'],
        'pengguna.tambah'          => ['Tambah akun', 'Membuat akun karyawan atau kandidat baru.'],
        'pengguna.edit'            => ['Ubah & nonaktifkan akun', 'Mengubah data akun dan menonaktifkannya.'],
        'pengguna.verifikasi'      => ['Verifikasi kandidat', 'Menyetujui atau menolak pendaftaran kandidat.'],
        'pengguna.hapus'           => ['Hapus akun', 'Memindahkan akun ke Data Terhapus.'],
        'soal.lihat'               => ['Buka menu tes', 'Alat Tes, Bank Soal, dan Penjadwalan Tes, termasuk mengatur sesi dan pesertanya.'],
        'kategori_tes.kelola'      => ['Kelola alat tes', 'Tambah, ubah, hapus alat tes beserta dimensi, level, dan norma.'],
        'soal.tambah'              => ['Tambah soal', 'Menambah butir soal di Bank Soal.'],
        'soal.edit'                => ['Ubah soal', 'Mengubah butir soal dan kunci jawabannya.'],
        'soal.hapus'               => ['Hapus soal', 'Menghapus butir soal dari Bank Soal.'],
        'hasil_tes.lihat'          => ['Lihat hasil tes', 'Laporan psikogram, cetak/unduh PDF, dan catatan HR.'],
        'hasil_tes.lihat_sensitif' => ['Lihat aspek sensitif', 'Bagian psikogram yang bersumber dari tes klinis.'],
        'hasil_tes.review'         => ['Review hasil tes', 'Belum dipakai halaman mana pun.'],
        'peran.kelola'             => ['Kelola peran & izin', 'Halaman ini. Selalu aktif untuk Super Admin.'],
        'pengguna_admin.kelola'    => ['Kelola admin & staff', 'Tambah, ubah, dan nonaktifkan akun pengelola.'],
        'departemen.kelola'        => ['Kelola departemen', 'Tambah, ubah, dan hapus departemen.'],
        'posisi.kelola'            => ['Kelola posisi', 'Tambah, ubah, dan hapus posisi.'],
        'data_terhapus.kelola'     => ['Kelola data terhapus', 'Memulihkan atau menghapus permanen data.'],
    ];

    /** Izin yang ada di tabel tetapi belum mengatur apa pun. */
    public const IZIN_BELUM_DIPAKAI = ['hasil_tes.review'];

    /** @return array<string, array{label:string, ikon:string, ket:string, izin:array}> urut seperti sidebar */
    protected function kelompokkanIzin(mixed $izin): array
    {
        $modul = [];
        $urutanIzin = array_flip(array_keys(self::PENJELASAN_IZIN));

        foreach ($izin as $item) {
            // kategori_tes.kelola mengatur Alat Tes; dulu disembunyikan sehingga setiap simpan peran diam-diam mencabutnya
            $prefix = explode('.', $item->kode_izin)[0];
            $prefix = $prefix === 'kategori_tes' ? 'soal' : $prefix;
            [$label, $ikon, $ket] = self::MODUL[$prefix] ?? [ucwords(str_replace('_', ' ', $prefix)), 'key', ''];
            [$labelIzin, $ketIzin] = self::PENJELASAN_IZIN[$item->kode_izin] ?? [$item->deskripsi, ''];

            $modul[$prefix] ??= ['label' => $label, 'ikon' => $ikon, 'ket' => $ket, 'izin' => []];
            $modul[$prefix]['izin'][] = [
                'id' => (string) $item->id, 'kode' => $item->kode_izin, 'label' => $labelIzin, 'ket' => $ketIzin,
                'belum_dipakai' => in_array($item->kode_izin, self::IZIN_BELUM_DIPAKAI, true),
            ];
        }

        foreach ($modul as &$m) {
            usort($m['izin'], fn ($x, $y) => ($urutanIzin[$x['kode']] ?? 99) <=> ($urutanIzin[$y['kode']] ?? 99));
        }
        unset($m);

        return array_replace(array_intersect_key(self::MODUL, $modul), $modul);
    }

    protected function paksaIzinWajibSuperAdmin(array $izinIds): array
    {
        $wajibIds = Izin::whereIn('kode_izin', self::IZIN_WAJIB_SUPER_ADMIN)->pluck('id')->all();

        return array_values(array_unique(array_merge($izinIds, $wajibIds)));
    }
}