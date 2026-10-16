<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Posisi extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'posisi';

    protected $fillable = ['nama_posisi', 'departemen_id'];

    public function deletedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'deleted_by');
    }

    public function departemen(): BelongsTo
    {
        return $this->belongsTo(Departemen::class);
    }

    public function kandidat(): HasMany
    {
        return $this->hasMany(ProfilKandidat::class, 'posisi_id');
    }

    public function karyawan(): HasMany
    {
        return $this->hasMany(DataKaryawan::class, 'posisi_id');
    }
}