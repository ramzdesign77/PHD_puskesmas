<?php

namespace App\Http\Controllers;

use App\Models\InspeksiIkl;
use App\Models\JadwalInspeksi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Controller untuk Petugas Sanitarian mengisi Form IKL Air.
 *
 * Flow:
 *   1. Petugas membuka halaman form IKL dari jadwal mereka.
 *   2. Mengisi checklist kondisi fisik sarana air.
 *   3. Submit → inspeksi_ikl tersimpan, status_kunjungan & status_laporan → 'selesai'.
 */
class InspeksiIklController extends Controller
{
    /**
     * GET /inspeksi/{id_jadwal}/form
     *
     * Tampilkan form input hasil IKL untuk jadwal tertentu.
     * Hanya petugas yang ditugaskan yang bisa mengisi.
     */
    public function form(string $idJadwal)
    {
        $jadwal = JadwalInspeksi::with(['laporan.desa', 'operator'])
            ->where('status_kunjungan', 'terjadwal')
            ->findOrFail($idJadwal);

        // Pastikan hanya operator yang ditugaskan yang bisa akses
        $currentUserId = session('user_id');
        if ($jadwal->id_operator !== $currentUserId && session('role') !== 'admin') {
            abort(403, 'Anda tidak berwenang mengisi inspeksi ini.');
        }

        $kategoriIkl = $jadwal->laporan?->kategori_laporan === 'sarang_nyamuk_dbd'
            ? 'sarang_nyamuk_dbd'
            : ($jadwal->laporan?->kategori_laporan === 'jamban_limbah_stbm'
                ? 'jamban_limbah_stbm'
                : ($jadwal->laporan?->kategori_laporan === 'tumpukan_sampah'
                    ? 'tumpukan_sampah'
                    : ($jadwal->laporan?->kategori_laporan === 'air_sumur_keruh_berbau' ? 'sumur_bor' : 'sumur_gali')));
        $pertanyaan = InspeksiIkl::getQuestionsByCategory($kategoriIkl);
        $bankPertanyaan = collect(['sumur_gali', 'sumur_bor', 'sarang_nyamuk_dbd', 'jamban_limbah_stbm', 'tumpukan_sampah'])
            ->mapWithKeys(fn (string $category): array => [$category => InspeksiIkl::getQuestionsByCategory($category)])
            ->all();

        return view('inspeksi.form', compact('jadwal', 'kategoriIkl', 'pertanyaan', 'bankPertanyaan'));
    }

    /**
     * POST /inspeksi/{id_jadwal}/submit
     *
     * Simpan hasil IKL Air, lalu otomatis update status kunjungan & laporan ke 'selesai'.
     *
     * State machine yang dijalankan (dalam 1 transaction):
     *   inspeksi_ikl (INSERT)
     *   jadwal_inspeksi.status_kunjungan → 'selesai'
     *   laporan_warga.status_laporan     → 'selesai'  (jika berasal dari laporan warga)
     */
    public function submit(Request $request, string $idJadwal): RedirectResponse
    {
        $jadwal = JadwalInspeksi::with('laporan')
            ->where('status_kunjungan', 'terjadwal')
            ->findOrFail($idJadwal);

        // Pastikan operator yang benar atau admin
        $currentUserId = session('user_id');
        if ($jadwal->id_operator !== $currentUserId && session('role') !== 'admin') {
            abort(403, 'Anda tidak berwenang mengirim inspeksi ini.');
        }

        $request->merge([
            'kategori_ikl' => $request->input('kategori_ikl', $request->input('jenis_sarana_air') === 'sumur_bor' ? 'sumur_bor' : 'sumur_gali'),
            'p1_dinding_sumur_retak' => $request->boolean('p1_dinding_sumur_retak') || $request->boolean('p1'),
            'p2_penutup_tidak_rapat' => $request->boolean('p2_penutup_tidak_rapat') || $request->boolean('p2'),
            'p3_lantai_becek_retak' => $request->boolean('p3_lantai_becek_retak') || $request->boolean('p3'),
            'p4_spal_tersumbat' => $request->boolean('p4_spal_tersumbat') || $request->boolean('p4'),
            'p5_air_keruh_berbau' => $request->boolean('p5_air_keruh_berbau') || $request->boolean('p5'),
            'p6_indikator_6' => $request->boolean('p6_indikator_6') || $request->boolean('p6') || $request->boolean('indikator_6'),
            'p7_indikator_7' => $request->boolean('p7_indikator_7') || $request->boolean('p7') || $request->boolean('indikator_7'),
        ]);

        $validated = $request->validate([
            'jenis_sarana_air' => 'required|in:sumur_bor,sumur_terlindung,pdam,mata_air,lainnya',
            'kategori_ikl' => 'required|in:sumur_gali,sumur_bor,sarang_nyamuk_dbd,jamban_limbah_stbm,tumpukan_sampah',
            'jarak_sumber_pencemar' => 'required|integer|min:0|max:99999',
            'p1_dinding_sumur_retak' => 'nullable|boolean',
            'p2_penutup_tidak_rapat' => 'nullable|boolean',
            'p3_lantai_becek_retak' => 'nullable|boolean',
            'p4_spal_tersumbat' => 'nullable|boolean',
            'p5_air_keruh_berbau' => 'nullable|boolean',
            'p6_indikator_6' => 'nullable|boolean',
            'p7_indikator_7' => 'nullable|boolean',
            'rekomendasi_sanitarian' => 'required|string|min:5|max:2000',
            'tanggal_inspeksi' => 'required|date|before_or_equal:today',
            'intervensi_fisik' => 'nullable|string|max:2000',
            'foto_bukti' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
            'foto_inspeksi' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
        ]);

        // Hitung skor: jumlah kondisi berbahaya yang dicentang (true)
        $indicatorFields = [
            1 => 'p1_dinding_sumur_retak',
            2 => 'p2_penutup_tidak_rapat',
            3 => 'p3_lantai_becek_retak',
            4 => 'p4_spal_tersumbat',
            5 => 'p5_air_keruh_berbau',
            6 => 'p6_indikator_6',
            7 => 'p7_indikator_7',
        ];
        $answers = collect(range(1, 7))->mapWithKeys(fn (int $number): array => [
            'p'.$number => (bool) ($validated[$indicatorFields[$number]] ?? false),
        ])->all();
        $totalSkor = count(array_filter($answers));
        $kategoriRisiko = InspeksiIkl::calculateRiskCategory($totalSkor, $validated['kategori_ikl'], $answers)['code'];

        // ── Database transaction: insert inspeksi + update dua status ──────
        $foto = $request->file('foto_bukti') ?? $request->file('foto_inspeksi');
        $fotoPath = $foto !== null
            ? $foto->store('inspeksi-ikl', 'public')
            : null;

        DB::transaction(function () use ($jadwal, $validated, $totalSkor, $kategoriRisiko, $answers, $fotoPath): void {
            // 1. Simpan data inspeksi IKL
            InspeksiIkl::create([
                'id_jadwal' => $jadwal->id_jadwal,
                'jenis_sarana_air' => $validated['jenis_sarana_air'],
                'kategori_ikl' => $validated['kategori_ikl'],
                'jarak_sumber_pencemar' => $validated['jarak_sumber_pencemar'],
                'p1_dinding_sumur_retak' => $answers['p1'],
                'p2_penutup_tidak_rapat' => $answers['p2'],
                'p3_lantai_becek_retak' => $answers['p3'],
                'p4_spal_tersumbat' => $answers['p4'],
                'p5_air_keruh_berbau' => $answers['p5'],
                'p6_indikator_6' => $answers['p6'],
                'p7_indikator_7' => $answers['p7'],
                'detail_indikator' => InspeksiIkl::buildIndicatorDetails($validated['kategori_ikl'], $answers),
                'total_skor_ya' => $totalSkor,
                'kategori_risiko' => $kategoriRisiko,
                'rekomendasi_sanitarian' => $validated['rekomendasi_sanitarian'],
                'intervensi_fisik' => $validated['intervensi_fisik'] ?? null,
                'foto_bukti' => $fotoPath,
                'tanggal_inspeksi' => $validated['tanggal_inspeksi'],
            ]);

            // 2. Update status jadwal → selesai
            $jadwal->update(['status_kunjungan' => 'selesai']);

            // 3. Update status laporan → selesai (jika bukan IKL rutin tanpa laporan)
            if ($jadwal->laporan !== null) {
                $jadwal->laporan->update(['status_laporan' => 'selesai']);
            }
        });

        return redirect()->route('schedules.index')
            ->with('success', 'Hasil inspeksi IKL berhasil disimpan. Status laporan telah diperbarui menjadi Selesai.');
    }

