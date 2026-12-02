<?php

namespace App\Http\Controllers;

use App\Models\Desa;
use App\Models\JadwalInspeksi;
use App\Models\LaporanWarga;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Controller untuk halaman Kelola Jadwal (halaman terpisah).
 */
class ScheduleController extends Controller
{
    private const SCHEDULE_CONFLICT_MESSAGE = 'Petugas ini sudah memiliki jadwal pada tanggal tersebut. Silakan pilih tanggal lain atau petugas lain.';

    public function index(Request $request): View
    {
        $request->validate([
            'q' => ['nullable', 'string', 'max:100', 'regex:/^[\pL\pN\s-]+$/u'],
        ], [
            'q.regex' => 'Pencarian hanya boleh berisi huruf, angka, spasi, dan tanda hubung (-).',
            'q.max' => 'Pencarian maksimal 100 karakter.',
        ]);

        $role = session('role');
        $allowedPerPage = [20, 50, 80, 100];
        $requestedPerPage = (int) $request->query('per_page', 20);
        $perPage = in_array($requestedPerPage, $allowedPerPage, true) ? $requestedPerPage : 20;

        $statusFilter = $request->filled('status_kunjungan') ? $request->status_kunjungan : $request->status;
        $scheduleStatuses = ['terjadwal', 'dijadwalkan'];
        $query = JadwalInspeksi::with(['laporan.desa', 'operator'])
            ->whereIn('status_kunjungan', ['terjadwal', 'dijadwalkan'])
            ->orderBy('tanggal_kunjungan', 'asc');

        if (in_array($role, ['officer', 'petugas', 'sanitarian', 'staf_backup_kluster4'], true)) {
            $query->where('id_operator', session('user_id'));
        }

        // Search
        $query->when($request->filled('q'), fn ($q) => $q->where(fn ($sub) => $sub
            ->whereHas('laporan', fn ($l) => $l
                ->where('kode_tiket', 'like', "%{$request->q}%")
                ->orWhere('nama_pelapor', 'like', "%{$request->q}%"))
            ->orWhereHas('operator', fn ($u) => $u->where('nama_lengkap', 'like', "%{$request->q}%"))
            ->orWhere('catatan', 'like', "%{$request->q}%")));

        if (in_array($statusFilter, ['menunggu'], true)) {
            $query->whereRaw('1 = 0');
        } elseif (in_array($statusFilter, $scheduleStatuses, true)) {
            $query->whereIn('status_kunjungan', $scheduleStatuses);
        }

        // Petugas
        $query->when($request->filled('id_operator'), fn ($q) => $q->where('id_operator', $request->id_operator));

        // Quick period
        $query->when($request->filled('range'), function ($q) use ($request) {
            match ($request->range) {
                'today' => $q->whereDate('tanggal_kunjungan', today()),
                'this_week' => $q->whereBetween('tanggal_kunjungan', [now()->startOfWeek(), now()->endOfWeek()]),
                'this_month' => $q->whereMonth('tanggal_kunjungan', now()->month)->whereYear('tanggal_kunjungan', now()->year),
                default => null,
            };
        });

        // Filter tanggal tunggal lama (backward compat)
        $query->when($request->filled('tanggal') && ! $request->filled('date_from'),
            fn ($q) => $q->whereDate('tanggal_kunjungan', $request->tanggal));

        // Date range baru
        $query->when($request->filled('date_from'), fn ($q) => $q->whereDate('tanggal_kunjungan', '>=', $request->date_from));
        $query->when($request->filled('date_to'), fn ($q) => $q->whereDate('tanggal_kunjungan', '<=', $request->date_to));

        // Desa (via relasi laporan)
        $query->when($request->filled('id_desa'), fn ($q) => $q->whereHas('laporan', fn ($l) => $l->where('id_desa', $request->id_desa)));

        // Jenis kunjungan
        $query->when($request->filled('jenis'), fn ($q) => $q->where('jenis_kunjungan', $request->jenis));

        $waitingReportsQuery = LaporanWarga::query()
            ->with('desa')
            ->whereIn('status_laporan', ['menunggu', 'dikirim'])
            ->whereNotIn('id_laporan', JadwalInspeksi::query()
                ->select('id_laporan')
                ->whereNotNull('id_laporan')
                ->whereIn('status_kunjungan', $scheduleStatuses));

        if (! in_array($role, ['admin', 'kepala_puskesmas'], true) || in_array($statusFilter, $scheduleStatuses, true)) {
            $waitingReportsQuery->whereRaw('1 = 0');
        }

        if ($statusFilter === 'menunggu') {
            $query->whereRaw('1 = 0');
        } elseif (filled($statusFilter) && ! in_array($statusFilter, $scheduleStatuses, true)) {
            $query->whereRaw('1 = 0');
            $waitingReportsQuery->whereRaw('1 = 0');
        }

        $waitingReportsQuery
            ->when($request->filled('q'), fn ($reports) => $reports->where(fn ($search) => $search
                ->where('kode_tiket', 'like', "%{$request->q}%")
                ->orWhere('nama_pelapor', 'like', "%{$request->q}%")))
            ->when($request->filled('id_operator'), fn ($reports) => $reports->whereRaw('1 = 0'))
            ->when($request->filled('range'), function ($reports) use ($request): void {
                match ($request->range) {
                    'today' => $reports->whereDate('created_at', today()),
                    'this_week' => $reports->whereBetween('created_at', [now()->startOfWeek(), now()->endOfWeek()]),
                    'this_month' => $reports->whereMonth('created_at', now()->month)->whereYear('created_at', now()->year),
                    default => null,
                };
            })
            ->when($request->filled('tanggal') && ! $request->filled('date_from'),
                fn ($reports) => $reports->whereDate('created_at', $request->tanggal))
            ->when($request->filled('date_from'), fn ($reports) => $reports->whereDate('created_at', '>=', $request->date_from))
            ->when($request->filled('date_to'), fn ($reports) => $reports->whereDate('created_at', '<=', $request->date_to))
            ->when($request->filled('id_desa'), fn ($reports) => $reports->where('id_desa', $request->id_desa))
            ->when($request->filled('jenis') && $request->jenis !== 'ikl_laporan_warga', fn ($reports) => $reports->whereRaw('1 = 0'));

        $page = LengthAwarePaginator::resolveCurrentPage();
        $waitingCount = $waitingReportsQuery->count();
        $scheduleCount = $query->count();
        $offset = ($page - 1) * $perPage;
        $rows = collect();

        if ($offset < $waitingCount) {
            $waitingReports = $waitingReportsQuery
                ->latest('created_at')
                ->skip($offset)
                ->take($perPage)
                ->get();

            $rows = $rows->concat($waitingReports->map(fn (LaporanWarga $report): object => (object) [
                'type' => 'menunggu',
                'report' => $report,
                'schedule' => null,
            ]));

            $remaining = $perPage - $rows->count();
            if ($remaining > 0) {
                $rows = $rows->concat($query->skip(0)->take($remaining)->get()->map(fn (JadwalInspeksi $schedule): object => (object) [
                    'type' => 'terjadwal',
                    'report' => $schedule->laporan,
                    'schedule' => $schedule,
                ]));
            }
        } else {
            $rows = $query
                ->skip(max(0, $offset - $waitingCount))
                ->take($perPage)
                ->get()
                ->map(fn (JadwalInspeksi $schedule): object => (object) [
                    'type' => 'terjadwal',
                    'report' => $schedule->laporan,
                    'schedule' => $schedule,
                ]);
        }

        $schedules = new LengthAwarePaginator(
            $rows,
            $waitingCount + $scheduleCount,
            $perPage,
            $page,
            ['path' => LengthAwarePaginator::resolveCurrentPath(), 'query' => $request->query()],
        );

        $officers = User::where('is_active', true)
            ->sanitarian()
            ->orderBy('nama_lengkap')
            ->get(['id_user', 'nama_lengkap', 'wilayah_kerja']);

        $desaList = Desa::orderBy('nama_desa')->get(['id_desa', 'nama_desa']);

        $summary = [
            'terjadwal' => JadwalInspeksi::where('status_kunjungan', 'terjadwal')->count(),
            'menunggu' => LaporanWarga::whereIn('status_laporan', ['menunggu', 'dikirim'])->count(),
            'total' => JadwalInspeksi::whereIn('status_kunjungan', ['terjadwal', 'dijadwalkan'])->count(),
        ];

        return view('schedules.index', compact('schedules', 'officers', 'desaList', 'role', 'summary'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'id_operator' => 'required|string|max:30|exists:app_users,id_user',
            'tanggal_kunjungan' => 'required|date|after_or_equal:today',
            'jam_mulai' => 'required|date_format:H:i',
            'jenis_kunjungan' => 'required|in:ikl_laporan_warga,ikl_rutin_rt',
        ]);

        $result = DB::transaction(function () use ($validated): string {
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

            JadwalInspeksi::create([
                'id_laporan' => null,
                'id_operator' => $operator->id_user,
                'tanggal_kunjungan' => $validated['tanggal_kunjungan'],
                'jam_mulai' => $validated['jam_mulai'],
                'jenis_kunjungan' => $validated['jenis_kunjungan'],
                'status_kunjungan' => 'terjadwal',
            ]);

            return 'created';
        });

        if ($result === 'inactive_operator') {
            return back()->withErrors(['id_operator' => 'Pilih akun petugas yang aktif.'])->withInput();
        }

        if ($result === 'schedule_conflict') {
            return back()->withErrors([
                'jam_mulai' => self::SCHEDULE_CONFLICT_MESSAGE,
            ])->withInput();
        }

        return redirect()->route('schedules.index')
            ->with('success', 'Jadwal berhasil ditambahkan.');
    }

