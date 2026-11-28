<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\PerbaruiPosisiRequest;
use App\Http\Requests\SimpanPosisiRequest;
use App\Http\Controllers\Controller;
use App\Models\Departemen;
use App\Models\Posisi;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class PosisiController extends Controller
{
    public function index(Request $request): View
    {
        $kataKunci = $request->input('cari');
        $filterDepartemen = $request->input('departemen');

        $posisi = Posisi::with('departemen')->withCount(['karyawan', 'kandidat'])
            ->when($kataKunci, fn ($q) => $q->where('nama_posisi', 'like', '%' . $kataKunci . '%'))
            ->when($filterDepartemen, fn ($q) => $q->where('departemen_id', $filterDepartemen))
            ->join('departemen', 'departemen.id', '=', 'posisi.departemen_id')
            ->orderBy('departemen.nama_departemen')->orderBy('posisi.nama_posisi')
            ->select('posisi.*')
            ->paginate($this->getPerPage($request, 20))
            ->withQueryString();

        return view('admin.posisi.index', [
            'posisi'           => $posisi,
            'departemen'       => Departemen::withCount('posisi')->orderBy('nama_departemen')->get(),
            'kataKunci'        => $kataKunci,
            'filterDepartemen' => $filterDepartemen,
            'ringkasan'        => (object) [
                'posisi'   => Posisi::count(),
                'karyawan' => \App\Models\DataKaryawan::whereHas('posisi')->count(),
                'kandidat' => \App\Models\ProfilKandidat::whereHas('posisi')->count(),
                'kosong'   => Posisi::doesntHave('karyawan')->doesntHave('kandidat')->count(),
            ],
        ]);
    }

    public function store(SimpanPosisiRequest $request): RedirectResponse
    {
        Posisi::create($request->validated());

        return redirect()->route('admin.posisi.index', ['departemen' => $request->departemen_id])
            ->with($this::FLASH_SUCCESS, 'Data posisi berhasil ditambahkan.');
    }

    public function update(PerbaruiPosisiRequest $request, Posisi $posisi): RedirectResponse
    {
        $posisi->update($request->validated());

        return redirect()->back()
            ->with($this::FLASH_SUCCESS, 'Data posisi berhasil diperbarui.');
    }

    public function destroy(Posisi $posisi): RedirectResponse
    {
        if ($n = $posisi->karyawan()->count()) {
            return redirect()->back()->with($this::FLASH_ERROR, "Tidak dapat menghapus posisi yang masih dipakai {$n} karyawan.");
        }
        // profil_kandidat.posisi_id merujuk ke sini; soft delete tidak memicu FK sehingga kandidat kehilangan posisi lamarannya
        if ($n = $posisi->kandidat()->count()) {
            return redirect()->back()->with($this::FLASH_ERROR, "Tidak dapat menghapus posisi yang masih dilamar {$n} kandidat.");
        }

        $posisi->deleted_by = Auth::id();
        $posisi->save();
        $posisi->delete();

        return redirect()->back()
            ->with($this::FLASH_SUCCESS, 'Data posisi berhasil dihapus.');
    }

    public function daftarByDepartemen(int $departemenId): JsonResponse
    {
        $posisi = Posisi::where('departemen_id', $departemenId)
            ->orderBy('nama_posisi')
            ->get(['id', 'nama_posisi']);

        return response()->json($posisi);
    }
}