<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SimpanPosisiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // Indeks posisi_nama_posisi_unique global: lintas departemen dan termasuk Data Terhapus
            'nama_posisi'   => ['required', 'string', 'max:100', Rule::unique('posisi', 'nama_posisi')->ignore($this->route('posisi')?->id)],
            'departemen_id' => ['required', Rule::exists('departemen', 'id')->whereNull('deleted_at')],
        ];
    }

    public function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'max'      => ':attribute maksimal :max karakter.',
            'exists'   => ':attribute tidak valid atau sudah dihapus.',
            'unique'   => 'Nama posisi sudah dipakai (nama posisi berlaku di semua departemen, termasuk yang ada di Data Terhapus).',
        ];
    }

    public function attributes(): array
    {
        return [
            'nama_posisi'   => 'nama posisi',
            'departemen_id' => 'departemen',
        ];
    }
}
