<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PerbaruiProfilRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'no_hp'          => ['required', 'string', 'max:20'],
            'tanggal_lahir'  => ['nullable', 'date', 'before_or_equal:today'],
        ];
    }

    public function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'max'      => ':attribute maksimal 20 karakter.',
            'before_or_equal' => ':attribute tidak boleh melewati hari ini.',
        ];
    }

    public function attributes(): array
    {
        return [
            'no_hp'           => 'Nomor HP',
            'tanggal_lahir'   => 'Tanggal Lahir',
        ];
    }
}
