<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SimpanCatatanHasilTesRequest extends FormRequest
{
    /** Hanya pemegang izin review (Admin HR, Super Admin) yang mengisi kesimpulan; HR Viewer hanya melihat. */
    public function authorize(): bool
    {
        return (bool) $this->user()?->hasIzin('hasil_tes.review');
    }

    public function rules(): array
    {
        return [
            'catatan_hr' => 'nullable|string|max:5000',
            'rekomendasi_hr' => 'nullable|in:' . implode(',', array_keys(daftar_rekomendasi())),
        ];
    }

    public function messages(): array
    {
        return [
            'max' => ':attribute maksimal :max karakter.',
            'in' => ':attribute tidak valid.',
        ];
    }

    public function attributes(): array
    {
        return [
            'catatan_hr' => 'catatan HR',
            'rekomendasi_hr' => 'rekomendasi',
        ];
    }
}
