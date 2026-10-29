<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class MasterImporRequest extends FormRequest
{
    /**
     * Tentukan apakah pengguna diizinkan melakukan request ini.
     */
    public function authorize(): bool
    {
        return true; // Hak akses sudah dilindungi oleh middleware 'permission:students.manage' di rute
    }

    /**
     * Aturan validasi untuk file excel yang diunggah.
     * Mendukung multi-file atau file tunggal gabungan.
     */
    public function rules(): array
    {
        return [
            'file_siswa'      => ['nullable', 'file', 'mimes:xlsx,xls,csv', 'max:10240'],
            'file_program'    => ['nullable', 'file', 'mimes:xlsx,xls,csv', 'max:10240'],
            'file_pegawai'    => ['nullable', 'file', 'mimes:xlsx,xls,csv', 'max:10240'],
            'file_gabungan'   => ['nullable', 'file', 'mimes:xlsx,xls,csv', 'max:10240'],
        ];
    }

    /**
     * Pesan error kustom agar mudah dipahami admin.
     */
    public function messages(): array
    {
        return [
            'mimes' => 'Format file yang diunggah harus berupa Excel (.xlsx, .xls) atau CSV.',
            'max'   => 'Ukuran file maksimal adalah 10 MB.',
        ];
    }
}