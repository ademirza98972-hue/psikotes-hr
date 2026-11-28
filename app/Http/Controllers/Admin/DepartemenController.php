<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\PerbaruiDepartemenRequest;
use App\Http\Requests\SimpanDepartemenRequest;
use App\Http\Controllers\Controller;
use App\Models\Departemen;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DepartemenController extends Controller
{
    public function index(Request $request): View
    {
        $kataKunci = $request->input('cari');

        $departemen = Departemen::withCount(['posisi', 'dataKaryawan'])
            ->with(['posisi' => fn ($q) => $q->select('id', 'departemen_id', 'nama_posisi')->orderBy('nama_posisi')])
            ->when($kataKunci, fn ($q) => $q->where('nama_departemen', 'like', '%' . $kataKunci . '%'))
            ->orderBy('nama_departemen')
            ->paginate($this->getPerPage($request, 15))
            ->withQueryString();

        return view('admin.departemen.index', [
            'departemen' => $departemen,
            'kataKunci'  => $kataKunci,
            'ringkasan'  => Departemen::withCount(['posisi', 'dataKaryawan'])->get(['id'])->pipe(fn ($d) => (object) [
                'departemen' => $d->count(),
                'posisi'     => $d->sum('posisi_count'),
                'karyawan'   => $d->sum('data_karyawan_count'),
                'kosong'     => $d->where('posisi_count', 0)->count(),
            ]),
        ]);
    }

    public function store(SimpanDepartemenRequest $request): RedirectResponse
    {
        Departemen::create($request->validated());

        return redirect()->route('admin.departemen.index')
            ->with($this::FLASH_SUCCESS, 'Data departemen berhasil ditambahkan.');
    }

    public function update(PerbaruiDepartemenRequest $request, Departemen $departemen): RedirectResponse
    {
        $departemen->update($request->validated());

        return redirect()->route('admin.departemen.index')
            ->with($this::FLASH_SUCCESS, 'Data departemen berhasil diperbarui.');
    }

    public function destroy(Departemen $departemen): RedirectResponse
    {
        if ($departemen->posisi()->exists()) {
            return redirect()->back()->with($this::FLASH_ERROR, 'Tidak dapat menghapus departemen yang masih memiliki posisi terkait.');
        }
        // data_karyawan.departemen_id merujuk ke sini; soft delete tidak memicu FK sehingga karyawan kehilangan departemennya
        if ($jumlah = $departemen->dataKaryawan()->count()) {
            return redirect()->back()->with($this::FLASH_ERROR, "Tidak dapat menghapus departemen yang masih dipakai {$jumlah} karyawan.");
        }

        $departemen->deleted_by = Auth::id();
        $departemen->save();
        $departemen->delete();

        return redirect()->route('admin.departemen.index')
            ->with($this::FLASH_SUCCESS, 'Data departemen berhasil dihapus.');
    }
}
