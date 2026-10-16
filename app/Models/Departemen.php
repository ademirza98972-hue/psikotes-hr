<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Departemen extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'departemen';

    protected $fillable = ['nama_departemen'];

    public function deletedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'deleted_by');
    }

    public function posisi(): HasMany
    {
        return $this->hasMany(Posisi::class);
    }

    public function dataKaryawan(): HasMany
    {
        return $this->hasMany(DataKaryawan::class);
    }
}