    /**
     * GET /inspeksi/{id_inspeksi}
     *
     * Detail hasil inspeksi (untuk admin / kepala puskesmas).
     */
    public function show(string $idInspeksi)
    {
        $inspeksi = InspeksiIkl::with([
            'jadwal.laporan.desa',
            'jadwal.operator',
        ])->findOrFail($idInspeksi);

        $indicatorColumns = [
            1 => 'p1_dinding_sumur_retak',
            2 => 'p2_penutup_tidak_rapat',
            3 => 'p3_lantai_becek_retak',
            4 => 'p4_spal_tersumbat',
            5 => 'p5_air_keruh_berbau',
            6 => 'p6_indikator_6',
            7 => 'p7_indikator_7',
        ];
        $answers = [];

        foreach ($indicatorColumns as $number => $column) {
            $answers['p'.$number] = (bool) $inspeksi->getAttribute($column);
        }

        $category = is_string($inspeksi->kategori_ikl) ? $inspeksi->kategori_ikl : 'sumur_gali';
        $fallbackChecklists = InspeksiIkl::buildIndicatorDetails($category, $answers);
        $checklists = $inspeksi->detail_indikator;

        if (! is_array($checklists) || $checklists === []) {
            $checklists = $fallbackChecklists;
        } else {
            $checklists = array_values($checklists);

            foreach ($checklists as $index => $item) {
                $fallback = $fallbackChecklists[$index] ?? [
                    'nomor' => $index + 1,
                    'pertanyaan' => 'Indikator '.($index + 1),
                    'jawaban' => false,
                    'skor' => 0,
                ];

                if (! is_array($item)) {
                    $answer = is_bool($item) || is_numeric($item)
                        ? filter_var($item, FILTER_VALIDATE_BOOLEAN)
                        : false;
                    $checklists[$index] = array_replace($fallback, [
                        'jawaban' => $answer,
                        'skor' => (int) $answer,
                    ]);

                    continue;
                }

                $question = $item['pertanyaan'] ?? $item[0] ?? null;
                $answer = filter_var($item['jawaban'] ?? $item[1] ?? false, FILTER_VALIDATE_BOOLEAN);

                $checklists[$index] = [
                    'nomor' => $item['nomor'] ?? $index + 1,
                    'pertanyaan' => is_string($question) && trim($question) !== ''
                        ? $question
                        : $fallback['pertanyaan'],
                    'jawaban' => $answer,
                    'skor' => (int) $answer,
                ];
            }
        }

        return view('inspeksi.show', compact('inspeksi', 'checklists'));
    }
}