    public function assign(Request $request, string $id): RedirectResponse
    {
        $validated = $request->validate([
            'id_operator' => 'required|string|max:30|exists:app_users,id_user',
            'tanggal_kunjungan' => 'required|date|after_or_equal:today',
            'jam_mulai' => 'required|date_format:H:i',
        ]);

        $result = DB::transaction(function () use ($validated, $id): string {
            $jadwal = JadwalInspeksi::query()
                ->whereIn('status_kunjungan', ['terjadwal', 'dijadwalkan'])
                ->whereKey($id)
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

            if ($this->hasScheduleConflict($operator->id_user, $validated['tanggal_kunjungan'], $jadwal->id_jadwal)) {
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

        return redirect()->route('schedules.index')
            ->with('success', 'Jadwal berhasil diperbarui.');
    }

    public function updateHistory(Request $request, string $id): RedirectResponse
    {
        $jadwal = JadwalInspeksi::whereIn('status_kunjungan', ['selesai', 'batal'])
            ->findOrFail($id);

        $validated = $request->validate([
            'id_operator' => 'required|string|max:30|exists:app_users,id_user',
            'tanggal_kunjungan' => 'required|date',
            'jam_mulai' => 'required|date_format:H:i',
        ]);

        $operator = User::query()->sanitarian()->where('is_active', true)->whereKey($validated['id_operator'])->exists();
        if (! $operator) {
            return back()->withErrors(['id_operator' => 'Pilih akun petugas yang aktif.'])->withInput();
        }

        $jadwal->update($validated);

        return redirect()->route('schedules.index')
            ->with('success', 'Informasi riwayat jadwal berhasil diperbarui.');
    }

    public function destroy(string $id): RedirectResponse
    {
        $jadwal = JadwalInspeksi::with('inspeksiIkl')->findOrFail($id);

        if ($jadwal->status_kunjungan !== 'batal' || $jadwal->inspeksiIkl !== null) {
            return redirect()->route('schedules.index')
                ->with('error', 'Hanya jadwal batal tanpa hasil IKL yang dapat dihapus.');
        }

        $jadwal->delete();

        return redirect()->route('schedules.index')
            ->with('success', 'Riwayat jadwal batal berhasil dihapus.');
    }

    public function unavailableDates(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'id_operator' => ['required', 'string', 'max:30', 'exists:app_users,id_user'],
            'month' => ['required', 'date_format:Y-m'],
            'except_id' => ['nullable', 'string', 'max:30'],
        ]);
        $month = Carbon::parse($validated['month'].'-01');

        $dates = JadwalInspeksi::query()
            ->where('id_operator', $validated['id_operator'])
            ->whereIn('status_kunjungan', ['terjadwal', 'dijadwalkan', 'diproses'])
            ->whereBetween('tanggal_kunjungan', [
                $month->copy()->startOfMonth()->toDateString(),
                $month->copy()->endOfMonth()->toDateString(),
            ])
            ->when(
                filled($validated['except_id'] ?? null),
                fn ($query) => $query->where('id_jadwal', '!=', $validated['except_id']),
            )
            ->distinct()
            ->orderBy('tanggal_kunjungan')
            ->pluck('tanggal_kunjungan')
            ->map(static fn (string $date): string => Carbon::parse($date)->toDateString())
            ->values();

        return response()->json([
            'dates' => $dates,
        ]);
    }

    public function batal(string $id): RedirectResponse
    {
        DB::transaction(function () use ($id): void {
            $jadwal = JadwalInspeksi::query()
                ->with('laporan')
                ->where('status_kunjungan', 'terjadwal')
                ->whereKey($id)
                ->lockForUpdate()
                ->firstOrFail();

            $jadwal->update(['status_kunjungan' => 'batal']);
            $jadwal->laporan?->update(['status_laporan' => 'menunggu']);
        });

        return redirect()->route('schedules.index')
            ->with('success', 'Jadwal kunjungan dibatalkan. Laporan dikembalikan ke antrean.');
    }

    private function hasScheduleConflict(string $idOperator, string $tanggalKunjungan, ?string $exceptId = null): bool
    {
        return JadwalInspeksi::forOperatorOnDate($idOperator, $tanggalKunjungan, null, $exceptId)->exists();
    }
}
