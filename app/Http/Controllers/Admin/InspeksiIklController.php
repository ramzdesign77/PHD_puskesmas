<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreInspeksiIklRequest;
use App\Models\Desa;
use App\Models\InspeksiIkl;
use App\Models\JadwalInspeksi;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class InspeksiIklController extends Controller
{
    /**
     * Halaman rekap semua hasil IKL Air yang sudah selesai diinspeksi.
     * Menggabungkan: trx_laporan_warga + trx_jadwal_inspeksi + app_users + trx_inspeksi_ikl
     */
    public function index(Request $request): View
    {
        $allowedPerPage = [20, 50, 80, 100];
        $requestedPerPage = (int) $request->query('per_page', 20);
        $perPage = in_array($requestedPerPage, $allowedPerPage, true) ? $requestedPerPage : 20;

        $query = JadwalInspeksi::query()
            ->with([
                'laporan.desa',
                'operator',
                'inspeksiIkl',
            ])
            ->where('status_kunjungan', 'selesai')
            ->whereHas('inspeksiIkl');

        $query->when($request->filled('q'), fn ($q) => $q->where(fn ($sub) => $sub
            ->whereHas('laporan', fn ($l) => $l
                ->where('kode_tiket', 'like', "%{$request->q}%")
                ->orWhere('nama_pelapor', 'like', "%{$request->q}%"))
            ->orWhereHas('inspeksiIkl', fn ($i) => $i
                ->where('rekomendasi_sanitarian', 'like', "%{$request->q}%")
                ->orWhere('intervensi_fisik', 'like', "%{$request->q}%"))));

        // Mendukung param lama (kategori_risiko) dan baru (risiko)
        $risikoFilter = $request->filled('kategori_risiko') ? $request->kategori_risiko : $request->risiko;
        $query->when($risikoFilter, fn ($q) => $q->whereHas('inspeksiIkl', fn ($i) => $i->where('kategori_risiko', $risikoFilter)));

        $query->when($request->filled('id_operator'), fn ($q) => $q->where('id_operator', $request->id_operator));

        $query->when($request->filled('id_desa'),
            fn ($q) => $q->whereHas('laporan', fn ($l) => $l->where('id_desa', $request->id_desa)));

        $query->when($request->filled('kategori_ikl'),
            fn ($q) => $q->whereHas('inspeksiIkl', fn ($i) => $i->where('kategori_ikl', $request->kategori_ikl)));

        $query->when($request->filled('date_from'),
            fn ($q) => $q->whereHas('inspeksiIkl', fn ($i) => $i->whereDate('tanggal_inspeksi', '>=', $request->date_from)));

        $query->when($request->filled('date_to'),
            fn ($q) => $q->whereHas('inspeksiIkl', fn ($i) => $i->whereDate('tanggal_inspeksi', '<=', $request->date_to)));

        $query->when($request->filled('intervensi'), function ($q) use ($request) {
            if ($request->intervensi === 'ada') {
                $q->whereHas('inspeksiIkl', fn ($i) => $i->whereNotNull('intervensi_fisik')->where('intervensi_fisik', '!=', ''));
            } elseif ($request->intervensi === 'tidak') {
                $q->whereHas('inspeksiIkl', fn ($i) => $i->where(fn ($s) => $s->whereNull('intervensi_fisik')->orWhere('intervensi_fisik', '')));
            }
        });

        $jadwalList = $query->orderBy('tanggal_kunjungan', 'desc')->paginate($perPage)->withQueryString();

        $rekapStatistik = InspeksiIkl::selectRaw("
            COUNT(*) as total_inspeksi,
            SUM(CASE WHEN kategori_risiko = 'aman'          THEN 1 ELSE 0 END) as jumlah_aman,
            SUM(CASE WHEN kategori_risiko = 'risiko_sedang' THEN 1 ELSE 0 END) as jumlah_sedang,
            SUM(CASE WHEN kategori_risiko = 'risiko_tinggi' THEN 1 ELSE 0 END) as jumlah_tinggi,
            ROUND(AVG(total_skor_ya), 1) as rata_rata_skor
        ")->first();

        $semuaPetugas = User::where('is_active', true)
            ->sanitarian()
            ->orderBy('nama_lengkap')
            ->get(['id_user', 'nama_lengkap']);

        $desaList = Desa::orderBy('nama_desa')->get(['id_desa', 'nama_desa']);

        return view('admin.inspeksi-ikl.index', compact('jadwalList', 'rekapStatistik', 'semuaPetugas', 'desaList'));
    }

    /**
     * Halaman detail hasil inspeksi satu jadwal.
     */
    public function show(string $id_jadwal): View
    {
        $jadwal = JadwalInspeksi::with([
            'laporan.desa',
            'operator',
            'inspeksiIkl',
        ])->findOrFail($id_jadwal);

        abort_if(is_null($jadwal->inspeksiIkl), 404, 'Hasil inspeksi belum tersedia.');

        $labelParameter = InspeksiIkl::labelParameter();
        $fallbackIndicators = InspeksiIkl::buildIndicatorDetails(
            $jadwal->inspeksiIkl->kategori_ikl ?? 'sumur_gali',
            collect([
                1 => 'p1_dinding_sumur_retak',
                2 => 'p2_penutup_tidak_rapat',
                3 => 'p3_lantai_becek_retak',
                4 => 'p4_spal_tersumbat',
                5 => 'p5_air_keruh_berbau',
                6 => 'p6_indikator_6',
                7 => 'p7_indikator_7',
            ])->mapWithKeys(fn (string $column, int $number): array => [
                'p'.$number => (bool) $jadwal->inspeksiIkl->getAttribute($column),
            ])->all(),
        );
        $storedIndicators = $jadwal->inspeksiIkl->detail_indikator;
        $indikatorList = is_array($storedIndicators) && $storedIndicators !== []
            ? array_values($storedIndicators)
            : $fallbackIndicators;
        $indikatorList = array_map(
            static fn (mixed $indicator, int $index): array => is_array($indicator)
                ? $indicator
                : ($fallbackIndicators[$index] ?? []),
            $indikatorList,
            array_keys($indikatorList),
        );

        return view('admin.inspeksi-ikl.show', compact('jadwal', 'labelParameter', 'indikatorList'));
    }

    /**
     * Form input hasil inspeksi IKL oleh petugas lapangan.
     */
    public function create(string $id_jadwal): View
    {
        $jadwal = JadwalInspeksi::with(['laporan.desa', 'petugas'])
            ->findOrFail($id_jadwal);

        abort_if(
            ! is_null($jadwal->inspeksiIkl),
            422,
            'Hasil IKL untuk jadwal ini sudah pernah diinput.'
        );

        abort_unless(
            $jadwal->status_kunjungan === 'terjadwal',
            422,
            'Jadwal ini tidak dalam status aktif.'
        );

        $kategoriIkl = $jadwal->laporan?->kategori_laporan === 'sarang_nyamuk_dbd'
            ? 'sarang_nyamuk_dbd'
            : ($jadwal->laporan?->kategori_laporan === 'jamban_limbah_stbm'
                ? 'jamban_limbah_stbm'
                : ($jadwal->laporan?->kategori_laporan === 'tumpukan_sampah' ? 'tumpukan_sampah' : 'sumur_gali'));
        $pertanyaan = InspeksiIkl::getQuestionsByCategory($kategoriIkl);
        $bankPertanyaan = collect(['sumur_gali', 'sumur_bor', 'sarang_nyamuk_dbd', 'jamban_limbah_stbm', 'tumpukan_sampah'])
            ->mapWithKeys(fn (string $category): array => [$category => InspeksiIkl::getQuestionsByCategory($category)])
            ->all();

        return view('admin.inspeksi-ikl.create', compact('jadwal', 'kategoriIkl', 'pertanyaan', 'bankPertanyaan'));
    }

    /**
     * Simpan hasil inspeksi IKL + update status jadwal & laporan → selesai.
     */
    public function store(StoreInspeksiIklRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        // Hitung total skor dari jawaban "Ya" (true)
        $indicatorColumns = [
            1 => 'p1_dinding_sumur_retak',
            2 => 'p2_penutup_tidak_rapat',
            3 => 'p3_lantai_becek_retak',
            4 => 'p4_spal_tersumbat',
            5 => 'p5_air_keruh_berbau',
            6 => 'p6_indikator_6',
            7 => 'p7_indikator_7',
        ];
        $answers = collect($indicatorColumns)->mapWithKeys(fn (string $column, int $number): array => [
            'p'.$number => (bool) $validated[$column],
        ])->all();
        $totalSkorYa = count(array_filter($answers));
        $risk = InspeksiIkl::calculateRiskCategory($totalSkorYa, $validated['kategori_ikl'], $answers);
        $kategoriRisiko = $risk['code'];

        $photo = $request->file('foto_bukti') ?? $request->file('foto_inspeksi');
        $fotoPath = $photo?->store('inspeksi-ikl', 'public');

        if ($fotoPath === false) {
            throw new RuntimeException('Gagal menyimpan foto inspeksi IKL.');
        }

        try {
            $inspeksi = DB::transaction(function () use (
                $validated,
                $answers,
                $totalSkorYa,
                $kategoriRisiko,
                $fotoPath,
            ): InspeksiIkl {
                $jadwal = JadwalInspeksi::query()
                    ->with('laporan')
                    ->whereKey($validated['id_jadwal'])
                    ->lockForUpdate()
                    ->firstOrFail();

                abort_if($jadwal->status_kunjungan !== 'terjadwal', 409, 'Jadwal ini tidak lagi aktif.');
                abort_if($jadwal->inspeksiIkl()->exists(), 409, 'Hasil IKL untuk jadwal ini sudah pernah diinput.');

                $inspeksi = InspeksiIkl::create([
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
                    'total_skor_ya' => $totalSkorYa,
                    'kategori_risiko' => $kategoriRisiko,
                    'rekomendasi_sanitarian' => $validated['rekomendasi_sanitarian'],
                    'tanggal_inspeksi' => $validated['tanggal_inspeksi'],
                    'foto_bukti' => $fotoPath,
                    'intervensi_fisik' => $validated['intervensi_fisik'] ?? null,
                ]);

                $jadwal->update(['status_kunjungan' => 'selesai']);
                $jadwal->laporan?->update(['status_laporan' => 'selesai']);

                return $inspeksi;
            });
        } catch (Throwable $exception) {
            if (is_string($fotoPath) && ! Storage::disk('public')->delete($fotoPath)) {
                report(new RuntimeException('Foto inspeksi gagal dibersihkan setelah transaksi gagal.'));
            }

            throw $exception;
        }

        $labelKategori = match ($inspeksi->kategori_risiko) {
            'aman' => 'Aman',
            'risiko_sedang' => 'Risiko Sedang',
            'risiko_tinggi' => 'Risiko Tinggi',
            'risiko_amat_tinggi' => 'Risiko Amat Tinggi',
            default => $inspeksi->kategori_risiko,
        };

        return redirect()->route('admin.inspeksi-ikl.index')
            ->with('success', "Hasil IKL berhasil disimpan. Kategori Risiko: {$labelKategori} (Skor: {$totalSkorYa}/7).");
    }
}
