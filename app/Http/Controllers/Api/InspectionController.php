<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\InspeksiIkl;
use App\Models\JadwalInspeksi;
use App\Models\LaporanWarga;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InspectionController extends Controller
{
    private const CHECKLIST_FIELDS = ['p1', 'p2', 'p3', 'p4', 'p5', 'p6', 'p7'];

    public function store(Request $request): JsonResponse
    {
        $photo = null;
        foreach (['foto_bukti', 'foto_inspeksi', 'foto_kunjungan', 'photo'] as $photoAlias) {
            $photo = $request->file($photoAlias);

            if ($photo !== null) {
                $request->files->set('foto_bukti', $photo);

                break;
            }
        }

        $indicatorAliases = [
            'p1_dinding_sumur_retak' => ['p1', 'indikator_1', 'p1_indikator_1'],
            'p2_penutup_tidak_rapat' => ['p2', 'indikator_2', 'p2_indikator_2'],
            'p3_lantai_becek_retak' => ['p3', 'indikator_3', 'p3_indikator_3'],
            'p4_spal_tersumbat' => ['p4', 'indikator_4', 'p4_indikator_4'],
            'p5_air_keruh_berbau' => ['p5', 'indikator_5', 'p5_indikator_5'],
            'p6_indikator_6' => ['p6', 'indikator_6'],
            'p7_indikator_7' => ['p7', 'indikator_7'],
        ];
        foreach ($indicatorAliases as $indicatorColumn => $aliases) {
            if (! $request->exists($indicatorColumn)) {
                foreach ($aliases as $alias) {
                    if ($request->exists($alias)) {
                        $request->merge([$indicatorColumn => $request->input($alias)]);

                        break;
                    }
                }
            }
        }

        $validated = $request->validate([
            'id_jadwal' => ['required', 'string', 'max:30', 'exists:trx_jadwal_inspeksi,id_jadwal'],
            'jenis_sarana_air' => ['required', 'in:sumur_bor,sumur_terlindung,pdam,mata_air,lainnya'],
            'jarak_sumber_pencemar' => ['required', 'integer', 'min:0', 'max:99999'],
            'kategori_ikl' => ['nullable', 'in:sumur_gali,sumur_bor,sarang_nyamuk_dbd,jamban_limbah_stbm,tumpukan_sampah'],
            'p1_dinding_sumur_retak' => ['sometimes', 'boolean'],
            'p2_penutup_tidak_rapat' => ['sometimes', 'boolean'],
            'p3_lantai_becek_retak' => ['sometimes', 'boolean'],
            'p4_spal_tersumbat' => ['sometimes', 'boolean'],
            'p5_air_keruh_berbau' => ['sometimes', 'boolean'],
            'p6_indikator_6' => ['sometimes', 'boolean'],
            'p7_indikator_7' => ['sometimes', 'boolean'],
            'rekomendasi_sanitarian' => ['required', 'string', 'min:5', 'max:2000'],
            'tanggal_inspeksi' => ['required', 'date', 'before_or_equal:today'],
            'foto_bukti' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'intervensi_fisik' => ['nullable', 'string', 'max:2000'],
        ]);

        /** @var User $officer */
        $officer = $request->user();

        $category = $validated['kategori_ikl'] ?? ($validated['jenis_sarana_air'] === 'sumur_bor' ? 'sumur_bor' : 'sumur_gali');
        $indicatorColumns = [
            'p1' => 'p1_dinding_sumur_retak',
            'p2' => 'p2_penutup_tidak_rapat',
            'p3' => 'p3_lantai_becek_retak',
            'p4' => 'p4_spal_tersumbat',
            'p5' => 'p5_air_keruh_berbau',
            'p6' => 'p6_indikator_6',
            'p7' => 'p7_indikator_7',
        ];
        $answers = [];
        foreach (self::CHECKLIST_FIELDS as $field) {
            $answers[$field] = (bool) ($validated[$indicatorColumns[$field]] ?? false);
        }
        $totalSkor = count(array_filter($answers));
        $kategoriRisiko = InspeksiIkl::calculateRiskCategory($totalSkor, $category, $answers)['code'];

        $fotoPath = $request->hasFile('foto_bukti')
            ? $request->file('foto_bukti')->store('inspeksi-ikl', 'public')
            : null;

        $result = DB::transaction(function () use ($validated, $officer, $category, $answers, $totalSkor, $kategoriRisiko, $fotoPath): array {
            $jadwal = JadwalInspeksi::query()
                ->whereKey($validated['id_jadwal'])
                ->lockForUpdate()
                ->first();

            if ($jadwal === null) {
                abort(404, 'Jadwal inspeksi tidak ditemukan.');
            }

            if ($jadwal->id_operator !== $officer->id_user) {
                abort(403, 'Jadwal ini tidak ditugaskan kepada akun Anda.');
            }

            if ($jadwal->status_kunjungan !== 'terjadwal') {
                abort(409, 'Jadwal inspeksi ini sudah tidak aktif.');
            }

            if ($jadwal->inspeksiIkl()->exists()) {
                abort(409, 'Hasil inspeksi untuk jadwal ini sudah pernah dikirim.');
            }

            $inspeksi = InspeksiIkl::create([
                'id_jadwal' => $jadwal->id_jadwal,
                'kategori_ikl' => $category,
                'jenis_sarana_air' => $validated['jenis_sarana_air'],
                'jarak_sumber_pencemar' => $validated['jarak_sumber_pencemar'],
                'p1_dinding_sumur_retak' => $answers['p1'],
                'p2_penutup_tidak_rapat' => $answers['p2'],
                'p3_lantai_becek_retak' => $answers['p3'],
                'p4_spal_tersumbat' => $answers['p4'],
                'p5_air_keruh_berbau' => $answers['p5'],
                'p6_indikator_6' => $answers['p6'],
                'p7_indikator_7' => $answers['p7'],
                'detail_indikator' => InspeksiIkl::buildIndicatorDetails($category, $answers),
                'total_skor_ya' => $totalSkor,
                'kategori_risiko' => $kategoriRisiko,
                'rekomendasi_sanitarian' => $validated['rekomendasi_sanitarian'],
                'intervensi_fisik' => $validated['intervensi_fisik'] ?? null,
                'foto_bukti' => $fotoPath,
                'tanggal_inspeksi' => $validated['tanggal_inspeksi'],
            ]);

            $jadwal->update(['status_kunjungan' => 'selesai']);

            $laporan = $jadwal->laporan()->first();
            if ($laporan instanceof LaporanWarga) {
                $laporan->update(['status_laporan' => 'selesai']);
            }

            return [
                'id_inspeksi' => $inspeksi->id_inspeksi,
                'id_jadwal' => $jadwal->id_jadwal,
                'total_skor_ya' => $totalSkor,
                'kategori_risiko' => $kategoriRisiko,
                'detail_indikator' => $inspeksi->detail_indikator,
                'label_kategori_risiko' => match ($kategoriRisiko) {
                    'aman' => 'Risiko Rendah (Aman)',
                    'risiko_sedang' => 'Risiko Sedang',
                    'risiko_tinggi' => 'Risiko Tinggi',
                    'risiko_amat_tinggi' => 'Risiko Amat Tinggi',
                    default => 'Risiko Rendah (Aman)',
                },
                'status_kunjungan' => $jadwal->status_kunjungan,
                'status_laporan' => $laporan?->status_laporan,
                'p1' => $inspeksi->p1_dinding_sumur_retak,
                'p2' => $inspeksi->p2_penutup_tidak_rapat,
                'p3' => $inspeksi->p3_lantai_becek_retak,
                'p4' => $inspeksi->p4_spal_tersumbat,
                'p5' => $inspeksi->p5_air_keruh_berbau,
                'foto_bukti' => $inspeksi->foto_bukti,
                'foto_bukti_url' => $inspeksi->foto_bukti_url,
                'foto_inspeksi_url' => $inspeksi->foto_bukti_url,
            ];
        });

        return response()->json([
            'message' => 'Hasil inspeksi berhasil dikirim.',
            'data' => $result,
        ], 201);
    }
}
