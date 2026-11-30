<?php

namespace App\Http\Controllers;

use App\Models\Desa;
use App\Models\JadwalInspeksi;
use App\Models\LaporanWarga;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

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
    private const SCHEDULE_CONFLICT_MESSAGE = 'Petugas ini sudah memiliki jadwal pada tanggal dan jam tersebut. Silakan pilih tanggal dan jam lain atau petugas lain.';

    // ─────────────────────────────────────────────────────────────────────────
    // READ: Halaman utama (Tab 1 + Tab 2)
    // ─────────────────────────────────────────────────────────────────────────

    public function index(Request $request)
    {
        // Mengambil role user yang sedang login dari session (misal: 'admin' atau 'kepala_puskesmas')
        $role = session('role');

        // Daftar pilihan jumlah baris data per halaman yang diperbolehkan
        $pilihanPerPage = [20, 50, 80, 100];

        // Ambil angka 'per_page' dari URL (?per_page=50), kalau tidak ada pakai default 20
        $perPage = (int) $request->query('per_page', 20);

        // Cek keamanan: jika user memasukkan angka aneh di URL, paksa kembali ke 20
        if (! in_array($perPage, $pilihanPerPage)) {
            $perPage = 20;
        }

        // =========================================================================
        // TAB 1: LAPORAN MASUK (YANG MASIH AKTIF / BELUM SELESAI)
        // =========================================================================

        // Siapkan query ke tabel trx_laporan_warga + ambil relasi desa, petugas, dan inspeksi sekaligus (Eager Loading)
        $queryAktif = LaporanWarga::with(['desa', 'jadwal.operator', 'jadwal.inspeksiIkl']);

        // Cek apakah user mengirim filter status lewat parameter 'status' atau 'status_laporan'
        $statusFilter = $request->filled('status') ? $request->status : $request->status_laporan;

        // Jika user memilih status tertentu, filter berdasarkan status itu
        if ($statusFilter) {
            $queryAktif->where('status_laporan', $statusFilter);
        } else {
            // Jika tidak memilih status, tampilkan hanya laporan yang masih berjalan (aktif)
            $queryAktif->whereIn('status_laporan', ['menunggu', 'dibaca', 'diterima', 'dijadwalkan']);
        }

        // Jika kotak pencarian (q) diisi oleh user
        if ($request->filled('q')) {
            // Simpan kata kunci pencarian ke variabel
            $kataKunci = $request->q;

            // Bungkus pencarian OR di dalam tanda kurung (...) agar tidak merusak filter lain
            $queryAktif->where(function ($sub) use ($kataKunci) {
                // Cari yang mirip (LIKE) di kolom kode_tiket
                $sub->where('kode_tiket', 'like', "\%{$kataKunci}%")
                    // Atau di kolom nama_pelapor
                    ->orWhere('nama_pelapor', 'like', "%{$kataKunci}%")
                    // Atau di kolom no_wa
                    ->orWhere('no_wa', 'like', "%{$kataKunci}%")
                    // Atau di kolom deskripsi laporan
                    ->orWhere('deskripsi', 'like', "%{$kataKunci}%");
            });
        }

        // Jika filter desa dipilih, saring berdasarkan id_desa
        if ($request->filled('id_desa')) {
            $queryAktif->where('id_desa', $request->id_desa);
        }

        // Jika filter kategori laporan dipilih, saring berdasarkan kategori_laporan
        if ($request->filled('kategori')) {
            $queryAktif->where('kategori_laporan', $request->kategori);
        }

        // Jika filter tanggal mulai diisi, ambil data dari tanggal tersebut ke atas (>=)
        if ($request->filled('date_from')) {
            $queryAktif->whereDate('created_at', '>=', $request->date_from);
        }

        // Jika filter tanggal akhir diisi, ambil data sampai tanggal tersebut (<=)
        if ($request->filled('date_to')) {
            $queryAktif->whereDate('created_at', '<=', $request->date_to);
        }

        // Cek pilihan urutan data: jika pilih 'terlama', urutkan dari tanggal paling lama (asc)
        if ($request->get('sort') === 'terlama') {
            $queryAktif->orderBy('created_at', 'asc');
        } else {
            // Defaultnya urutkan dari laporan paling baru masuk (desc)
            $queryAktif->orderBy('created_at', 'desc');
        }

        // Jalankan query dan bagi per halaman. Nama parameternya 'page_aktif' agar tidak bentrok dengan Tab 2
        // withQueryString() menjaga agar filter di URL tidak hilang saat pindah halaman 2, 3, dst.
        $laporanAktif = $queryAktif->paginate($perPage, ['*'], 'page_aktif')->withQueryString();

        // =========================================================================
        // TAB 2: REKAP HASIL INSPEKSI IKL (YANG SUDAH SELESAI)
        // =========================================================================

        // Panggil fungsi queryRekapIkl() di bawah, lalu bagi per halaman dengan nama parameter 'page_rekap'
        $rekapIkl = $this->queryRekapIkl($request)
            ->paginate($perPage, ['*'], 'page_rekap')
            ->withQueryString();

        // =========================================================================
        // DATA PENDUKUNG (KARTU STATISTIK & DROPDOWN FILTER)
        // =========================================================================

        // Ambil angka total menunggu, dijadwalkan, selesai, ditolak untuk kartu statistik di atas halaman
        $summary = $this->getSummary();

        // Ambil daftar petugas sanitarian yang aktif dari tabel app_users untuk pilihan dropdown modal jadwal
        $sanitarians = User::where('is_active', true)
            ->sanitarian() // Scope khusus untuk menyaring user yang role-nya sanitarian
            ->orderBy('nama_lengkap') // Urutkan nama A-Z
            ->get(['id_user', 'nama_lengkap', 'wilayah_kerja']); // Ambil 3 kolom ini saja biar ringan

        // Ambil daftar semua desa urut A-Z untuk pilihan dropdown filter desa
        $desaList = Desa::orderBy('nama_desa')->get(['id_desa', 'nama_desa']);

        // Kirim semua variabel di atas ke file tampilan resources/views/reports/index.blade.php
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

        if ($this->hasScheduleConflict($validated['id_operator'], $validated['tanggal_kunjungan'], $validated['jam_mulai'])) {
            return back()->withErrors([
                'jam_mulai' => self::SCHEDULE_CONFLICT_MESSAGE,
            ])->withInput();
        }

        $laporan = LaporanWarga::findOrFail($idLaporan);

        // Pastikan laporan belum dijadwalkan sebelumnya
        if (! in_array($laporan->status_laporan, ['menunggu', 'dikirim', 'dibaca', 'diterima'], true)) {
            return back()->with('error', 'Laporan ini sudah dijadwalkan atau tidak bisa dijadwalkan.');
        }

        // ── Database transaction: ubah status + insert jadwal atomically ──
        DB::transaction(function () use ($laporan, $validated): void {
            $laporan->update(['status_laporan' => 'dijadwalkan']);

            JadwalInspeksi::create([
                'id_laporan' => $laporan->id_laporan,
                'id_operator' => $validated['id_operator'],
                'tanggal_kunjungan' => $validated['tanggal_kunjungan'],
                'jam_mulai' => $validated['jam_mulai'],
                'jenis_kunjungan' => $validated['jenis_kunjungan'],
                'status_kunjungan' => 'terjadwal',
            ]);
        });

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

        $laporan = LaporanWarga::findOrFail($idLaporan);

        $laporan->update([
            'status_laporan' => 'ditolak',
            'alasan_penolakan' => $validated['alasan_penolakan'],
        ]);

        return back()->with('success', "Laporan #{$laporan->kode_tiket} telah ditolak.");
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

        if ($this->hasScheduleConflict($validated['id_operator'], $validated['tanggal_kunjungan'], $validated['jam_mulai'], $idJadwal)) {
            return back()->withErrors([
                'jam_mulai' => self::SCHEDULE_CONFLICT_MESSAGE,
            ])->withInput();
        }

        $jadwal = JadwalInspeksi::where('status_kunjungan', 'terjadwal')
            ->findOrFail($idJadwal);

        $jadwal->update([
            'id_operator' => $validated['id_operator'],
            'tanggal_kunjungan' => $validated['tanggal_kunjungan'],
            'jam_mulai' => $validated['jam_mulai'],
        ]);

        return back()->with('success', 'Jadwal berhasil diperbarui.');
    }

    private function hasScheduleConflict(string $idOperator, string $tanggalKunjungan, string $jamMulai, ?string $exceptId = null): bool
    {
        return JadwalInspeksi::forOperatorOnDate($idOperator, $tanggalKunjungan, $jamMulai, $exceptId)->exists();
    }

    // ─────────────────────────────────────────────────────────────────────────
    // EXPORT: Ekspor rekap IKL ke CSV
    // ─────────────────────────────────────────────────────────────────────────

    public function export(Request $request)
    {
        $data = $this->queryRekapIkl($request)->get();

        $filename = 'rekap_ikl_air_'.now()->format('Ymd_His').'.csv';
        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        $callback = function () use ($data): void {
            $handle = fopen('php://output', 'w');

            // BOM untuk Excel agar terbaca UTF-8 dengan benar
            fprintf($handle, chr(0xEF).chr(0xBB).chr(0xBF));

            // Header baris
            fputcsv($handle, [
                'Kode Tiket',
                'Nama Pelapor',
                'Desa',
                'RT/RW',
                'Kategori Laporan',
                'Tanggal Laporan',
                'Petugas Sanitarian',
                'Tanggal Kunjungan',
                'Jenis Sarana Air',
                'Jarak Sumber Pencemar (m)',
                'Dinding Retak',
                'Penutup Tidak Rapat',
                'Lantai Becek/Retak',
                'SPAL Tersumbat',
                'Air Keruh/Berbau',
                'Total Skor',
                'Kategori Risiko',
                'Rekomendasi Sanitarian',
            ]);

            foreach ($data as $row) {
                fputcsv($handle, [
                    $row->kode_tiket,
                    $row->nama_pelapor,
                    $row->nama_desa,
                    "RT {$row->rt}/RW {$row->rw}",
                    $row->kategori_laporan,
                    $row->created_at,
                    $row->nama_petugas,
                    $row->tanggal_kunjungan,
                    $row->jenis_sarana_air,
                    $row->jarak_sumber_pencemar,
                    $row->p1_dinding_sumur_retak ? 'Ya' : 'Tidak',
                    $row->p2_penutup_tidak_rapat ? 'Ya' : 'Tidak',
                    $row->p3_lantai_becek_retak ? 'Ya' : 'Tidak',
                    $row->p4_spal_tersumbat ? 'Ya' : 'Tidak',
                    $row->p5_air_keruh_berbau ? 'Ya' : 'Tidak',
                    $row->total_skor_ya,
                    $row->kategori_risiko,
                    $row->rekomendasi_sanitarian,
                ]);
            }

            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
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
        // Mulai query dari tabel laporan warga (diberi nama panggilan/alias 'lw')
        $query = DB::table('trx_laporan_warga as lw')
            // Gabungkan (INNER JOIN) dengan tabel jadwal inspeksi ('ji') lewat id_laporan
            ->join('trx_jadwal_inspeksi as ji', 'lw.id_laporan', '=', 'ji.id_laporan')
            // Gabungkan dengan tabel user ('u') untuk mengambil nama petugas lewat id_operator
            ->join('app_users as u', 'ji.id_operator', '=', 'u.id_user')
            // Gabungkan dengan tabel hasil inspeksi IKL ('ikl') lewat id_jadwal
            ->join('trx_inspeksi_ikl as ikl', 'ji.id_jadwal', '=', 'ikl.id_jadwal')
            // Gabungkan (LEFT JOIN) dengan tabel desa ('d') agar data tetap muncul meski desa kosong
            ->leftJoin('ref_desa as d', 'lw.id_desa', '=', 'd.id_desa')
            // Syarat wajib 1: status laporan harus sudah 'selesai'
            ->where('lw.status_laporan', 'selesai')
            // Syarat wajib 2: status kunjungan petugas juga harus sudah 'selesai'
            ->where('ji.status_kunjungan', 'selesai')
            // Pilih kolom-kolom spesifik yang mau ditampilkan di tabel rekap dan file CSV
            ->select([
                'lw.id_laporan',                 // ID laporan
                'lw.kode_tiket',                 // Kode tiket laporan
                'lw.nama_pelapor',               // Nama warga pelapor
                'lw.kategori_laporan',           // Kategori masalah yang dilaporkan
                'lw.rt',                         // Nomor RT
                'lw.rw',                         // Nomor RW
                'lw.created_at',                 // Tanggal laporan dibuat
                'd.nama_desa',                   // Nama desa dari tabel ref_desa
                'u.nama_lengkap as nama_petugas', // Nama petugas (diubah aliasnya jadi nama_petugas)
                'u.wilayah_kerja',               // Wilayah kerja petugas
                'ji.tanggal_kunjungan',          // Tanggal petugas datang ke lokasi
                'ji.id_jadwal',                  // ID jadwal
                'ikl.id_inspeksi',               // ID hasil inspeksi
                'ikl.jenis_sarana_air',          // Jenis sarana air yang diperiksa
                'ikl.jarak_sumber_pencemar',     // Jarak sumber air ke pencemar (meter)
                'ikl.p1_dinding_sumur_retak',    // Indikator penilaian 1 (Ya/Tidak)
                'ikl.p2_penutup_tidak_rapat',    // Indikator penilaian 2 (Ya/Tidak)
                'ikl.p3_lantai_becek_retak',     // Indikator penilaian 3 (Ya/Tidak)
                'ikl.p4_spal_tersumbat',         // Indikator penilaian 4 (Ya/Tidak)
                'ikl.p5_air_keruh_berbau',       // Indikator penilaian 5 (Ya/Tidak)
                'ikl.total_skor_ya',             // Total skor dari indikator p1 sampai p5
                'ikl.kategori_risiko',           // Hasil risiko (Rendah / Sedang / Tinggi / Amat Tinggi)
                'ikl.rekomendasi_sanitarian',    // Saran perbaikan dari petugas
                'ikl.tanggal_inspeksi',          // Tanggal formulir inspeksi diisi
            ])
            // Urutkan berdasarkan tanggal kunjungan paling baru di atas
            ->orderBy('ji.tanggal_kunjungan', 'desc');

        // --- BAGIAN FILTER OPSIONAL UNTUK TAB REKAP ---

        // Cek filter risiko (bisa dari parameter 'risiko' atau 'kategori_risiko')
        $risiko = $request->filled('risiko') ? $request->risiko : $request->kategori_risiko;
        if ($risiko) {
            $query->where('ikl.kategori_risiko', $risiko);
        }

        // Jika filter petugas dipilih, saring berdasarkan id_user petugas
        if ($request->filled('id_operator')) {
            $query->where('u.id_user', $request->id_operator);
        }

        // Cek filter tanggal mulai inspeksi
        $dariTanggal = $request->filled('date_from') ? $request->date_from : $request->dari_tanggal;
        if ($dariTanggal) {
            $query->whereDate('ikl.tanggal_inspeksi', '>=', $dariTanggal);
        }

        // Cek filter tanggal akhir inspeksi
        $sampaiTanggal = $request->filled('date_to') ? $request->date_to : $request->sampai_tanggal;
        if ($sampaiTanggal) {
            $query->whereDate('ikl.tanggal_inspeksi', '<=', $sampaiTanggal);
        }

        // Jika kotak pencarian (q) diisi, cari di kode tiket, nama pelapor, rekomendasi, atau intervensi fisik
        if ($request->filled('q')) {
            $kataKunci = $request->q;
            $query->where(function ($sub) use ($kataKunci) {
                $sub->where('lw.kode_tiket', 'like', "\%{$kataKunci}%")
                    ->orWhere('lw.nama_pelapor', 'like', "%{$kataKunci}%")
                    ->orWhere('ikl.rekomendasi_sanitarian', 'like', "%{$kataKunci}%")
                    ->orWhere('ikl.intervensi_fisik', 'like', "%{$kataKunci}%");
            });
        }

        // Jika filter desa dipilih, saring berdasarkan id_desa
        if ($request->filled('id_desa')) {
            $query->where('lw.id_desa', $request->id_desa);
        }

        // Jika filter kategori IKL dipilih
        if ($request->filled('kategori_ikl')) {
            $query->where('ikl.kategori_ikl', $request->kategori_ikl);
        }

        // Jika filter intervensi dipilih: 'ada' berarti kolom intervensi_fisik tidak kosong
        if ($request->intervensi === 'ada') {
            $query->whereNotNull('ikl.intervensi_fisik')->where('ikl.intervensi_fisik', '!=', '');
            // Jika pilih 'tidak', berarti kolom intervensi_fisik bernilai NULL atau string kosong ''
        } elseif ($request->intervensi === 'tidak') {
            $query->where(function ($sub) {
                $sub->whereNull('ikl.intervensi_fisik')->orWhere('ikl.intervensi_fisik', '');
            });
        }

        // Kembalikan objek query-nya (belum dieksekusi dengan ->get() atau ->paginate())
        // Supaya bisa dipakai untuk ->paginate() di index(), dan ->get() di export() & analytics()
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
            'kategori_laporan' => 'required|string',
            'deskripsi' => 'required|string|min:10',
            'id_desa' => 'required|string|max:30|exists:ref_desa,id_desa',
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
