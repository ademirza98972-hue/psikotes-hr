<?php

namespace App\Http\Controllers;

use App\Http\Requests\PerbaruiProfilRequest;
use App\Http\Requests\UbahPasswordRequest;
use App\Http\Requests\UnggahFotoProfilRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ProfilController extends Controller
{
    public function index(): View
    {
        $user = Auth::user()->load(['dataKaryawan.departemen', 'dataKaryawan.posisi', 'profilKandidat.posisi', 'peran']);

        return view('profil.index', [
            'judulHalaman' => 'Edit Profil',
            'user'         => $user,
        ]);
    }

    public function perbarui(PerbaruiProfilRequest $request): RedirectResponse
    {
        $user = Auth::user();
        // Admin & staff tidak punya tabel data diri; jangan laporkan "berhasil" padahal tak ada yang disimpan
        $profil = match ($user->tipe_akun) {
            'karyawan' => $user->dataKaryawan,
            'kandidat' => $user->profilKandidat,
            default => null,
        };
        if (! $profil) {
            return redirect()->route('profil.index')->with('error', 'Akun ini tidak memiliki data diri yang bisa diubah.');
        }

        $updates = ['no_hp' => $request->input('no_hp')];
        if ($request->filled('tanggal_lahir')) {
            $updates['tanggal_lahir'] = $request->input('tanggal_lahir');
        }
        $profil->update($updates);

        return redirect()
            ->route('profil.index')
            ->with('sukses', 'Data diri berhasil diperbarui.');
    }

    public function ubahPassword(UbahPasswordRequest $request): RedirectResponse
    {
        $user = Auth::user();

        if (! Hash::check($request->input('password_lama'), $user->password)) {
            throw ValidationException::withMessages([
                'password_lama' => 'Password lama yang Anda masukkan salah.',
            ]);
        }

        if (Hash::check($request->input('password_baru'), $user->password)) {
            throw ValidationException::withMessages([
                'password_baru' => 'Password baru tidak boleh sama dengan password lama.',
            ]);
        }

        $user->password             = Hash::make($request->input('password_baru'));
        $user->must_change_password = false;
        $user->save();

        return redirect()
            ->route('profil.index')
            ->with('sukses', 'Password berhasil diubah.');
    }

    public function unggahFoto(UnggahFotoProfilRequest $request): RedirectResponse
    {
        $user = Auth::user();
        $file = $request->file('foto_profil');

        $path = 'foto-profil/user_' . $user->id . '_' . time() . '.webp';
        Storage::disk('public')->put($path, self::fotoWebp($file->getRealPath()));

        if ($user->foto_profil && $user->foto_profil !== $path && Storage::disk('public')->exists($user->foto_profil)) {
            Storage::disk('public')->delete($user->foto_profil);
        }

        $user->foto_profil = $path;
        $user->save();

        return redirect()
            ->route('profil.index')
            ->with('sukses', 'Foto profil berhasil diperbarui.');
    }

    /**
     * Foto profil hanya tampil sebagai avatar kecil: perkecil (sisi terpanjang maks. 400 px) dan simpan WebP.
     * Foto kamera ponsel 1–5 MB menjadi ±20–40 KB.
     */
    public static function fotoWebp(string $file, int $maks = 400): string
    {
        $asli = imagecreatefromstring(file_get_contents($file));
        [$w, $h] = [imagesx($asli), imagesy($asli)];
        $skala = min(1, $maks / max($w, $h));
        $kecil = imagescale($asli, max(1, (int) round($w * $skala)), max(1, (int) round($h * $skala)), IMG_BICUBIC);

        ob_start();
        imagewebp($kecil, null, 82);
        return ob_get_clean();
    }
}
