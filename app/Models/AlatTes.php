<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class AlatTes extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'alat_tes';

    protected $fillable = [
        'kode',
        'nama',
        'kategori',
        'deskripsi',
        'format_dasar',
        'pola_skoring',
        'durasi_total_menit',
        'batas_waktu_per_soal_aktif',
        'batas_waktu_per_soal_detik',
        'is_sensitif',
        'jumlah_soal',
        'is_aktif',
    ];

    protected $casts = [
        'batas_waktu_per_soal_aktif' => 'boolean',
        'is_sensitif' => 'boolean',
        'is_aktif' => 'boolean',
    ];

    public function deletedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'deleted_by');
    }

    public function soal(): HasMany
    {
        return $this->hasMany(Soal::class, 'alat_tes_id');
    }

    public function dimensiAlatTes(): HasMany
    {
        return $this->hasMany(DimensiAlatTes::class, 'alat_tes_id');
    }

    public function normaKonversi(): HasMany
    {
        return $this->hasMany(NormaKonversi::class, 'alat_tes_id');
    }

    public function levelDimensi(): HasMany
    {
        return $this->hasMany(LevelDimensi::class, 'alat_tes_id');
    }

    public function pesertaSesiTes()
    {
        return $this->belongsToMany(SesiTes::class, 'alat_tes_sesi_tes', 'alat_tes_id', 'sesi_tes_id');
    }

    /**
     * Jumlah soal, durasi, dan aturan navigasi sebuah alat tes, dihitung dengan aturan
     * yang sama dengan mesin tes (PengerjaanTesController) agar selalu sesuai pengaturan admin.
     * Pakai withCount('soal') + with('dimensiAlatTes') bila dipanggil untuk banyak alat tes.
     */
    public function ringkasanPengerjaan(): array
    {
        $jumlahSoal = $this->soal_count ?? $this->soal()->count();
        $isGrid = $this->format_dasar === 'Grid' || $this->pola_skoring === 'grid';
        $isIst = $this->kode === 'IST';
        $perSoal = $this->batas_waktu_per_soal_aktif ? (int) ($this->batas_waktu_per_soal_detik ?: 60) : null;

        if ($isIst) {
            // Timer IST berjalan per subtes (durasi_detik dimensi, default 420 dtk), bukan durasi_total_menit
            $durasiSubtes = $this->dimensiAlatTes->pluck('durasi_detik', 'kode_dimensi');
            $subtes = $this->soal()->pluck('nomor')->map(fn ($n) => \App\Http\Controllers\PengerjaanTesController::getKodeSubtesIst((int) $n))->unique();
            $durasiDetik = $subtes->sum(fn ($k) => $durasiSubtes[$k] ?? 420);
        } else {
            $durasiDetik = ($this->durasi_total_menit ?? ($isGrid ? 60 : 0)) * 60;
        }
        // Timer per soal/kolom pindah otomatis saat habis, jadi tes paling lama selesai lebih cepat dari batas total
        if ($perSoal && $jumlahSoal) {
            $batasPerSoal = $jumlahSoal * $perSoal;
            $durasiDetik = $durasiDetik > 0 ? min($durasiDetik, $batasPerSoal) : $batasPerSoal;
        }

        return [
            'nama_alat_tes' => $this->nama,
            'kode_alat_tes' => $this->kode,
            'format_dasar' => $this->format_dasar,
            'jumlah_soal' => $jumlahSoal,
            'satuan_soal' => $isGrid ? 'kolom' : 'soal',
            'jumlah_subtes' => $isIst ? $subtes->count() : null,
            'durasi_menit' => $durasiDetik > 0 ? (int) ceil($durasiDetik / 60) : null,
            'detik_per_soal' => $perSoal,
            // Mesin tes menolak mundur bila timer per soal aktif; IST hanya dalam subtes yang sama; grid selalu maju
            'navigasi' => $isGrid || $perSoal ? 'maju' : ($isIst ? 'subtes' : 'bebas'),
        ];
    }
}
