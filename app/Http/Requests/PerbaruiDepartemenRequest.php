<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PerbaruiDepartemenRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $departemen = $this->route('departemen');

        return [
            'nama_departemen' => [
                'required',
                'string',
                'max:100',
                // Indeks nama_departemen unik global, termasuk yang ada di Data Terhapus
                Rule::unique('departemen', 'nama_departemen')->ignore($departemen?->id),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'max'      => ':attribute maksimal :max karakter.',
            'unique'   => 'Nama departemen sudah terdaftar atau pernah digunakan sebelumnya. Gunakan nama lain atau pulihkan dari Data Terhapus.',
        ];
    }

    public function attributes(): array
    {
        return [
            'nama_departemen' => 'nama departemen',
        ];
    }
}
