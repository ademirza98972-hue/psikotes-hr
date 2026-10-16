<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AlatTes;
use App\Models\DataKaryawan;
use App\Models\Departemen;
use App\Models\Peran;
use App\Models\Posisi;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DataTerhapusController extends Controller
{
    /**
     * Whitelist of supported data type metadata (labels, badge colors).
     */
    private const META = [
        'karyawan'      => ['label' => 'Akun Karyawan', 'ikon' => 'badge'],
        'kandidat'      => ['label' => 'Akun Kandidat', 'ikon' => 'person_search'],
        'admin'         => ['label' => 'Akun Admin/Staff', 'ikon' => 'manage_accounts'],
        'data_karyawan' => ['label' => 'Data Karyawan', 'ikon' => 'contact_page'],
        'departemen'    => ['label' => 'Departemen', 'ikon' => 'apartment'],
        'posisi'        => ['label' => 'Posisi', 'ikon' => 'work'],
        'peran'         => ['label' => 'Peran', 'ikon' => 'admin_panel_settings'],
        'alat_tes'      => ['label' => 'Alat Tes', 'ikon' => 'quiz'],
    ];

    /**
     * Build an Eloquent query for the given jenis key, restricted to soft-deleted rows only.
     */
    private function buatQuery(string $jenis): \Illuminate\Database\Eloquent\Builder
    {
        return match ($jenis) {
            'karyawan' => User::where('tipe_akun', 'karyawan')->onlyTrashed()->with(['deletedBy', 'dataKaryawan' => fn ($q) => $q->withTrashed()]),
            'kandidat' => User::where('tipe_akun', 'kandidat')->onlyTrashed()->with(['deletedBy', 'profilKandidat']),
            'admin' => User::where('tipe_akun', 'custom')
                ->onlyTrashed()
                ->whereHas('peran', fn ($q) => $q->whereNotIn('nama_peran', ['Kandidat', 'Karyawan']))
                ->with(['deletedBy', 'peran']),
            'data_karyawan' => DataKaryawan::onlyTrashed()->with(['departemen' => fn ($q) => $q->withTrashed(), 'posisi' => fn ($q) => $q->withTrashed(), 'deletedBy']),
            'departemen' => Departemen::onlyTrashed()->withCount('posisi')->with('deletedBy'),
            'posisi' => Posisi::onlyTrashed()->with(['departemen' => fn ($q) => $q->withTrashed(), 'deletedBy']),
            'peran' => Peran::onlyTrashed()->withCount('pengguna')->with('deletedBy'),
            'alat_tes' => AlatTes::onlyTrashed()->orderBy('nama')->with('deletedBy'),
            default => abort(404),
        };
    }

    public function index(Request $request, ?string $jenis = null): View
    {
        $jenisAktif = $this->resolveJenis($request->query->get('jenis'));

        $badgeCounts = [];
        foreach (array_keys(self::META) as $key) {
            $badgeCounts[$key] = $this->buatQuery($key)->count();
        }

        $perPage = $this->getPerPage($request, 15);

        $items = $this->buatQuery($jenisAktif)
            ->orderBy('deleted_at', 'desc')
            ->paginate($perPage)
            ->withQueryString();

        return view('admin.data-terhapus.index', [
            'jenisAktif' => $jenisAktif,
            'konfigAktif' => self::META[$jenisAktif],
            'totalTerhapus' => array_sum($badgeCounts),
            'daftarJenis' => self::META,
            'badgeCounts' => $badgeCounts,
            'items' => $items,
        ]);
    }

    public function pulihkan(string $jenis, int $id): RedirectResponse
    {
        abort_unless(array_key_exists($jenis, self::META), 404);
        $label = self::META[$jenis]['label'];

        $item = $this->buatQuery($jenis)->findOrFail($id);

        // Induk yang masih terhapus: memulihkan anaknya dulu membuat data menunjuk ke induk yang tidak tampil
        $indukTerhapus = match ($jenis) {
            'posisi'        => $item->departemen?->trashed() ? "departemen {$item->departemen->nama_departemen}" : null,
            'data_karyawan' => $item->posisi?->trashed() ? "posisi {$item->posisi->nama_posisi}"
                : ($item->departemen?->trashed() ? "departemen {$item->departemen->nama_departemen}" : null),
            default         => null,
        };
        if ($indukTerhapus) {
            return back()->with($this::FLASH_ERROR, "Pulihkan {$indukTerhapus} terlebih dahulu.");
        }

        $item->restore();

        // Peran sengaja tidak memulihkan akun yang memakainya: akun itu dihapus terpisah
        match ($jenis) {
            'departemen'    => $this->restoreChild(Posisi::class, 'departemen_id', $item->id),
            'karyawan'      => $this->restoreChild(DataKaryawan::class, 'user_id', $item->id),
            'data_karyawan' => $this->restoreLinkedUser($item),
            default         => null,
        };

        return redirect()
            ->route('admin.data-terhapus.index', ['jenis' => $jenis])
            ->with($this::FLASH_SUCCESS, "{$label} berhasil dipulihkan.");
    }

    private function restoreChild(string $model, string $fk, int $parentId): void
    {
        if (! in_array(\Illuminate\Database\Eloquent\SoftDeletes::class, class_uses_recursive($model))) {
            return;
        }
        $model::onlyTrashed()->where($fk, $parentId)->restore();
    }

    private function restoreLinkedUser(DataKaryawan $item): void
    {
        if ($item->user_id) {
            User::onlyTrashed()->where('id', $item->user_id)->restore();
        }
    }

    public function hapusPermanen(string $jenis, int $id): RedirectResponse
    {
        abort_unless(array_key_exists($jenis, self::META), 404);
        $label = self::META[$jenis]['label'];

        $item = $this->buatQuery($jenis)->findOrFail($id);

        try {
            $item->forceDelete();
        } catch (QueryException $e) {
            // FK RESTRICT/NO ACTION: hasil & jawaban tes, data karyawan, peserta alat tes, dst.
            return back()->with($this::FLASH_ERROR, "{$label} ini masih dirujuk data lain (misalnya hasil tes atau data karyawan), jadi tidak bisa dihapus permanen. Biarkan di Data Terhapus.");
        }

        return redirect()
            ->route('admin.data-terhapus.index', ['jenis' => $jenis])
            ->with($this::FLASH_SUCCESS, "{$label} berhasil dihapus permanen.");
    }

    private function resolveJenis(?string $jenis): string
    {
        if ($jenis !== null && array_key_exists($jenis, self::META)) {
            return $jenis;
        }

        return array_key_first(self::META);
    }
}
