<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\PerbaruiPenggunaAdminRequest;
use App\Http\Requests\SimpanPenggunaAdminRequest;
use App\Models\Peran;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class PenggunaAdminController extends Controller
{
    private const PERAN_DIKECUALIKAN = ['Kandidat', 'Karyawan'];

    public function index(Request $request): View
    {
        $kataKunci = $request->input('cari');
        $filterPeran = $request->input('peran');
        $filterStatus = in_array($request->input('status'), ['aktif', 'nonaktif'], true) ? $request->input('status') : null;
        $dasar = fn () => User::where('tipe_akun', 'custom')
            ->whereHas('peran', fn ($q) => $q->whereNotIn('nama_peran', self::PERAN_DIKECUALIKAN));

        $pengguna = $dasar()->with('peran')
            ->when($kataKunci, fn ($q, $v) => $q->where(fn ($q2) => $q2->where('name', 'like', "%$v%")->orWhere('email', 'like', "%$v%")))
            ->when($filterPeran, fn ($q, $v) => $q->where('peran_id', (int) $v))
            ->when($filterStatus, fn ($q, $v) => $q->where('status', $v))
            ->orderBy('name')
            ->paginate($this->getPerPage($request, 15))
            ->withQueryString();

        $ubah = $request->filled('ubah') ? $dasar()->with('peran')->find($request->integer('ubah')) : null;

        return view('admin.pengguna-admin.index', [
            'pengguna'     => $pengguna,
            'kataKunci'    => $kataKunci,
            'filterPeran'  => $filterPeran,
            'filterStatus' => $filterStatus,
            'semuaPeran'   => Peran::whereNotIn('nama_peran', self::PERAN_DIKECUALIKAN)
                ->withCount(['pengguna' => fn ($q) => $q->where('tipe_akun', 'custom')])->orderBy('id')->get(),
            'ringkasan'    => (object) [
                'total'    => $dasar()->count(),
                'aktif'    => $dasar()->where('status', 'aktif')->count(),
                'nonaktif' => $dasar()->where('status', 'nonaktif')->count(),
            ],
            'sayaSuper'    => $this->isSuper(Auth::user()),
            'bukaTambah'   => $request->boolean('tambah'),
            'bukaUbah'     => $ubah,
        ]);
    }

    public function tambah(): RedirectResponse
    {
        return redirect()->route('admin.pengguna-admin.index', ['tambah' => 1]);
    }

    public function simpan(SimpanPenggunaAdminRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $peran = Peran::findOrFail($data['peran_id']);

        if ($pesan = $this->tolakPeran($peran)) {
            return back()->withInput()->withErrors(['peran_id' => $pesan]);
        }

        User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'tipe_akun' => 'custom',
            'peran_id' => $peran->id,
            'status' => $data['status'],
        ]);

        return redirect()
            ->route('admin.pengguna-admin.index')
            ->with($this::FLASH_SUCCESS, 'Pengguna internal berhasil ditambahkan.');
    }

    public function ubah(int $id): RedirectResponse
    {
        return redirect()->route('admin.pengguna-admin.index', ['ubah' => $this->cariPenggunaInternal($id)->id]);
    }

    public function perbarui(PerbaruiPenggunaAdminRequest $request, int $id): RedirectResponse
    {
        $pengguna = $this->cariPenggunaInternal($id);
        $data = $request->validated();
        $diriSendiri = $pengguna->id === Auth::id();

        if ($pesan = $this->tolakKelolaSuper($pengguna)) {
            return back()->with($this::FLASH_ERROR, $pesan);
        }

        // Akun sendiri: peran & status dikunci agar tidak bisa menaikkan diri, menurunkan diri, atau mengunci diri keluar
        $peran = $diriSendiri ? $pengguna->peran : Peran::findOrFail($data['peran_id']);
        $status = $diriSendiri ? $pengguna->status : $data['status'];

        if (! $diriSendiri && ($pesan = $this->tolakPeran($peran))) {
            return back()->withInput()->withErrors(['peran_id' => $pesan]);
        }

        $keluarDariSuperAktif = $this->isSuper($pengguna) && $pengguna->status === 'aktif'
            && ($peran->nama_peran !== PeranController::SUPER_ADMIN || $status !== 'aktif');
        if ($keluarDariSuperAktif && $this->jumlahSuperAktif() <= 1) {
            return back()->withInput()->withErrors(['peran_id' => 'Minimal harus tersisa 1 Super Admin aktif.']);
        }

        $payload = [
            'name' => $data['name'],
            'email' => $data['email'],
            'peran_id' => $peran->id,
            'status' => $status,
        ];

        if (! empty($data['password'])) {
            $payload['password'] = Hash::make($data['password']);
        }

        $pengguna->update($payload);

        return redirect()
            ->route('admin.pengguna-admin.index')
            ->with($this::FLASH_SUCCESS, 'Data pengguna internal berhasil diperbarui.');
    }

    public function hapus(int $id): RedirectResponse
    {
        $pengguna = $this->cariPenggunaInternal($id);

        if ($pengguna->id === Auth::id()) {
            return back()->with($this::FLASH_ERROR, 'Anda tidak dapat menghapus akun Anda sendiri.');
        }
        if ($pesan = $this->tolakKelolaSuper($pengguna)) {
            return back()->with($this::FLASH_ERROR, $pesan);
        }
        if ($this->isSuper($pengguna) && $pengguna->status === 'aktif' && $this->jumlahSuperAktif() <= 1) {
            return back()->with($this::FLASH_ERROR, 'Tidak dapat menghapus Super Admin aktif terakhir.');
        }

        $pengguna->delete();

        return redirect()
            ->route('admin.pengguna-admin.index')
            ->with($this::FLASH_SUCCESS, 'Pengguna internal berhasil dihapus.');
    }

    public function toggleStatus(int $id): RedirectResponse
    {
        $pengguna = $this->cariPenggunaInternal($id);

        if ($pengguna->id === Auth::id()) {
            return back()->with($this::FLASH_ERROR, 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
        }
        if ($pesan = $this->tolakKelolaSuper($pengguna)) {
            return back()->with($this::FLASH_ERROR, $pesan);
        }
        if ($this->isSuper($pengguna) && $pengguna->status === 'aktif' && $this->jumlahSuperAktif() <= 1) {
            return back()->with($this::FLASH_ERROR, 'Tidak dapat menonaktifkan Super Admin aktif terakhir.');
        }

        $pengguna->update(['status' => $pengguna->status === 'aktif' ? 'nonaktif' : 'aktif']);

        return redirect()
            ->route('admin.pengguna-admin.index')
            ->with($this::FLASH_SUCCESS, $pengguna->status === 'aktif' ? 'Pengguna internal berhasil diaktifkan.' : 'Pengguna internal berhasil dinonaktifkan.');
    }

    private function isSuper(?User $user): bool
    {
        return $user?->peran?->nama_peran === PeranController::SUPER_ADMIN;
    }

    private function jumlahSuperAktif(): int
    {
        return User::where('tipe_akun', 'custom')->where('status', 'aktif')
            ->whereHas('peran', fn ($q) => $q->where('nama_peran', PeranController::SUPER_ADMIN))
            ->count();
    }

    /** Hanya Super Admin yang boleh memberi peran Super Admin (izin pengguna_admin.kelola bisa dimiliki peran lain). */
    private function tolakPeran(Peran $peran): ?string
    {
        return match (true) {
            in_array($peran->nama_peran, self::PERAN_DIKECUALIKAN, true) => 'Peran Kandidat/Karyawan tidak dapat dipilih untuk admin/staff.',
            $peran->nama_peran === PeranController::SUPER_ADMIN && ! $this->isSuper(Auth::user()) => 'Hanya Super Admin yang dapat memberikan peran Super Admin.',
            default => null,
        };
    }

    /** Akun Super Admin hanya boleh diubah, dinonaktifkan, atau dihapus oleh Super Admin. */
    private function tolakKelolaSuper(User $target): ?string
    {
        return $this->isSuper($target) && ! $this->isSuper(Auth::user())
            ? 'Hanya Super Admin yang dapat mengubah akun Super Admin.'
            : null;
    }

    private function cariPenggunaInternal(int $id): User
    {
        $pengguna = User::with('peran')->findOrFail($id);

        abort_unless($pengguna->tipe_akun === 'custom', 404);

        $namaPeran = optional($pengguna->peran)->nama_peran;
        abort_unless(! in_array($namaPeran, self::PERAN_DIKECUALIKAN, true), 404);

        return $pengguna;
    }
}
