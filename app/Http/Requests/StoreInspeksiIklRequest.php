<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreInspeksiIklRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'id_jadwal' => ['required', 'string', 'max:30', 'exists:trx_jadwal_inspeksi,id_jadwal', 'unique:trx_inspeksi_ikl,id_jadwal'],
            'jenis_sarana_air' => ['required', 'in:sumur_bor,sumur_terlindung,pdam,mata_air,lainnya'],
            'kategori_ikl' => ['required', 'in:sumur_gali,sumur_bor,sarang_nyamuk_dbd,jamban_limbah_stbm,tumpukan_sampah'],
            'jarak_sumber_pencemar' => ['required', 'integer', 'min:0', 'max:999'],

            // Checklist parameter fisik (p1–p5): boolean, wajib diisi
            'p1_dinding_sumur_retak' => ['required', 'boolean'],
            'p2_penutup_tidak_rapat' => ['required', 'boolean'],
            'p3_lantai_becek_retak' => ['required', 'boolean'],
            'p4_spal_tersumbat' => ['required', 'boolean'],
            'p5_air_keruh_berbau' => ['required', 'boolean'],
            'p6_indikator_6' => ['required', 'boolean'],
            'p7_indikator_7' => ['required', 'boolean'],

            'rekomendasi_sanitarian' => ['required', 'string', 'min:20', 'max:2000'],
            'tanggal_inspeksi' => ['required', 'date', 'before_or_equal:today'],
            'foto_bukti' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'foto_inspeksi' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'intervensi_fisik' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'id_jadwal.unique' => 'Hasil IKL untuk jadwal ini sudah pernah diinput.',
            'jarak_sumber_pencemar.min' => 'Jarak sumber pencemar tidak boleh negatif.',
            'rekomendasi_sanitarian.min' => 'Rekomendasi sanitarian minimal 20 karakter — harap isi dengan saran yang spesifik.',
            'tanggal_inspeksi.before_or_equal' => 'Tanggal inspeksi tidak boleh di masa depan.',
            'foto_bukti.image' => 'Berkas inspeksi harus berupa gambar.',
            'foto_bukti.mimes' => 'Foto inspeksi harus berformat JPG, JPEG, PNG, atau WebP.',
            'foto_bukti.max' => 'Ukuran foto inspeksi maksimal 5 MB.',
            'foto_inspeksi.image' => 'Berkas inspeksi harus berupa gambar.',
            'foto_inspeksi.mimes' => 'Foto inspeksi harus berformat JPG, JPEG, PNG, atau WebP.',
            'foto_inspeksi.max' => 'Ukuran foto inspeksi maksimal 5 MB.',
        ];
    }

    /**
     * Hitung total_skor_ya dan kategori_risiko secara otomatis
     * sebelum data disimpan.
     */
    public function prepareForValidation(): void
    {
        if (! $this->hasFile('foto_bukti') && $this->hasFile('foto_inspeksi')) {
            $this->files->set('foto_bukti', $this->file('foto_inspeksi'));
        }

        // Normalisasi checkbox: nilai string '1'/'0' dari form HTML → boolean
        $this->merge([
            'p1_dinding_sumur_retak' => $this->boolean('p1_dinding_sumur_retak') || $this->boolean('p1'),
            'p2_penutup_tidak_rapat' => $this->boolean('p2_penutup_tidak_rapat') || $this->boolean('p2'),
            'p3_lantai_becek_retak' => $this->boolean('p3_lantai_becek_retak') || $this->boolean('p3'),
            'p4_spal_tersumbat' => $this->boolean('p4_spal_tersumbat') || $this->boolean('p4'),
            'p5_air_keruh_berbau' => $this->boolean('p5_air_keruh_berbau') || $this->boolean('p5'),
            'p6_indikator_6' => $this->boolean('p6_indikator_6'),
            'p7_indikator_7' => $this->boolean('p7_indikator_7'),
            'kategori_ikl' => $this->input('kategori_ikl', $this->input('jenis_sarana_air') === 'sumur_bor' ? 'sumur_bor' : 'sumur_gali'),
        ]);
    }
}
