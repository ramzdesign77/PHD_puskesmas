<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReportStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nama_lengkap' => ['required', 'string', 'max:255'],
            'nik' => ['nullable', 'string', 'max:16'],
            'nomor_telepon' => ['required', 'string', 'max:20', 'regex:/^[0-9+().\s-]+$/'],
            'village_id' => ['required', 'string', 'max:30', 'exists:ref_desa,id_desa'],
            'rt' => ['required', 'string', 'max:5'],
            'rw' => ['required', 'string', 'max:5'],
            'kategori_laporan' => ['required', 'string', 'max:100', Rule::in(['Masalah air', 'Jamban/Sanitasi', 'Lainnya', 'air_sumur_keruh_berbau', 'sarang_nyamuk_dbd', 'jamban_limbah_stbm', 'tumpukan_sampah', 'air_masalah', 'sanitasi_lingkungan'])],
            'deskripsi_masalah' => ['required', 'string', 'min:10', 'max:2000'],
            'foto_bukti' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];
    }

    public function messages(): array
    {
        return [
            'nama_lengkap.required' => 'Nama lengkap wajib diisi.',
            'username.required' => 'Username wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'village_id.exists' => 'Desa yang dipilih tidak terdaftar.',
            'kategori_laporan.in' => 'Kategori laporan yang dipilih tidak valid.',
            'deskripsi_masalah.min' => 'Deskripsi laporan minimal 10 karakter.',
        ];
    }
}
