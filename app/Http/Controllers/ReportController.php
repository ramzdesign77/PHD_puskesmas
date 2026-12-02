<?php

namespace App\Http\Controllers;

use App\Models\Desa;
use App\Models\JadwalInspeksi;
use App\Models\LaporanWarga;
use App\Models\User;
use App\Support\CsvExport;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Controller untuk halaman Admin – Tab Laporan Masuk & Penjadwalan (Tab 1)
 * serta Rekap Hasil Inspeksi IKL Air (Tab 2).
 *
 * Route yang dilayani:
 *  GET  /reports          → index()
 *  POST /reports/jadwalkan/{id_laporan} → jadwalkan()
 *  POST /reports/tolak/{id_laporan}     → tolak()
 *  POST /reports/reschedule/{id_jadwal} → reschedule()
 */
class ReportController extends Controller
{
    private const SCHEDULE_CONFLICT_MESSAGE = 'Petugas ini sudah memiliki jadwal pada tanggal tersebut. Silakan pilih tanggal lain atau petugas lain.';

    // ─────────────────────────────────────────────────────────────────────────
    // READ: Halaman utama (Tab 1 + Tab 2)
    // ─────────────────────────────────────────────────────────────────────────

    public function index(Request $request)
    {
        $role = session('role');
        $request->validate([
            'q' => ['nullable', 'string', 'max:100', 'regex:/^[\pL\pN\s-]+$/u'],
        ], [
            'q.regex' => 'Pencarian hanya boleh berisi huruf, angka, spasi, dan tanda hubung (-).',
            'q.max' => 'Pencarian maksimal 100 karakter.',
        ]);

        $allowedPerPage = [20, 50, 80, 100];
        $requestedPerPage = (int) $request->query('per_page', 20);
        $perPage = in_array($requestedPerPage, $allowedPerPage, true) ? $requestedPerPage : 20;

        // ── Tab 1: Laporan aktif (menunggu & dijadwalkan) ──────────────────
        $statusFilter = $request->filled('status') ? $request->status : $request->status_laporan;
        $queryAktif = LaporanWarga::with(['desa', 'jadwal.operator', 'jadwal.inspeksiIkl'])
            ->when($statusFilter, fn ($q) => $q->where('status_laporan', $statusFilter),
                fn ($q) => $q->whereIn('status_laporan', ['menunggu', 'dibaca', 'diterima', 'dijadwalkan']))
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($sub) => $sub
                ->where('kode_tiket', 'like', "%{$request->q}%")
                ->orWhere('nama_pelapor', 'like', "%{$request->q}%")
                ->orWhere('no_wa', 'like', "%{$request->q}%")
                ->orWhere('deskripsi', 'like', "%{$request->q}%")))
            ->when($request->filled('id_desa'), fn ($q) => $q->where('id_desa', $request->id_desa))
            ->when($request->filled('kategori'), fn ($q) => $q->where('kategori_laporan', $request->kategori))
            ->when($request->filled('date_from'), fn ($q) => $q->whereDate('created_at', '>=', $request->date_from))
            ->when($request->filled('date_to'), fn ($q) => $q->whereDate('created_at', '<=', $request->date_to))
            ->when($request->get('sort') === 'terlama',
                fn ($q) => $q->reorder('created_at', 'asc'),
                fn ($q) => $q->orderBy('created_at', 'desc'));

        $laporanAktif = $queryAktif->paginate($perPage, ['*'], 'page_aktif')
            ->withQueryString();

        // ── Tab 2: Rekap hasil inspeksi IKL (selesai) – JOIN 4 tabel ──────
        $rekapIkl = $this->queryRekapIkl($request)->paginate($perPage, ['*'], 'page_rekap')
            ->withQueryString();

        // ── Summary cards ─────────────────────────────────────────────────
        $summary = $this->getSummary();

        // ── Daftar sanitarian aktif untuk dropdown modal jadwal ───────────
        $sanitarians = User::where('is_active', true)
            ->sanitarian()
            ->orderBy('nama_lengkap')
            ->get(['id_user', 'nama_lengkap', 'wilayah_kerja']);

        $desaList = Desa::orderBy('nama_desa')->get(['id_desa', 'nama_desa']);

        return view('reports.index', compact(
            'laporanAktif',
            'rekapIkl',
            'summary',
            'sanitarians',
            'desaList',
            'role'
        ));
    }

    // ─────────────────────────────────────────────────────────────────────────
    // ACTION: Jadwalkan laporan (insert jadwal + ubah status)
    // ─────────────────────────────────────────────────────────────────────────

    public function jadwalkan(Request $request, string $idLaporan)
    {
        $validated = $request->validate([
            'id_operator' => 'required|string|max:30|exists:app_users,id_user',
            'tanggal_kunjungan' => 'required|date|after_or_equal:today',
            'jam_mulai' => 'required|date_format:H:i',
            'jenis_kunjungan' => 'required|in:ikl_laporan_warga,ikl_rutin_rt',
        ]);

        $result = DB::transaction(function () use ($idLaporan, $validated): string {
            $laporan = LaporanWarga::query()->whereKey($idLaporan)->lockForUpdate()->firstOrFail();

            if (! in_array($laporan->status_laporan, ['menunggu', 'dikirim', 'dibaca', 'diterima'], true)) {
                return 'report_unavailable';
            }

            if (JadwalInspeksi::query()
                ->where('id_laporan', $laporan->id_laporan)
                ->where('status_kunjungan', 'terjadwal')
                ->exists()) {
                return 'already_scheduled';
            }

            $operator = User::query()
                ->sanitarian()
                ->where('is_active', true)
                ->whereKey($validated['id_operator'])
                ->lockForUpdate()
                ->first();

            if ($operator === null) {
                return 'inactive_operator';
            }

            if ($this->hasScheduleConflict($operator->id_user, $validated['tanggal_kunjungan'])) {
                return 'schedule_conflict';
            }

            $laporan->update(['status_laporan' => 'dijadwalkan']);

            JadwalInspeksi::create([
                'id_laporan' => $laporan->id_laporan,
                'id_operator' => $operator->id_user,
                'tanggal_kunjungan' => $validated['tanggal_kunjungan'],
                'jam_mulai' => $validated['jam_mulai'],
                'jenis_kunjungan' => $validated['jenis_kunjungan'],
                'status_kunjungan' => 'terjadwal',
            ]);

            return 'scheduled';
        });

        if ($result === 'inactive_operator') {
            return back()->withErrors(['id_operator' => 'Pilih akun petugas yang aktif.'])->withInput();
        }

        if ($result === 'schedule_conflict') {
            return back()->withErrors([
                'jam_mulai' => self::SCHEDULE_CONFLICT_MESSAGE,
            ])->withInput();
        }

        if ($result !== 'scheduled') {
            return back()->with('error', 'Laporan ini sudah dijadwalkan atau tidak bisa dijadwalkan.');
        }

        $laporan = LaporanWarga::query()->findOrFail($idLaporan);

        return back()->with('success', "Laporan #{$laporan->kode_tiket} berhasil dijadwalkan.");
    }

    // ─────────────────────────────────────────────────────────────────────────
    // ACTION: Tolak laporan
    // ─────────────────────────────────────────────────────────────────────────

    public function tolak(Request $request, string $idLaporan)
    {
        $validated = $request->validate([
            'alasan_penolakan' => 'required|string|min:5|max:500',
        ]);

        $result = DB::transaction(function () use ($idLaporan, $validated): string {
            $laporan = LaporanWarga::query()->whereKey($idLaporan)->lockForUpdate()->firstOrFail();

            if (! in_array($laporan->status_laporan, ['menunggu', 'dikirim', 'dibaca', 'diterima', 'diproses'], true)
                || JadwalInspeksi::query()
                    ->where('id_laporan', $laporan->id_laporan)
                    ->whereIn('status_kunjungan', ['terjadwal', 'dijadwalkan', 'diproses'])
                    ->exists()) {
                return 'unavailable';
            }

            $laporan->update([
                'status_laporan' => 'ditolak',
                'alasan_penolakan' => $validated['alasan_penolakan'],
            ]);

            return 'rejected';
        });

        if ($result !== 'rejected') {
            return back()->with('error', 'Laporan yang sudah diproses atau dijadwalkan tidak dapat ditolak.');
        }

        return back()->with('success', 'Laporan telah ditolak.');
    }

    // ─────────────────────────────────────────────────────────────────────────
    // ACTION: Reschedule / re-assign jadwal
    // ─────────────────────────────────────────────────────────────────────────

    public function reschedule(Request $request, string $idJadwal)
    {
        $validated = $request->validate([
            'id_operator' => 'required|string|max:30|exists:app_users,id_user',
            'tanggal_kunjungan' => 'required|date|after_or_equal:today',
            'jam_mulai' => 'required|date_format:H:i',
        ]);

        $result = DB::transaction(function () use ($validated, $idJadwal): string {
            $jadwal = JadwalInspeksi::query()
                ->where('status_kunjungan', 'terjadwal')
                ->whereKey($idJadwal)
                ->lockForUpdate()
                ->firstOrFail();
            $operator = User::query()
                ->sanitarian()
                ->where('is_active', true)
                ->whereKey($validated['id_operator'])
                ->lockForUpdate()
                ->first();

            if ($operator === null) {
                return 'inactive_operator';
            }

            if ($this->hasScheduleConflict(
                $operator->id_user,
                $validated['tanggal_kunjungan'],
                $jadwal->id_jadwal,
            )) {
                return 'schedule_conflict';
            }

            $jadwal->update([
                'id_operator' => $operator->id_user,
                'tanggal_kunjungan' => $validated['tanggal_kunjungan'],
                'jam_mulai' => $validated['jam_mulai'],
            ]);

            return 'updated';
        });

        if ($result === 'inactive_operator') {
            return back()->withErrors(['id_operator' => 'Pilih akun petugas yang aktif.'])->withInput();
        }

        if ($result === 'schedule_conflict') {
            return back()->withErrors([
                'jam_mulai' => self::SCHEDULE_CONFLICT_MESSAGE,
            ])->withInput();
        }

        return back()->with('success', 'Jadwal berhasil diperbarui.');
    }

    private function hasScheduleConflict(string $idOperator, string $tanggalKunjungan, ?string $exceptId = null): bool
    {
        return JadwalInspeksi::forOperatorOnDate($idOperator, $tanggalKunjungan, null, $exceptId)->exists();
    }

    // ─────────────────────────────────────────────────────────────────────────
    // EXPORT: Ekspor rekap IKL ke CSV
    // ─────────────────────────────────────────────────────────────────────────

    public function export(Request $request)
    {
        $data = $this->queryRekapIkl($request)->get();
        $filename = 'rekap_ikl_air_'.now()->format('Ymd_His').'.csv';
        $riskLabels = [
            'aman' => 'Risiko Rendah (Aman)',
            'risiko_sedang' => 'Risiko Sedang',
            'risiko_tinggi' => 'Risiko Tinggi',
            'risiko_amat_tinggi' => 'Risiko Amat Tinggi',
        ];
        $categoryLabels = [
            'air_masalah' => 'Masalah Air',
            'sanitasi_lingkungan' => 'Sanitasi Lingkungan',
        ];
        $facilityLabels = [
            'sumur_bor' => 'Sumur Bor',
            'sumur_terlindung' => 'Sumur Terlindung',
            'pdam' => 'PDAM',
            'mata_air' => 'Mata Air',
            'lainnya' => 'Lainnya',
        ];
        $inspectionLabels = [
            'sumur_gali' => 'Sumur Gali',
            'sumur_bor' => 'Sumur Bor',
            'sarang_nyamuk_dbd' => 'Sarang Nyamuk DBD',
            'jamban_limbah_stbm' => 'Jamban & Limbah (STBM)',
            'tumpukan_sampah' => 'Tumpukan Sampah',
        ];
        $formatLabel = static fn (?string $value, array $labels): ?string => $value === null
            ? null
            : ($labels[$value] ?? ucwords(str_replace('_', ' ', $value)));

        return CsvExport::streamDownload($filename, static function ($handle) use (
            $data,
            $riskLabels,
            $categoryLabels,
            $facilityLabels,
            $inspectionLabels,
            $formatLabel,
        ): void {
            CsvExport::writeRow($handle, [
                'Kode Tiket',
                'Nama Pelapor',
                'Desa',
                'RT/RW',
                'Kategori Laporan',
                'Tanggal Laporan',
                'Petugas Sanitarian',
                'Tanggal Kunjungan',
                'Jenis Sarana Air',
                'Kategori Inspeksi',
                'Jarak Sumber Pencemar (m)',
                'Dinding Retak',
                'Penutup Tidak Rapat',
                'Lantai Becek/Retak',
                'SPAL Tersumbat',
                'Air Keruh/Berbau',
                'Indikator 6',
                'Indikator 7',
                'Total Skor',
                'Kategori Risiko',
                'Rekomendasi Sanitarian',
            ]);

            foreach ($data as $row) {
                CsvExport::writeRow($handle, [
                    CsvExport::asText($row->kode_tiket),
                    $row->nama_pelapor,
                    $row->nama_desa ?? null,
                    $row->rt !== null || $row->rw !== null
                        ? 'RT '.($row->rt ?? '-').'/RW '.($row->rw ?? '-')
                        : null,
                    $formatLabel($row->kategori_laporan, $categoryLabels),
                    $row->created_at ? Carbon::parse($row->created_at)->format('d/m/Y H:i') : null,
                    $row->nama_petugas,
                    $row->tanggal_kunjungan ? Carbon::parse($row->tanggal_kunjungan)->format('d/m/Y') : null,
                    $formatLabel($row->jenis_sarana_air, $facilityLabels),
                    $formatLabel($row->kategori_ikl, $inspectionLabels),
                    $row->jarak_sumber_pencemar,
                    $row->p1_dinding_sumur_retak === null ? null : (bool) $row->p1_dinding_sumur_retak,
                    $row->p2_penutup_tidak_rapat === null ? null : (bool) $row->p2_penutup_tidak_rapat,
                    $row->p3_lantai_becek_retak === null ? null : (bool) $row->p3_lantai_becek_retak,
                    $row->p4_spal_tersumbat === null ? null : (bool) $row->p4_spal_tersumbat,
                    $row->p5_air_keruh_berbau === null ? null : (bool) $row->p5_air_keruh_berbau,
                    $row->p6_indikator_6 === null ? null : (bool) $row->p6_indikator_6,
                    $row->p7_indikator_7 === null ? null : (bool) $row->p7_indikator_7,
                    $row->total_skor_ya,
                    $formatLabel($row->kategori_risiko, $riskLabels),
                    $row->rekomendasi_sanitarian,
                ]);
            }
        });
    }

    // ─────────────────────────────────────────────────────────────────────────
    // PRIVATE: Query Rekap IKL (Tab 2) – JOIN 4 tabel
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Query Eloquent JOIN lengkap untuk Tab 2 (Rekap Hasil Inspeksi IKL Air).
     *
     * Mengambil data dari: trx_laporan_warga → trx_jadwal_inspeksi → app_users → trx_inspeksi_ikl
     * Hanya laporan berstatus 'selesai' dengan data inspeksi yang lengkap.
     */
    private function queryRekapIkl(Request $request)
    {
        if ($request->query('tab') === 'rekap' || $request->routeIs('reports.export')) {
            $request->validate([
                'q' => ['nullable', 'string', 'max:100', 'regex:/^[\pL\pN\s-]+$/u'],
            ], [
                'q.regex' => 'Pencarian hanya boleh berisi huruf, angka, spasi, dan tanda hubung (-).',
                'q.max' => 'Pencarian maksimal 100 karakter.',
            ]);
        }

        $query = DB::table('trx_laporan_warga as lw')
            ->join('trx_jadwal_inspeksi as ji', 'lw.id_laporan', '=', 'ji.id_laporan')
            ->join('app_users as u', 'ji.id_operator', '=', 'u.id_user')
            ->join('trx_inspeksi_ikl as ikl', 'ji.id_jadwal', '=', 'ikl.id_jadwal')
            ->leftJoin('ref_desa as d', 'lw.id_desa', '=', 'd.id_desa')
            ->where('lw.status_laporan', 'selesai')
            ->where('ji.status_kunjungan', 'selesai')
            ->select([
                'lw.id_laporan',
                'lw.kode_tiket',
                'lw.nama_pelapor',
                'lw.kategori_laporan',
                'lw.rt',
                'lw.rw',
                'lw.created_at',
                'd.nama_desa',
                'u.nama_lengkap as nama_petugas',
                'u.wilayah_kerja',
                'ji.tanggal_kunjungan',
                'ji.id_jadwal',
                'ikl.id_inspeksi',
                'ikl.jenis_sarana_air',
                'ikl.kategori_ikl',
                'ikl.jarak_sumber_pencemar',
                'ikl.p1_dinding_sumur_retak',
                'ikl.p2_penutup_tidak_rapat',
                'ikl.p3_lantai_becek_retak',
                'ikl.p4_spal_tersumbat',
                'ikl.p5_air_keruh_berbau',
                'ikl.p6_indikator_6',
                'ikl.p7_indikator_7',
                'ikl.detail_indikator',
                'ikl.foto_bukti',
                'ikl.total_skor_ya',
                'ikl.kategori_risiko',
                'ikl.rekomendasi_sanitarian',
                'ikl.tanggal_inspeksi',
            ])
            ->orderBy('ji.tanggal_kunjungan', 'desc');

        // Filter opsional dari request
        $riskFilter = $request->filled('risiko') ? $request->risiko : $request->kategori_risiko;
        if ($riskFilter) {
            $query->where('ikl.kategori_risiko', $riskFilter);
        }
        if ($request->filled('id_operator')) {
            $query->where('u.id_user', $request->id_operator);
        }
        $dateFrom = $request->filled('date_from') ? $request->date_from : $request->dari_tanggal;
        $dateTo = $request->filled('date_to') ? $request->date_to : $request->sampai_tanggal;
        if ($dateFrom) {
            $query->whereDate('ikl.tanggal_inspeksi', '>=', $dateFrom);
        }
        if ($dateTo) {
            $query->whereDate('ikl.tanggal_inspeksi', '<=', $dateTo);
        }
        if ($request->filled('q')) {
            $q = $request->q;
            $query->where(fn ($sub) => $sub
                ->where('lw.kode_tiket', 'like', "%{$q}%")
                ->orWhere('lw.nama_pelapor', 'like', "%{$q}%")
                ->orWhere('ikl.rekomendasi_sanitarian', 'like', "%{$q}%")
                ->orWhere('ikl.intervensi_fisik', 'like', "%{$q}%"));
        }
        if ($request->filled('id_desa')) {
            $query->where('lw.id_desa', $request->id_desa);
        }
        if ($request->filled('kategori_ikl')) {
            $query->where('ikl.kategori_ikl', $request->kategori_ikl);
        }
        if ($request->filled('intervensi')) {
            if ($request->intervensi === 'ada') {
                $query->whereNotNull('ikl.intervensi_fisik')->where('ikl.intervensi_fisik', '!=', '');
            } elseif ($request->intervensi === 'tidak') {
                $query->where(fn ($s) => $s->whereNull('ikl.intervensi_fisik')->orWhere('ikl.intervensi_fisik', ''));
            }
        }

        return $query;
    }

    // ─────────────────────────────────────────────────────────────────────────
    // PRIVATE: Summary counts
    // ─────────────────────────────────────────────────────────────────────────

    private function getSummary(): array
    {
        return [
            'menunggu' => LaporanWarga::whereIn('status_laporan', ['menunggu', 'dibaca'])->count(),
            'dijadwalkan' => LaporanWarga::where('status_laporan', 'dijadwalkan')->count(),
            'selesai' => LaporanWarga::where('status_laporan', 'selesai')->count(),
            'ditolak' => LaporanWarga::where('status_laporan', 'ditolak')->count(),
            'total' => LaporanWarga::count(),
        ];
    }

    // ─────────────────────────────────────────────────────────────────────────
    // LEGACY: Compat method untuk route lama reports.store & reports.status
    // ─────────────────────────────────────────────────────────────────────────

    /** @deprecated Gunakan jadwalkan() dan tolak(). */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'kategori_laporan' => ['required', 'string', 'max:100', Rule::in(['Masalah air', 'Jamban/Sanitasi', 'Lainnya', 'air_sumur_keruh_berbau', 'sarang_nyamuk_dbd', 'jamban_limbah_stbm', 'tumpukan_sampah', 'air_masalah', 'sanitasi_lingkungan'])],
            'deskripsi' => 'required|string|min:10',
            'id_desa' => 'required|string|max:30|exists:ref_desa,id_desa',
            'rt' => ['required', 'string', 'max:5'],
            'rw' => ['required', 'string', 'max:5'],
            'nik_pelapor' => ['nullable', 'string', 'max:16'],
            'foto_bukti' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        LaporanWarga::create([
            'kode_tiket' => LaporanWarga::generateKodeTiket(),
            'nama_pelapor' => session('user_name', 'Anonim'),
            'nik_pelapor' => null,
            'no_wa' => null,
            'id_desa' => $validated['id_desa'],
            'rt' => $request->rt ?? '00',
            'rw' => $request->rw ?? '00',
            'kategori_laporan' => $validated['kategori_laporan'],
            'deskripsi' => $validated['deskripsi'],
            'foto_bukti' => $request->hasFile('photo')
                ? $request->file('photo')->store('bukti_laporan', 'public')
                : null,
            'status_laporan' => 'menunggu',
        ]);

        return redirect()->route('reports.index')
            ->with('success', 'Laporan berhasil dikirim! Tim Kesling akan segera menindaklanjuti.');
    }

    /** @deprecated */
    public function updateStatus(Request $request, $id)
    {
        return redirect()->route('reports.index')
            ->with('info', 'Gunakan endpoint jadwalkan atau tolak untuk mengubah status laporan.');
    }

    public function analytics()
    {
        abort_unless(in_array(session('role'), ['admin', 'kepala_puskesmas']), 403);

        $summary = $this->getSummary();
        $rekapIkl = $this->queryRekapIkl(request())->get();

        // Distribusi kategori risiko untuk chart
        $distribusiRisiko = $rekapIkl->groupBy('kategori_risiko')
            ->map->count();

        return view('analytics.index', compact('summary', 'distribusiRisiko'));
    }
}
