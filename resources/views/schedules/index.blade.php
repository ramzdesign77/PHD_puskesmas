@extends('layouts.app')

@section('title', 'Kelola Jadwal Kunjungan')

@php
    $role = session('role');
    $isSanitarian = in_array($role, ['officer', 'petugas', 'sanitarian', 'staf_backup_kluster4'], true);
    $isAdmin      = in_array($role, ['admin', 'kepala_puskesmas']);
@endphp

@section('page-title',
    $isAdmin      ? 'Kelola Jadwal Kunjungan' :
    ($isSanitarian ? 'Jadwal Saya'             : 'Jadwal Kunjungan')
)
@section('page-subtitle',
    $isAdmin      ? 'Manajemen kalender kerja, re-assign petugas, dan agenda IKL Rutin RT' :
    ($isSanitarian ? 'Daftar jadwal kunjungan lapangan yang ditetapkan Admin'              :
                     'Ajukan permintaan kunjungan petugas Kesling ke lokasi Anda')
)

@section('content')
<div class="space-y-6 fade-in">

    {{-- â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â• --}}
    {{-- SUMMARY STATS (Admin & Sanitarian)                           --}}
    {{-- â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â• --}}
    @if($isAdmin || $isSanitarian)
    <div class="grid grid-cols-2 lg:grid-cols-3 gap-4">
        @foreach([
            ['label' => 'Jadwal Aktif', 'value' => $summary['total'],   'bg' => 'bg-slate-50',  'text' => 'text-slate-600',  'icon' => 'fa-calendar-alt', 'accent' => 'bg-slate-500'],
            ['label' => 'Terjadwal',  'value' => $summary['terjadwal'], 'bg' => 'bg-blue-50',   'text' => 'text-blue-600',   'icon' => 'fa-clock',        'accent' => 'bg-blue-500'],
            ['label' => 'Laporan Masuk', 'value' => $summary['menunggu'], 'bg' => 'bg-amber-50', 'text' => 'text-amber-600', 'icon' => 'fa-inbox', 'accent' => 'bg-amber-500'],
        ] as $s)
        <div class="card relative overflow-hidden p-5">
            <div class="absolute inset-x-0 top-0 h-1 {{ $s['accent'] }}"></div>
            <div class="flex items-center gap-3">
                <div class="w-11 h-11 {{ $s['bg'] }} rounded-xl flex items-center justify-center shrink-0">
                    <i class="fas {{ $s['icon'] }} {{ $s['text'] }} text-lg"></i>
                </div>
                <div>
                    <p class="text-2xl font-bold text-gray-800">{{ $s['value'] }}</p>
                    <p class="text-xs text-gray-400 font-medium">{{ $s['label'] }}</p>
                </div>
            </div>
        </div>
        @endforeach
    </div>
    @endif

    <div class="rounded-xl border border-blue-100 bg-blue-50 px-4 py-3 text-sm text-blue-800">
        Jadwal yang telah selesai diperiksa petugas di lapangan otomatis dipindahkan ke menu Rekap Hasil Inspeksi.
    </div>

    {{-- â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â• --}}
    {{-- ADMIN: TAMBAH JADWAL IKL RUTIN RT                           --}}
    {{-- â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â• --}}
    @if($isAdmin)
    <div class="card relative z-30 !overflow-visible p-5"
        x-data="{ open: false }">
        <button type="button" @click="open = !open; if (open) $refs.scheduleForm.reset()"
            class="flex w-full cursor-pointer items-center justify-between text-left">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 bg-indigo-50 rounded-xl flex items-center justify-center">
                    <i class="fas fa-plus text-indigo-500 text-sm"></i>
                </div>
                <div>
                    <h3 class="font-bold text-gray-800 text-sm">Tambah Jadwal IKL Rutin RT</h3>
                    <p class="text-xs text-gray-400">Buat agenda kunjungan rutin tanpa laporan warga</p>
                </div>
            </div>
            <i class="fas fa-chevron-down text-gray-400 text-sm transition-transform" :class="open ? 'rotate-180' : ''"></i>
        </button>

        <div x-show="open" x-transition class="mt-4 pt-4 border-t border-gray-100">
            <form x-ref="scheduleForm" method="POST" action="{{ route('schedules.store') }}"
                class="flex flex-wrap gap-3 items-end">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Petugas Sanitarian <span class="text-red-500">*</span></label>
                    <select name="id_operator" required class="text-sm border border-gray-200 rounded-xl px-3 py-2.5 focus:outline-none focus:ring-2 focus:ring-indigo-300 min-w-48">
                        <option value="" disabled selected>Pilih Petugas</option>
                        @foreach($officers as $officer)
                        <option value="{{ $officer->id_user }}">
                            {{ $officer->nama_lengkap }}{{ $officer->wilayah_kerja ? '' . $officer->wilayah_kerja : '' }}
                        </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Tanggal Kunjungan <span class="text-red-500">*</span></label>
                    @include('schedules._date-picker')
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Jam Mulai <span class="text-red-500">*</span></label>
                    <input type="time" name="jam_mulai" required
                        class="text-sm rounded-xl px-3 py-2.5 focus:outline-none focus:ring-2 focus:ring-indigo-300 w-24 @error('jam_mulai') border border-red-500 @else border border-gray-200 @enderror">
                    @error('jam_mulai') <p class="text-red-500 text-xs mt-1 max-w-xs">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Jenis</label>
                    <select name="jenis_kunjungan" class="text-sm border border-gray-200 rounded-xl px-3 py-2.5 focus:outline-none focus:ring-2 focus:ring-indigo-300">
                        <option value="ikl_rutin_rt">IKL Rutin RT</option>
                        <option value="ikl_laporan_warga">IKL Laporan Warga</option>
                    </select>
                </div>
                <button type="submit" class="btn-primary btn-sm cursor-pointer">
                    <i class="fas fa-plus"></i> Tambah Jadwal
                </button>
            </form>
        </div>
    </div>
    @endif

    {{-- â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â• --}}
    {{-- DAFTAR JADWAL                                                --}}
    {{-- â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â• --}}
    <div class="card relative z-0 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            {{-- Filter --}}
            @php
                $hasAdvancedSched = collect(['id_desa', 'jenis', 'date_from', 'date_to'])
                    ->contains(fn ($filter) => filled(request($filter)));
                $hasAnySched = collect(['q', 'status_kunjungan', 'status', 'id_operator', 'range', 'tanggal', 'id_desa', 'jenis', 'date_from', 'date_to'])
                    ->contains(fn ($filter) => filled(request($filter)));
            @endphp
           <form method="GET" action="{{ route('schedules.index') }}" id="filter-form-sched" class="mb-5 w-full">
    <input type="hidden" name="per_page" value="{{ request('per_page', 20) }}">
    <div class="w-full rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
        <div class="flex flex-col gap-2.5 sm:flex-row sm:items-center">
            <div class="relative min-w-0 flex-1">
                <input type="text" name="q" value="{{ request('q') }}"
                    placeholder="Cari kode tiket, pelapor, petugas..."
                    maxlength="100" data-search-safe
                    title="Gunakan huruf, angka, spasi, dan tanda hubung (-) saja"
                    class="w-full min-w-0 rounded-xl border border-slate-200 bg-slate-50 py-2 pl-9 pr-9 text-sm outline-none transition focus:border-blue-400 focus:bg-white focus:ring-2 focus:ring-blue-500/20">
                <span class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none">
                    <i class="fas fa-search text-xs"></i>
                </span>
                @if(request('q'))
                    <button type="button" data-clear-search aria-label="Hapus pencarian"
                        class="absolute right-2 top-1/2 -translate-y-1/2 cursor-pointer text-slate-400 hover:text-slate-600 text-lg leading-none">&times;</button>
                @endif
            </div>
            <div class="flex shrink-0 flex-wrap items-center gap-2">
                <button type="button" data-toggle-advanced-filter="sched"
                    class="inline-flex cursor-pointer items-center gap-1.5 whitespace-nowrap rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-semibold text-slate-600 transition hover:bg-slate-100">
                    <i class="fas fa-sliders text-[11px]"></i> Filter Lanjutan
                    @if($hasAdvancedSched)<span class="rounded-full bg-blue-100 px-1.5 text-blue-700">{{ collect(['id_desa', 'jenis', 'date_from', 'date_to'])->filter(fn ($filter) => filled(request($filter)))->count() }}</span>@endif
                </button>
                <button type="submit" class="cursor-pointer rounded-xl bg-blue-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-blue-700">Terapkan</button>
                @if($hasAnySched)
                    <a href="{{ route('schedules.index') }}" class="rounded-xl border border-slate-200 px-3.5 py-2 text-xs font-medium text-slate-600 hover:bg-slate-50">Reset</a>
                @endif
            </div>
        </div>

        <div class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
            <select name="status_kunjungan" class="w-full truncate rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2 text-sm focus:bg-white focus:ring-2 focus:ring-blue-500/20">
                <option value="">Semua Status</option>
                <option value="menunggu" {{ (request()->filled('status_kunjungan') ? request('status_kunjungan') : request('status')) === 'menunggu' ? 'selected' : '' }}>Menunggu</option>
                <option value="terjadwal" {{ in_array(request()->filled('status_kunjungan') ? request('status_kunjungan') : request('status'), ['terjadwal', 'dijadwalkan'], true) ? 'selected' : '' }}>Terjadwal</option>
            </select>
            @if($isAdmin)
                <select name="id_operator" class="w-full truncate rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2 text-sm focus:bg-white focus:ring-2 focus:ring-blue-500/20">
                    <option value="">Semua Petugas</option>
                    @foreach($officers as $officer)
                        <option value="{{ $officer->id_user }}" {{ request('id_operator') == $officer->id_user ? 'selected' : '' }}>{{ $officer->nama_lengkap }}</option>
                    @endforeach
                </select>
            @endif
            <select name="range" class="w-full truncate rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2 text-sm focus:bg-white focus:ring-2 focus:ring-blue-500/20">
                <option value="">Semua Tanggal</option>
                <option value="today"      {{ request('range') === 'today'      ? 'selected' : '' }}>Hari Ini</option>
                <option value="this_week"  {{ request('range') === 'this_week'  ? 'selected' : '' }}>Minggu Ini</option>
                <option value="this_month" {{ request('range') === 'this_month' ? 'selected' : '' }}>Bulan Ini</option>
            </select>
        </div>

        {{-- Filter Lanjutan --}}
        <div id="advanced-panel-sched" class="{{ $hasAdvancedSched ? 'block' : 'hidden' }} mt-3 pt-3 border-t border-slate-100">
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <div>
                    <label class="text-xs font-medium text-slate-600 mb-1 block">Desa</label>
                    <select name="id_desa" class="w-full text-sm bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 focus:bg-white focus:ring-2 focus:ring-blue-500/20 outline-none">
                        <option value="">Semua Desa</option>
                        @foreach($desaList as $desa)
                            <option value="{{ $desa->id_desa }}" {{ request('id_desa') == $desa->id_desa ? 'selected' : '' }}>{{ $desa->nama_desa }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="text-xs font-medium text-slate-600 mb-1 block">Jenis Kunjungan</label>
                    <select name="jenis" class="w-full text-sm bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 focus:bg-white focus:ring-2 focus:ring-blue-500/20 outline-none">
                        <option value="">Semua Jenis</option>
                        <option value="ikl_laporan_warga" {{ request('jenis') === 'ikl_laporan_warga' ? 'selected' : '' }}>IKL Laporan Warga</option>
                        <option value="ikl_rutin_rt"      {{ request('jenis') === 'ikl_rutin_rt'      ? 'selected' : '' }}>IKL Rutin RT</option>
                    </select>
                </div>
                <div>
                    <label class="text-xs font-medium text-slate-600 mb-1 block">Dari Tanggal</label>
                    <input type="date" name="date_from" value="{{ request('date_from') }}"
                        class="w-full text-sm bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 focus:bg-white focus:ring-2 focus:ring-blue-500/20 outline-none">
                </div>
                <div>
                    <label class="text-xs font-medium text-slate-600 mb-1 block">Sampai Tanggal</label>
                    <input type="date" name="date_to" value="{{ request('date_to') }}"
                        class="w-full text-sm bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 focus:bg-white focus:ring-2 focus:ring-blue-500/20 outline-none">
                </div>
            </div>
        </div>

        <div class="mt-3 flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 pt-3">
            <div class="flex flex-wrap items-center gap-1.5 text-xs">
                @if($hasAnySched)
                    <span class="font-medium text-slate-500">Filter aktif:</span>
                    @foreach(['q' => 'Pencarian', 'status_kunjungan' => 'Status', 'status' => 'Status', 'id_operator' => 'Petugas', 'range' => 'Periode', 'tanggal' => 'Tanggal', 'id_desa' => 'Desa', 'jenis' => 'Jenis', 'date_from' => 'Dari', 'date_to' => 'Sampai'] as $filterKey => $filterLabel)
                        @if(filled(request($filterKey)))
                            <a href="{{ request()->fullUrlWithQuery([$filterKey => null, 'status' => $filterKey === 'status_kunjungan' ? null : request('status'), 'page' => null]) }}" class="inline-flex max-w-full items-center gap-1 rounded-full border border-blue-200 bg-blue-50 px-2.5 py-1 font-medium text-blue-700">
                                <span class="truncate">{{ $filterLabel }}: {{ $filterKey === 'id_operator' ? ($officers->firstWhere('id_user', request($filterKey))?->nama_lengkap ?? request($filterKey)) : request($filterKey) }}</span><span aria-hidden="true">&times;</span>
                            </a>
                        @endif
                    @endforeach
                @else
                    <span class="text-xs text-slate-400">Tidak ada filter aktif</span>
                @endif
            </div>
            <span class="text-xs font-medium text-slate-500">Ditemukan {{ $schedules->total() }} data</span>
        </div>
    </div>
</form>
        </div>

        <div class="overflow-x-auto">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Jenis Kunjungan</th>
                        <th>Laporan Warga</th>
                        <th>Petugas</th>
                        <th>Status</th>
                        <th class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($schedules as $row)
                    @php
                        $isPendingReport = $row->type === 'menunggu';
                        $jadwal = $row->schedule;
                        $laporan = $row->report;
                        $statusMap = [
                            'terjadwal' => ['badge-assigned', 'Terjadwal'],
                            'menunggu' => ['badge-pending', 'Menunggu'],
                        ];
                        $status = $isPendingReport ? 'menunggu' : $jadwal->status_kunjungan;
                        [$badgeClass, $statusLabel] = $statusMap[$status] ?? ['badge-pending', $status];
                    @endphp
                    <tr>
                        {{-- Tanggal --}}
                        <td>
                            @if($isPendingReport)
                                <p class="text-sm font-medium text-gray-400">Belum dijadwalkan</p>
                                <p class="mt-0.5 text-xs text-gray-400">Masuk {{ $laporan->created_at?->format('d M Y') ?? '-' }}</p>
                            @else
                                <p class="font-semibold text-gray-800 text-sm">
                                    {{ $jadwal->tanggal_kunjungan?->format('d M Y') ?? '-' }}
                                </p>
                                <p class="text-xs text-gray-400 font-medium mt-0.5">
                                    {{ $jadwal->tanggal_kunjungan?->locale('id')->isoFormat('dddd') }}
                                    @if($jadwal->jam_mulai)
                                        &bull; <span class="text-blue-500">{{ \Carbon\Carbon::parse($jadwal->jam_mulai)->format('H:i') }}</span>
                                    @endif
                                </p>
                            @endif
                        </td>

                        {{-- Jenis --}}
                        <td>
                            @if(!$isPendingReport && $jadwal->jenis_kunjungan === 'ikl_rutin_rt')
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 bg-indigo-50 text-indigo-600 rounded-lg text-xs font-semibold border border-indigo-100">
                                    <i class="fas fa-map-pin text-[10px]"></i> IKL Rutin RT
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 bg-blue-50 text-blue-600 rounded-lg text-xs font-semibold border border-blue-100">
                                    <i class="fas fa-file-alt text-[10px]"></i> IKL Laporan
                                </span>
                            @endif
                        </td>

                        {{-- Laporan Warga --}}
                        <td>
                            @if($laporan)
                                <p class="text-xs font-mono font-bold text-gray-500 bg-gray-100 px-2 py-0.5 rounded inline-block">
                                    {{ $laporan->kode_tiket }}
                                </p>
                                <p class="text-sm text-gray-700 mt-0.5">{{ $laporan->nama_pelapor }}</p>
                                <p class="text-xs text-gray-400">{{ $laporan->desa?->nama_desa }}</p>
                            @else
                                <span class="text-xs text-gray-400 italic">IKL Rutin (tanpa laporan)</span>
                            @endif
                        </td>

                        {{-- Petugas --}}
                        <td>
                            @if($isPendingReport)
                                <span class="text-xs text-gray-400">Belum ditugaskan</span>
                            @elseif($jadwal->operator)
                                <div class="flex items-center gap-2">
                                    <div class="w-8 h-8 medical-gradient rounded-lg flex items-center justify-center text-white text-xs font-bold shrink-0">
                                        {{ strtoupper(substr($jadwal->operator->nama_lengkap, 0, 1)) }}
                                    </div>
                                    <div class="min-w-0">
                                        <p class="text-sm font-medium text-gray-700 truncate">{{ $jadwal->operator->nama_lengkap }}</p>
                                        <p class="text-xs text-gray-400">{{ $jadwal->operator->wilayah_kerja }}</p>
                                    </div>
                                </div>
                            @else
                                <span class="text-xs text-gray-400">Belum ditugaskan</span>
                            @endif
                        </td>

                        {{-- Status --}}
                        <td>
                            <span class="badge {{ $badgeClass }}">{{ $statusLabel }}</span>
                        </td>

                        {{-- Aksi --}}
                        <td class="text-center">
                            <div class="flex items-center justify-center gap-1.5 flex-wrap">

                                @if($isAdmin)
                                    @if($isPendingReport)
                                    <button type="button" data-action="preview-report" data-ticket="{{ $laporan->kode_tiket }}" data-reporter="{{ $laporan->nama_pelapor }}" data-village="{{ $laporan->desa?->nama_desa ?? '-' }}" data-category="{{ $laporan->kategori_label }}" data-description="{{ $laporan->deskripsi }}" data-photo="{{ $laporan->foto_bukti_url ?? '' }}" class="btn-secondary btn-sm cursor-pointer text-gray-600" title="Lihat Detail Laporan" aria-label="Lihat detail laporan">
                                        <i class="fas fa-eye pointer-events-none"></i>
                                    </button>
                                    <button type="button"
                                        class="inline-flex h-10 w-14 cursor-pointer items-center justify-center rounded-full border border-slate-200 bg-slate-50 text-blue-800 transition hover:border-blue-200 hover:bg-blue-50 focus:outline-none focus:ring-2 focus:ring-blue-500/30"
                                        data-action="schedule-report"
                                        data-url="{{ route('reports.jadwalkan', $laporan->id_laporan) }}"
                                        data-report-id="{{ $laporan->id_laporan }}"
                                        data-ticket="{{ $laporan->kode_tiket }}"
                                        data-reporter="{{ $laporan->nama_pelapor }}"
                                        data-village="{{ $laporan->desa?->nama_desa ?? '-' }}"
                                        title="Jadwalkan Petugas"
                                        aria-label="Jadwalkan petugas untuk laporan {{ $laporan->kode_tiket }}">
                                        <i class="fas fa-calendar-plus pointer-events-none"></i>
                                    </button>
                                    <button type="button" data-action="reject-report" data-url="{{ route('admin.laporan.tolak', $laporan->id_laporan) }}" data-ticket="{{ $laporan->kode_tiket }}" data-reporter="{{ $laporan->nama_pelapor }}" class="btn-secondary btn-sm cursor-pointer text-red-600" title="Tolak Laporan" aria-label="Tolak laporan">
                                        <i class="fas fa-times pointer-events-none"></i>
                                    </button>
                                    @elseif(in_array($jadwal->status_kunjungan, ['terjadwal', 'dijadwalkan'], true))
                                    <button type="button"
                                        data-action="edit-schedule"
                                        data-schedule-id="{{ $jadwal->id_jadwal }}"
                                        data-operator-id="{{ $jadwal->id_operator }}"
                                        data-date="{{ $jadwal->tanggal_kunjungan?->format('Y-m-d') }}"
                                        data-time="{{ $jadwal->jam_mulai ? \Carbon\Carbon::parse($jadwal->jam_mulai)->format('H:i') : '' }}"
                                        data-update-template="{{ route('schedules.assign.update', ['id' => '__ID__']) }}"
                                        class="btn-secondary btn-sm cursor-pointer text-blue-600" title="Re-assign Petugas" aria-label="Ubah jadwal atau petugas">
                                        <i class="fas fa-user-edit pointer-events-none"></i>
                                    </button>

                                    {{-- Batalkan --}}
                                    <button type="button" data-action="cancel-schedule" data-url="{{ route('schedules.batal', $jadwal->id_jadwal) }}" class="btn-secondary btn-sm cursor-pointer text-red-600" title="Batalkan Jadwal" aria-label="Batalkan jadwal">
                                        <i class="fas fa-ban pointer-events-none"></i>
                                    </button>
                                    @endif
                                @endif

                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="text-center py-12">
                            <div class="flex flex-col items-center gap-3">
                                <div class="w-16 h-16 bg-gray-100 rounded-2xl flex items-center justify-center">
                                    <i class="fas fa-calendar-times text-2xl text-gray-300"></i>
                                </div>
                                <p class="text-gray-400 font-medium">Belum ada laporan masuk atau jadwal kunjungan aktif</p>
                                <p class="text-xs text-gray-300">Laporan akan muncul di sini sebelum dijadwalkan</p>
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="flex flex-col gap-3 border-t border-gray-100 px-4 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
            @include('partials.pagination-circles', ['paginator' => $schedules, 'showPerPage' => true])
        </div>
    </div>

</div>


{{-- â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â• --}}
{{-- MODAL: JADWALKAN LAPORAN MASUK            --}}
{{-- â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â• --}}
@if($isAdmin)
<div id="modal-preview-report" data-modal-backdrop aria-hidden="true" class="fixed inset-0 z-50 hidden items-center justify-center overflow-y-auto bg-gray-900/50 p-4 backdrop-blur-sm" role="dialog" aria-modal="true" aria-labelledby="previewReportTitle">
    <div class="my-auto max-h-[90vh] w-full max-w-lg overflow-y-auto rounded-2xl bg-white p-6 shadow-xl">
        <div class="mb-4 flex items-center justify-between border-b border-gray-100 pb-3">
            <h3 id="previewReportTitle" class="flex items-center gap-2 font-bold text-gray-800">
                <i class="fas fa-file-alt text-blue-600"></i>
                Detail Laporan <span id="previewReportTicket" class="font-mono text-sm text-blue-600"></span>
            </h3>
            <button type="button" data-modal-close aria-label="Tutup" class="cursor-pointer text-xl text-gray-400 hover:text-gray-600">&times;</button>
        </div>
        <div class="space-y-3 text-sm">
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div class="rounded-xl border border-gray-100 bg-gray-50 p-3">
                    <p class="text-xs font-medium text-gray-400">Pelapor</p>
                    <p id="previewReportReporter" class="mt-0.5 font-semibold text-gray-700"></p>
                </div>
                <div class="rounded-xl border border-gray-100 bg-gray-50 p-3">
                    <p class="text-xs font-medium text-gray-400">Kategori</p>
                    <p id="previewReportCategory" class="mt-0.5 font-semibold text-gray-700"></p>
                </div>
            </div>
            <div class="rounded-xl border border-gray-100 bg-gray-50 p-3">
                <p class="text-xs font-medium text-gray-400">Desa</p>
                <p id="previewReportVillage" class="mt-0.5 font-semibold text-gray-700"></p>
            </div>
            <div class="rounded-xl border border-gray-100 bg-gray-50 p-3">
                <p class="mb-1 text-xs font-medium text-gray-400">Deskripsi Masalah</p>
                <p id="previewReportDescription" class="whitespace-pre-line text-xs leading-relaxed text-gray-600"></p>
            </div>
            <div>
                <p class="mb-2 text-xs font-medium text-gray-400">Foto Bukti</p>
                <img id="previewReportPhoto" src="" alt="Foto Bukti" class="hidden max-h-48 rounded-xl border border-gray-200 object-contain">
                <p id="previewReportPhotoEmpty" class="hidden rounded-xl border border-gray-100 bg-gray-50 p-4 text-center text-xs text-gray-400">Tidak ada foto bukti.</p>
            </div>
        </div>
        <div class="mt-4 flex justify-end">
            <button type="button" data-modal-close class="btn-secondary btn-sm cursor-pointer">Tutup</button>
        </div>
    </div>
</div>

<div id="modal-schedule-report" data-modal-backdrop aria-hidden="true" class="fixed inset-0 z-50 hidden items-center justify-center overflow-y-auto bg-gray-900/50 p-4 backdrop-blur-sm" role="dialog" aria-modal="true" aria-labelledby="scheduleReportModalTitle">
    <div class="my-auto w-full max-w-md rounded-2xl bg-white p-6 shadow-xl">
        <div class="mb-4 flex items-center justify-between border-b border-gray-100 pb-3">
            <h3 id="scheduleReportModalTitle" class="flex items-center gap-2 font-bold text-gray-800">
                <i class="fas fa-calendar-plus text-blue-600"></i> Jadwalkan Kunjungan
            </h3>
            <button type="button" data-modal-close aria-label="Tutup" class="cursor-pointer text-xl text-gray-400 hover:text-gray-600">&times;</button>
        </div>
        <p class="mb-4 text-xs text-gray-500">Laporan: <span id="scheduleReportTicket" class="font-mono font-bold text-gray-700"></span></p>
        <form id="scheduleReportForm" method="POST" action="" class="space-y-4">
            @csrf
            <input type="hidden" name="jenis_kunjungan" value="ikl_laporan_warga">
            <div>
                <label for="schedule_report_operator" class="mb-1 block text-xs font-semibold text-gray-600">Petugas Sanitarian <span class="text-red-500">*</span></label>
                <select id="schedule_report_operator" name="id_operator" required class="w-full rounded-xl border border-gray-200 px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-300">
                    <option value="" disabled selected>— Pilih Petugas —</option>
                    @foreach($officers as $officer)
                        <option value="{{ $officer->id_user }}">{{ $officer->nama_lengkap }}{{ $officer->wilayah_kerja ? ' — ' . $officer->wilayah_kerja : '' }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="schedule_report_date" class="mb-1 block text-xs font-semibold text-gray-600">Tanggal Kunjungan <span class="text-red-500">*</span></label>
                <input id="schedule_report_date" type="date" name="tanggal_kunjungan" min="{{ today()->toDateString() }}" required class="w-full rounded-xl border border-gray-200 px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-300">
            </div>
            <div>
                <label for="schedule_report_time" class="mb-1 block text-xs font-semibold text-gray-600">Jam Mulai <span class="text-red-500">*</span></label>
                <input id="schedule_report_time" type="time" name="jam_mulai" required class="w-full rounded-xl border border-gray-200 px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-300">
                @error('jam_mulai') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" data-modal-close class="btn-secondary btn-sm cursor-pointer">Batal</button>
                <button type="submit" class="btn-primary btn-sm cursor-pointer"><i class="fas fa-calendar-check"></i> Jadwalkan</button>
            </div>
        </form>
    </div>
</div>

<div id="modal-reject-report" data-modal-backdrop aria-hidden="true" class="fixed inset-0 z-50 hidden items-center justify-center bg-gray-900/50 p-4 backdrop-blur-sm" role="dialog" aria-modal="true" aria-labelledby="rejectReportTitle">
    <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl">
        <div class="mb-4 flex items-center justify-between border-b border-gray-100 pb-3">
            <h3 id="rejectReportTitle" class="flex items-center gap-2 font-bold text-gray-800">
                <i class="fas fa-times-circle text-red-500"></i> Tolak Laporan
            </h3>
            <button type="button" data-modal-close aria-label="Tutup" class="cursor-pointer text-xl text-gray-400 hover:text-gray-600">&times;</button>
        </div>
        <p id="rejectReportInfo" class="mb-4 text-xs text-gray-500"></p>
        <form id="rejectReportForm" method="POST" action="" class="space-y-4">
            @csrf
            <div>
                <label for="rejectReportReason" class="mb-1 block text-xs font-semibold text-gray-600">Alasan Penolakan <span class="text-red-500">*</span></label>
                <textarea id="rejectReportReason" name="alasan_penolakan" rows="3" minlength="5" required placeholder="Jelaskan alasan penolakan laporan ini..." class="w-full resize-none rounded-xl border border-gray-200 px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-red-300"></textarea>
                @error('alasan_penolakan') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" data-modal-close class="btn-secondary btn-sm cursor-pointer">Batal</button>
                <button type="submit" class="cursor-pointer rounded-lg bg-red-500 px-4 py-2 text-xs font-semibold text-white transition-colors hover:bg-red-600"><i class="fas fa-times"></i> Tolak Laporan</button>
            </div>
        </form>
    </div>
</div>

<div id="modal-edit-schedule" data-modal-backdrop aria-hidden="true" class="fixed inset-0 z-50 hidden items-center justify-center bg-gray-900/50 p-4 backdrop-blur-sm" role="dialog" aria-modal="true" aria-labelledby="editScheduleTitle">
    <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl">
        <div class="mb-4 flex items-center justify-between border-b border-gray-100 pb-3">
            <h3 id="editScheduleTitle" class="flex items-center gap-2 font-bold text-gray-800"><i class="fas fa-user-edit text-blue-600"></i> Re-assign / Reschedule</h3>
            <button type="button" data-modal-close aria-label="Tutup" class="cursor-pointer text-xl text-gray-400 hover:text-gray-600">&times;</button>
        </div>
        <form id="editScheduleForm" method="POST" action="" class="space-y-4">
            @csrf
            @method('PUT')
            <div>
                <label for="edit_schedule_operator" class="mb-1 block text-xs font-semibold text-gray-600">Petugas Sanitarian <span class="text-red-500">*</span></label>
                <select id="edit_schedule_operator" name="id_operator" required class="w-full rounded-xl border border-gray-200 px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-300">
                    <option value="" disabled>— Pilih Petugas —</option>
                    @foreach($officers as $officer)
                        <option value="{{ $officer->id_user }}">{{ $officer->nama_lengkap }}{{ $officer->wilayah_kerja ? ' — ' . $officer->wilayah_kerja : '' }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="edit_schedule_date" class="mb-1 block text-xs font-semibold text-gray-600">Tanggal Kunjungan <span class="text-red-500">*</span></label>
                <input id="edit_schedule_date" type="date" name="tanggal_kunjungan" min="{{ today()->toDateString() }}" required class="w-full rounded-xl border border-gray-200 px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-300">
            </div>
            <div>
                <label for="edit_schedule_time" class="mb-1 block text-xs font-semibold text-gray-600">Jam Mulai <span class="text-red-500">*</span></label>
                <input id="edit_schedule_time" type="time" name="jam_mulai" required class="w-full rounded-xl border border-gray-200 px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-300">
                @error('jam_mulai') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" data-modal-close class="btn-secondary btn-sm cursor-pointer">Batal</button>
                <button type="submit" class="btn-primary btn-sm cursor-pointer"><i class="fas fa-save"></i> Simpan</button>
            </div>
        </form>
    </div>
</div>

<div id="modal-cancel-schedule" data-modal-backdrop aria-hidden="true" class="fixed inset-0 z-50 hidden items-center justify-center bg-gray-900/50 p-4 backdrop-blur-sm" role="dialog" aria-modal="true" aria-labelledby="cancelScheduleTitle">
    <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl">
        <div class="mb-4 flex items-center justify-between border-b border-gray-100 pb-3">
            <h3 id="cancelScheduleTitle" class="flex items-center gap-2 font-bold text-gray-800"><i class="fas fa-ban text-red-500"></i> Batalkan Jadwal?</h3>
            <button type="button" data-modal-close aria-label="Tutup" class="cursor-pointer text-xl text-gray-400 hover:text-gray-600">&times;</button>
        </div>
        <p class="rounded-xl border border-red-100 bg-red-50 p-3 text-sm leading-relaxed text-gray-600">Jadwal kunjungan ini akan dibatalkan. Laporan terkait akan kembali ke antrean.</p>
        <form id="cancelScheduleForm" method="POST" action="" class="mt-6 flex justify-end gap-2">
            @csrf
            <button type="button" data-modal-close class="btn-secondary btn-sm cursor-pointer">Kembali</button>
            <button type="submit" class="btn-primary btn-sm cursor-pointer bg-red-600"><i class="fas fa-ban"></i> Ya, Batalkan</button>
        </form>
    </div>
</div>
@endif


@endsection

@section('scripts')
<script>
function showModal(id) {
    const modal = document.getElementById(id);
    if (!modal) {
        return;
    }

    modal.classList.remove('hidden');
    modal.classList.add('flex');
    modal.setAttribute('aria-hidden', 'false');
}

function hideModal(id) {
    const modal = document.getElementById(id);
    if (!modal) {
        return;
    }

    modal.classList.add('hidden');
    modal.classList.remove('flex');
    modal.setAttribute('aria-hidden', 'true');
}

@if($isAdmin)
document.addEventListener('click', event => {
    if (!(event.target instanceof Element)) {
        return;
    }

    const actionButton = event.target.closest('[data-action]');
    if (actionButton) {
        switch (actionButton.dataset.action) {
            case 'preview-report': {
                document.getElementById('previewReportTicket').textContent = actionButton.dataset.ticket;
                document.getElementById('previewReportReporter').textContent = actionButton.dataset.reporter;
                document.getElementById('previewReportVillage').textContent = actionButton.dataset.village;
                document.getElementById('previewReportCategory').textContent = actionButton.dataset.category;
                document.getElementById('previewReportDescription').textContent = actionButton.dataset.description;
                const photo = document.getElementById('previewReportPhoto');
                const photoEmpty = document.getElementById('previewReportPhotoEmpty');
                photo.src = actionButton.dataset.photo || '';
                photo.classList.toggle('hidden', !actionButton.dataset.photo);
                photoEmpty.classList.toggle('hidden', Boolean(actionButton.dataset.photo));
                showModal('modal-preview-report');
                break;
            }
            case 'schedule-report': {
                const form = document.getElementById('scheduleReportForm');
                form.reset();
                form.action = actionButton.dataset.url;
                document.getElementById('scheduleReportTicket').textContent = actionButton.dataset.ticket;
                showModal('modal-schedule-report');
                break;
            }
            case 'reject-report': {
                const form = document.getElementById('rejectReportForm');
                form.action = actionButton.dataset.url;
                document.getElementById('rejectReportInfo').textContent = `${actionButton.dataset.ticket} · ${actionButton.dataset.reporter}`;
                document.getElementById('rejectReportReason').value = '';
                showModal('modal-reject-report');
                break;
            }
            case 'edit-schedule': {
                const form = document.getElementById('editScheduleForm');
                form.reset();
                form.action = actionButton.dataset.updateTemplate.replace('__ID__', encodeURIComponent(actionButton.dataset.scheduleId));
                document.getElementById('edit_schedule_operator').value = actionButton.dataset.operatorId || '';
                document.getElementById('edit_schedule_date').value = actionButton.dataset.date || '';
                document.getElementById('edit_schedule_time').value = actionButton.dataset.time || '';
                showModal('modal-edit-schedule');
                break;
            }
            case 'cancel-schedule':
                document.getElementById('cancelScheduleForm').action = actionButton.dataset.url;
                showModal('modal-cancel-schedule');
                break;
            default:
                break;
        }
    }

    const clearSearchButton = event.target.closest('[data-clear-search]');
    if (clearSearchButton) {
        const form = clearSearchButton.closest('form');
        const query = form?.elements.namedItem('q');
        if (form && query) {
            query.value = '';
            form.requestSubmit();
        }
    }

    const filterButton = event.target.closest('[data-toggle-advanced-filter]');
    if (filterButton) {
        const panel = document.getElementById(`advanced-panel-${filterButton.dataset.toggleAdvancedFilter}`);
        if (panel) {
            const isOpen = panel.classList.contains('hidden');
            panel.classList.toggle('hidden', !isOpen);
            filterButton.setAttribute('aria-expanded', String(isOpen));
        }
    }

    const closeButton = event.target.closest('[data-modal-close]');
    if (closeButton) {
        const modal = closeButton.closest('[data-modal-backdrop]');
        if (modal) {
            hideModal(modal.id);
        }
    }

    if (event.target.matches('[data-modal-backdrop]')) {
        hideModal(event.target.id);
    }
});

@endif

window.setupScheduleCalendars();

document.addEventListener('keydown', e => {
    if (e.key === 'Escape') {
        @if($isAdmin)
        document.querySelectorAll('[data-modal-backdrop]').forEach(modal => hideModal(modal.id));
        @endif
    }
});
</script>
@endsection
