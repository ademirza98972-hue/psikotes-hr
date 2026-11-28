<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Admin\PeranController;
use App\Models\Peran;
use Illuminate\Validation\Rule;

class PerbaruiPeranRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $id = $this->route('peran');

        return [
            'nama_peran' => [
                'required',
                'string',
                'max:255',
                Rule::unique('peran', 'nama_peran')
                    ->ignore($id), // indeks nama_peran unik global, termasuk yang ada di Data Terhapus
            ],
            'deskripsi' => ['nullable', 'string', 'max:1000'],
            // Peran peserta (Kandidat/Karyawan) memang tanpa izin; controller mengosongkannya
            'izin' => [Rule::requiredIf(! in_array(Peran::find($id)?->nama_peran, PeranController::PERAN_PESERTA, true)), 'array'],
            'izin.*' => [
                'integer',
                function ($attribute, $value, $fail) {
                    if (! DB::table('izin')
                        ->where('id', $value)
                        ->exists()) {
                        $fail(':attribute tidak valid.');
                    }
                },
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'unique' => ':Attribute sudah dipakai, termasuk oleh peran di Data Terhapus.',
            'izin.required' => 'Pilih minimal satu izin.',
            'izin.min' => 'Pilih minimal satu izin.',
            'izin.*.exists' => 'Izin tidak valid.',
        ];
    }

    public function attributes(): array
    {
        return [
            'nama_peran' => 'nama peran',
            'deskripsi' => 'deskripsi',
            'izin' => 'izin',
        ];
    }
}