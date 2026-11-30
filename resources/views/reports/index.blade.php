@extends('layouts.app')

@section('title', 'Laporan & Hasil IKL Air')
@section('page-title', 'Laporan & Hasil IKL Air')
@section('page-subtitle', 'Kelola laporan warga, penjadwalan, dan rekap inspeksi kualitas air')

@section('content')
<div class="space-y-6 fade-in">

    {{-- ======================================================================= --}}
    {{-- 1. SUMMARY CARDS (5 KARTU STATISTIK ATAS)                               --}}
    {{-- Data berasal dari variabel $summary (ReportController@getSummary)       --}}
    {{-- ======================================================================= --}}
    @php
        $summaryCards = [
            ['label' => 'Total',       'value' => $summary['total'],       'bg' => 'bg-slate-50',  'text' => 'text-slate-600',  'icon' => 'fa-file-alt'],
            ['label' => 'Menunggu',    'value' => $summary['menunggu'],    'bg' => 'bg-yellow-50', 'text' => 'text-yellow-600', 'icon' => 'fa-clock'],
            ['label' => 'Dijadwalkan', 'value' => $summary['dijadwalkan'], 'bg' => 'bg-blue-50',   'text' => 'text-blue-600',   'icon' => 'fa-calendar-check'],
            ['label' => 'Selesai',     'value' => $summary['selesai'],     'bg' => 'bg-green-50',  'text' => 'text-green-600',  'icon' => 'fa-check-circle'],
            ['label' => 'Ditolak',     'value' => $summary['ditolak'],     'bg' => 'bg-red-50',    'text' => 'text-red-600',    'icon' => 'fa-times-circle'],
        ];
    @endphp

    <div class="grid grid-cols-2 lg:grid-cols-5 gap-4">
        @foreach ($summaryCards as $card)
            <div class="card relative overflow-hidden p-4">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 {{ $card['bg'] }} rounded-xl flex items-center justify-center shrink-0">
                        <i class="fas {{ $card['icon'] }} {{ $card['text'] }}"></i>
                    </div>
                    <div class="min-w-0">
                        <p class="text-xl font-bold text-gray-800">{{ $card['value'] }}</p>
                        <p class="text-xs text-gray-400 font-medium truncate">{{ $card['label'] }}</p>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    {{-- ======================================================================= --}}
    {{-- 2. NAVIGASI TAB (MENGGUNAKAN ALPINE.JS)                                 --}}
    {{-- ======================================================================= --}}
    <div x-data="{ tab: 'laporan' }">

        {{-- Tombol Pindah Tab --}}
        <div class="flex gap-2 border-b border-gray-200 mb-6">
            {{-- Tombol Tab 1: Laporan Masuk --}}
            <button
                type="button"
                id="tab-btn-laporan"
                @click="tab = 'laporan'"
                :class="tab === 'laporan'
                    ? 'border-b-2 border-ocean-600 text-ocean-700 font-semibold'
                    : 'text-gray-500 hover:text-gray-700'"
                class="flex cursor-pointer items-center gap-2 pb-3 px-1 text-sm transition-colors"
            >
                <i class="fas fa-inbox"></i>
                Laporan Masuk & Penjadwalan
                @if ($summary['menunggu'] > 0)
                    <span class="inline-flex items-center justify-center w-5 h-5 text-xs font-bold bg-yellow-100 text-yellow-700 rounded-full">
                        {{ $summary['menunggu'] }}
                    </span>
                @endif
            </button>

            {{-- Tombol Tab 2: Rekap Hasil IKL --}}
            <button
                type="button"
                id="tab-btn-rekap"
                @click="tab = 'rekap'"
                :class="tab === 'rekap'
                    ? 'border-b-2 border-ocean-600 text-ocean-700 font-semibold'
                    : 'text-gray-500 hover:text-gray-700'"
                class="flex cursor-pointer items-center gap-2 pb-3 px-1 text-sm transition-colors"
            >
                <i class="fas fa-flask"></i>
                Rekap Hasil Inspeksi IKL Air
                <span class="inline-flex items-center justify-center px-2 h-5 text-xs font-bold bg-green-100 text-green-700 rounded-full">
                    {{ $summary['selesai'] }}
                </span>
            </button>
        </div>

        {{-- =================================================================== --}}
        {{-- 3. TAB 1: LAPORAN MASUK & PENJADWALAN ($laporanAktif)               --}}
        {{-- =================================================================== --}}
        <div x-show="tab === 'laporan'" x-transition.opacity>
            @php
                // Cek apakah ada filter lanjutan / filter apapun yang sedang aktif di Tab 1
                $advancedLapKeys = ['date_from', 'date_to', 'kategori', 'sort'];
                $allLapKeys      = ['q', 'status', 'status_laporan', 'id_desa', 'date_from', 'date_to', 'kategori', 'sort'];

                $advancedLapCount = collect($advancedLapKeys)->filter(fn ($f) => filled(request($f)))->count();
                $hasAdvancedLap   = $advancedLapCount > 0;
                $hasAnyLap        = collect($allLapKeys)->contains(fn ($f) => filled(request($f)));

                $statusOptions = [
                    'menunggu'    => 'Menunggu',
                    'dibaca'      => 'Dibaca',
                    'dijadwalkan' => 'Dijadwalkan',
                    'selesai'     => 'Selesai',
                    'ditolak'     => 'Ditolak',
                ];

                $kategoriLabels = [
                    'air_sumur_keruh_berbau' => 'Air Sumur Keruh / Berbau',
                    'sarang_nyamuk_dbd'      => 'Sarang Nyamuk / DBD',
                    'jamban_limbah_stbm'     => 'Jamban & Limbah (STBM)',
                    'tumpukan_sampah'        => 'Tumpukan Sampah',
                ];
            @endphp

            {{-- Form Filter Tab 1 --}}
            <form method="GET" action="{{ route('reports.index') }}" id="filter-form-laporan" class="w-full">
                <input type="hidden" name="per_page" value="{{ request('per_page', 20) }}">
                <input type="hidden" name="tab" value="laporan">

                <div class="w-full rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm mb-5">

                    {{-- Baris 1: Pencarian + Tombol Filter Lanjutan, Terapkan, Reset --}}
                    <div class="flex flex-col gap-2.5 sm:flex-row sm:items-center">
                        <div class="relative min-w-0 flex-1">
                            <input
                                type="text"
                                name="q"
                                value="{{ request('q') }}"
                                placeholder="Cari kode tiket, pelapor, No WA, deskripsi..."
                                class="w-full min-w-0 rounded-xl border border-slate-200 bg-slate-50 py-2 pl-9 pr-9 text-sm outline-none transition focus:border-blue-400 focus:bg-white focus:ring-2 focus:ring-blue-500/20"
                            >
                            <span class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none">
                                <i class="fas fa-search text-xs"></i>
                            </span>
                            @if (request('q'))
                                <button
                                    type="button"
                                    data-clear-search
                                    aria-label="Hapus pencarian"
                                    class="absolute right-2 top-1/2 -translate-y-1/2 cursor-pointer text-slate-400 hover:text-slate-600 text-lg leading-none"
                                >&times;</button>
                            @endif
                        </div>

                        <div class="flex shrink-0 flex-wrap items-center gap-2">
                            <button
                                type="button"
                                data-toggle-advanced-filter="laporan"
                                data-advanced-open="{{ $hasAdvancedLap ? 'true' : 'false' }}"
                                aria-expanded="{{ $hasAdvancedLap ? 'true' : 'false' }}"
                                class="inline-flex cursor-pointer items-center gap-1.5 whitespace-nowrap rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-semibold text-slate-600 transition hover:bg-slate-100"
                            >
                                <i class="fas fa-sliders text-[11px]"></i>
                                Filter Lanjutan
                                @if ($hasAdvancedLap)
                                    <span class="rounded-full bg-blue-100 px-1.5 text-blue-700">{{ $advancedLapCount }}</span>
                                @endif
                                <i class="fas fa-chevron-down transition-transform duration-200" data-advanced-filter-icon aria-hidden="true"></i>
                            </button>

                            <button type="submit" class="cursor-pointer rounded-xl bg-blue-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-blue-700">
                                Terapkan
                            </button>

                            @if ($hasAnyLap)
                                <a href="{{ route('reports.index') }}" class="rounded-xl border border-slate-200 px-3.5 py-2 text-xs font-medium text-slate-600 hover:bg-slate-50">
                                    Reset
                                </a>
                            @endif
                        </div>
                    </div>

                    {{-- Baris 2: Filter Utama (Status & Desa) --}}
                    <div class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
                        <select name="status" class="w-full truncate rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2 text-sm focus:bg-white focus:ring-2 focus:ring-blue-500/20">
                            <option value="">Semua Status</option>
                            @foreach ($statusOptions as $statusValue => $statusLabel)
                                <option value="{{ $statusValue }}" {{ (request('status') ?? request('status_laporan')) === $statusValue ? 'selected' : '' }}>
                                    {{ $statusLabel }}
                                </option>
                            @endforeach
                        </select>

                        <select name="id_desa" class="w-full truncate rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2 text-sm focus:bg-white focus:ring-2 focus:ring-blue-500/20">
                            <option value="">Semua Desa</option>
                            @foreach ($desaList as $desa)
                                <option value="{{ $desa->id_desa }}" {{ request('id_desa') == $desa->id_desa ? 'selected' : '' }}>
                                    {{ $desa->nama_desa }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Baris 3: Panel Filter Lanjutan (Kategori, Urutkan, Rentang Tanggal) --}}
                    <div
                        id="advanced-panel-laporan"
                        data-advanced-filter-panel="laporan"
                        class="{{ $hasAdvancedLap ? 'block' : 'hidden' }} mt-3 pt-3 border-t border-slate-100"
                    >
                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
                            <div>
                                <label class="text-xs font-medium text-slate-600 mb-1 block">Kategori Laporan</label>
                                <select name="kategori" class="w-full text-sm bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 focus:bg-white focus:ring-2 focus:ring-blue-500/20 outline-none">
                                    <option value="">Semua Kategori</option>
                                    @foreach ($kategoriLabels as $katVal => $katLabel)
                                        <option value="{{ $katVal }}" {{ request('kategori') === $katVal ? 'selected' : '' }}>
                                            {{ $katLabel }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label class="text-xs font-medium text-slate-600 mb-1 block">Urutkan</label>
                                <select name="sort" class="w-full text-sm bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 focus:bg-white focus:ring-2 focus:ring-blue-500/20 outline-none">
                                    <option value="">Terbaru (default)</option>
                                    <option value="terlama" {{ request('sort') === 'terlama' ? 'selected' : '' }}>Terlama</option>
                                </select>
                            </div>

                            <div>
                                <label class="text-xs font-medium text-slate-600 mb-1 block">Dari Tanggal Lapor</label>
                                <input
                                    type="date"
                                    name="date_from"
                                    value="{{ request('date_from') }}"
                                    class="w-full text-sm bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 focus:bg-white focus:ring-2 focus:ring-blue-500/20 outline-none"
                                >
                            </div>

                            <div>
                                <label class="text-xs font-medium text-slate-600 mb-1 block">Sampai Tanggal Lapor</label>
                                <input
                                    type="date"
                                    name="date_to"
                                    value="{{ request('date_to') }}"
                                    class="w-full text-sm bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 focus:bg-white focus:ring-2 focus:ring-blue-500/20 outline-none"
                                >
                            </div>
                        </div>
                    </div>

                    {{-- Baris 4: Badge Filter Aktif & Jumlah Data Ditemukan --}}
                    <div class="mt-3 flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 pt-3">
                        <div class="flex flex-wrap items-center gap-1.5 text-xs">
                            @if ($hasAnyLap)
                                <span class="text-slate-500 font-medium">Filter aktif:</span>

                                @if (request('q'))
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-slate-100 border border-slate-200 text-slate-700 font-medium">
                                        Cari: "{{ request('q') }}"
                                        <a href="{{ request()->fullUrlWithQuery(['q' => null]) }}" class="hover:text-red-600 ml-0.5">&times;</a>
                                    </span>
                                @endif

                                @if (request('status') || request('status_laporan'))
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-blue-50 border border-blue-200 text-blue-700 font-medium">
                                        Status: {{ ucfirst(request('status', request('status_laporan'))) }}
                                        <a href="{{ request()->fullUrlWithQuery(['status' => null, 'status_laporan' => null, 'page_aktif' => null]) }}" class="hover:text-red-600 ml-0.5">&times;</a>
                                    </span>
                                @endif

                                @if (request('id_desa'))
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-blue-50 border border-blue-200 text-blue-700 font-medium">
                                        Desa: {{ $desaList->firstWhere('id_desa', request('id_desa'))?->nama_desa ?? request('id_desa') }}
                                        <a href="{{ request()->fullUrlWithQuery(['id_desa' => null]) }}" class="hover:text-red-600 ml-0.5">&times;</a>
                                    </span>
                                @endif

                                @if (request('kategori'))
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-blue-50 border border-blue-200 text-blue-700 font-medium">
                                        Kategori: {{ $kategoriLabels[request('kategori')] ?? request('kategori') }}
                                        <a href="{{ request()->fullUrlWithQuery(['kategori' => null]) }}" class="hover:text-red-600 ml-0.5">&times;</a>
                                    </span>
                                @endif

                                @if (request('date_from'))
                                    <a href="{{ request()->fullUrlWithQuery(['date_from' => null, 'page_aktif' => null]) }}" class="inline-flex items-center gap-1 rounded-full border border-blue-200 bg-blue-50 px-2.5 py-1 font-medium text-blue-700">
                                        Dari: {{ request('date_from') }} <span aria-hidden="true">&times;</span>
                                    </a>
                                @endif

                                @if (request('date_to'))
                                    <a href="{{ request()->fullUrlWithQuery(['date_to' => null, 'page_aktif' => null]) }}" class="inline-flex items-center gap-1 rounded-full border border-blue-200 bg-blue-50 px-2.5 py-1 font-medium text-blue-700">
                                        Sampai: {{ request('date_to') }} <span aria-hidden="true">&times;</span>
                                    </a>
                                @endif

                                @if (request('sort'))
                                    <a href="{{ request()->fullUrlWithQuery(['sort' => null, 'page_aktif' => null]) }}" class="inline-flex items-center gap-1 rounded-full border border-blue-200 bg-blue-50 px-2.5 py-1 font-medium text-blue-700">
                                        Urutan: Terlama <span aria-hidden="true">&times;</span>
                                    </a>
                                @endif
                            @else
                                <span class="text-slate-400">Tidak ada filter aktif</span>
                            @endif
                        </div>

                        <span class="text-xs font-medium text-slate-500">
                            Ditemukan {{ $laporanAktif->total() }} laporan
                        </span>
                    </div>
                </div>
            </form>

            {{-- Tabel Data Tab 1 --}}
            <div class="card overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <h3 class="font-bold text-gray-800">Laporan Masuk</h3>
                        <p class="text-xs text-gray-400 mt-0.5">Laporan berstatus menunggu verifikasi dan dijadwalkan</p>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Kode Tiket</th>
                                <th>Pelapor</th>
                                <th>Lokasi</th>
                                <th>Status</th>
                                <th>Jadwal Kunjungan</th>
                                <th>Tanggal Lapor</th>
                                <th class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($laporanAktif as $laporan)
                                @php
                                    $statusMap = [
                                        'menunggu'    => ['badge-pending',  'Menunggu'],
                                        'dibaca'      => ['badge-progress', 'Dibaca'],
                                        'diterima'    => ['badge-progress', 'Diterima'],
                                        'dijadwalkan' => ['badge-assigned', 'Dijadwalkan'],
                                    ];
                                    [$badgeClass, $statusLabel] = $statusMap[$laporan->status_laporan] ?? ['badge-pending', $laporan->status_laporan];
                                    $bisaDiproses = in_array($laporan->status_laporan, ['menunggu', 'dibaca', 'diterima']);
                                @endphp

                                <tr>
                                    {{-- Kode Tiket --}}
                                    <td>
                                        <span class="font-mono text-xs font-bold text-gray-600 bg-gray-100 px-2 py-1 rounded">
                                            {{ $laporan->kode_tiket }}
                                        </span>
                                    </td>

                                    {{-- Pelapor --}}
                                    <td>
                                        <div class="flex items-center gap-2">
                                            <div class="w-8 h-8 medical-gradient rounded-lg flex items-center justify-center text-white text-xs font-bold shrink-0">
                                                {{ strtoupper(substr($laporan->nama_pelapor, 0, 1)) }}
                                            </div>
                                            <div class="min-w-0">
                                                <p class="text-sm font-medium text-gray-700 truncate">{{ $laporan->nama_pelapor }}</p>
                                                @if ($laporan->no_wa)
                                                    <p class="text-xs text-gray-400">{{ $laporan->no_wa }}</p>
                                                @endif
                                            </div>
                                        </div>
                                    </td>

                                    {{-- Lokasi (Relasi Eloquent: $laporan->desa) --}}
                                    <td>
                                        <p class="text-sm text-gray-600">{{ $laporan->desa?->nama_desa ?? '-' }}</p>
                                        <p class="text-xs text-gray-400">RT {{ $laporan->rt }} / RW {{ $laporan->rw }}</p>
                                    </td>

                                    {{-- Status --}}
                                    <td>
                                        <span class="badge {{ $badgeClass }}">{{ $statusLabel }}</span>
                                    </td>

                                    {{-- Jadwal Kunjungan (Relasi Berantai: $laporan->jadwal->operator) --}}
                                    <td>
                                        @if ($laporan->jadwal)
                                            <div class="text-xs">
                                                <p class="font-semibold text-blue-600">
                                                    {{ $laporan->jadwal->tanggal_kunjungan?->format('d M Y') }}
                                                    @if ($laporan->jadwal->jam_mulai)
                                                        <br>
                                                        <span class="text-[10px] bg-blue-100 text-blue-800 px-1.5 py-0.5 rounded">
                                                            {{ \Carbon\Carbon::parse($laporan->jadwal->jam_mulai)->format('H:i') }}
                                                        </span>
                                                    @endif
                                                </p>
                                                <p class="text-gray-400">{{ $laporan->jadwal->operator?->nama_lengkap ?? '-' }}</p>
                                            </div>
                                        @else
                                            <span class="text-xs text-gray-400 italic">Belum dijadwalkan</span>
                                        @endif
                                    </td>

                                    {{-- Tanggal Lapor --}}
                                    <td>
                                        <span class="text-xs text-gray-400">
                                            {{ $laporan->created_at ? \Carbon\Carbon::parse($laporan->created_at)->format('d M Y') : '-' }}
                                        </span>
                                    </td>

                                    {{-- Tombol Aksi (Detail, Jadwalkan, Tolak) --}}
                                    <td class="text-center">
                                        <div class="flex items-center justify-center gap-2 flex-wrap">
                                            {{-- Detail --}}
                                            <button
                                                type="button"
                                                data-action="report-detail"
                                                data-ticket="{{ $laporan->kode_tiket }}"
                                                data-reporter="{{ $laporan->nama_pelapor }}"
                                                data-phone="{{ $laporan->no_wa }}"
                                                data-village="{{ $laporan->desa?->nama_desa ?? '' }}"
                                                data-rt="{{ $laporan->rt }}"
                                                data-rw="{{ $laporan->rw }}"
                                                data-description="{{ $laporan->deskripsi }}"
                                                data-status="{{ $laporan->status_laporan }}"
                                                data-created-at="{{ $laporan->created_at ? \Carbon\Carbon::parse($laporan->created_at)->format('d M Y') : '-' }}"
                                                data-photo-url="{{ $laporan->foto_bukti_url ?? '' }}"
                                                data-inspection-photo-url="{{ $laporan->jadwal?->inspeksiIkl?->foto_inspeksi_url ?? '' }}"
                                                class="btn-secondary btn-sm cursor-pointer"
                                                title="Lihat Detail"
                                            >
                                                <i class="fas fa-eye text-gray-500"></i>
                                            </button>

                                            {{-- Jadwalkan & Tolak (hanya jika belum dijadwalkan) --}}
                                            @if ($bisaDiproses)
                                                <button
                                                    type="button"
                                                    data-action="report-schedule"
                                                    data-url="{{ route('reports.jadwalkan', $laporan->id_laporan) }}"
                                                    data-ticket="{{ $laporan->kode_tiket }}"
                                                    class="btn-secondary btn-sm cursor-pointer text-blue-600"
                                                    title="Jadwalkan Kunjungan"
                                                >
                                                    <i class="fas fa-calendar-plus"></i>
                                                </button>

                                                <button
                                                    type="button"
                                                    data-action="report-reject"
                                                    data-url="{{ route('reports.tolak', $laporan->id_laporan) }}"
                                                    data-ticket="{{ $laporan->kode_tiket }}"
                                                    class="btn-secondary btn-sm cursor-pointer text-red-600"
                                                    title="Tolak Laporan"
                                                >
                                                    <i class="fas fa-times"></i>
                                                </button>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center py-12">
                                        <div class="flex flex-col items-center gap-3">
                                            <div class="w-16 h-16 bg-gray-100 rounded-2xl flex items-center justify-center">
                                                <i class="fas fa-inbox text-2xl text-gray-300"></i>
                                            </div>
                                            <p class="text-gray-400 font-medium">Tidak ada laporan aktif</p>
                                            <p class="text-xs text-gray-300">Semua laporan sudah diproses atau belum ada laporan masuk</p>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{-- Pagination Tab 1 --}}
                <div class="flex flex-col gap-3 border-t border-gray-100 px-4 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                    @include('partials.pagination-circles', ['paginator' => $laporanAktif, 'showPerPage' => true])
                </div>
            </div>
        </div>

        {{-- =================================================================== --}}
        {{-- 4. TAB 2: REKAP HASIL INSPEKSI IKL AIR ($rekapIkl)                  --}}
        {{-- =================================================================== --}}
        <div x-show="tab === 'rekap'" x-transition.opacity x-cloak>
            @php
                // Cek apakah ada filter lanjutan / filter apapun yang sedang aktif di Tab 2
                $advancedRekapKeys = ['date_from', 'date_to', 'dari_tanggal', 'sampai_tanggal', 'kategori_ikl', 'intervensi', 'id_desa'];
                $allRekapKeys      = ['q', 'risiko', 'kategori_risiko', 'date_from', 'date_to', 'dari_tanggal', 'sampai_tanggal', 'kategori_ikl', 'intervensi', 'id_desa', 'id_operator'];

                $advancedRekapCount = collect($advancedRekapKeys)->filter(fn ($f) => filled(request($f)))->count();
                $hasAdvancedRekap   = $advancedRekapCount > 0;
                $hasAnyRekap        = collect($allRekapKeys)->contains(fn ($f) => filled(request($f)));

                $selectedRisiko = request('risiko') ?? request('kategori_risiko');
            @endphp

            {{-- Form Filter Tab 2 --}}
            <form method="GET" action="{{ route('reports.index') }}" id="filter-form-rekap" class="w-full">
                <input type="hidden" name="tab" value="rekap">
                <input type="hidden" name="per_page" value="{{ request('per_page', 20) }}">

                <div class="w-full rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm mb-5">

                    {{-- Baris 1: Pencarian + Filter Lanjutan, Terapkan, Ekspor CSV, Reset --}}
                    <div class="flex flex-col gap-2.5 sm:flex-row sm:items-center">
                        <div class="relative min-w-0 flex-1">
                            <input
                                type="text"
                                name="q"
                                value="{{ request('q') }}"
                                placeholder="Cari kode tiket, pelapor, rekomendasi..."
                                class="w-full min-w-0 rounded-xl border border-slate-200 bg-slate-50 py-2 pl-9 pr-9 text-sm outline-none transition focus:border-blue-400 focus:bg-white focus:ring-2 focus:ring-blue-500/20"
                            >
                            <span class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none">
                                <i class="fas fa-search text-xs"></i>
                            </span>
                            @if (request('q'))
                                <button
                                    type="button"
                                    data-clear-search
                                    aria-label="Hapus pencarian"
                                    class="absolute right-2 top-1/2 -translate-y-1/2 cursor-pointer text-slate-400 hover:text-slate-600 text-lg leading-none"
                                >&times;</button>
                            @endif
                        </div>

                        <div class="flex shrink-0 flex-wrap items-center gap-2">
                            <button
                                type="button"
                                data-toggle-advanced-filter="rekap"
                                data-advanced-open="{{ $hasAdvancedRekap ? 'true' : 'false' }}"
                                aria-expanded="{{ $hasAdvancedRekap ? 'true' : 'false' }}"
                                class="inline-flex cursor-pointer items-center gap-1.5 whitespace-nowrap rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-semibold text-slate-600 transition hover:bg-slate-100"
                            >
                                <i class="fas fa-sliders text-[11px]"></i>
                                Filter Lanjutan
                                @if ($hasAdvancedRekap)
                                    <span class="rounded-full bg-blue-100 px-1.5 text-blue-700">{{ $advancedRekapCount }}</span>
                                @endif
                                <i class="fas fa-chevron-down transition-transform duration-200" data-advanced-filter-icon aria-hidden="true"></i>
                            </button>

                            <button type="submit" class="cursor-pointer rounded-xl bg-blue-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-blue-700">
                                Terapkan
                            </button>

                            {{-- Ekspor CSV otomatis membawa filter aktif lewat request()->query() --}}
                            <a
                                href="{{ route('reports.export', request()->query()) }}"
                                class="rounded-xl bg-emerald-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-emerald-700"
                                title="Ekspor CSV"
                            >
                                <i class="fas fa-file-csv mr-1"></i> Ekspor
                            </a>

                            @if ($hasAnyRekap)
                                <a href="{{ route('reports.index') }}?tab=rekap" class="rounded-xl border border-slate-200 px-3.5 py-2 text-xs font-medium text-slate-600 hover:bg-slate-50">
                                    Reset
                                </a>
                            @endif
                        </div>
                    </div>

                    {{-- Baris 2: Filter Utama (Risiko & Petugas) --}}
                    <div class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
                        <select name="risiko" class="w-full truncate rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2 text-sm focus:bg-white focus:ring-2 focus:ring-blue-500/20">
                            <option value="">Semua Risiko</option>
                            <option value="aman" {{ $selectedRisiko === 'aman' ? 'selected' : '' }}>Aman / Rendah</option>
                            <option value="risiko_sedang" {{ $selectedRisiko === 'risiko_sedang' ? 'selected' : '' }}>Risiko Sedang</option>
                            <option value="risiko_tinggi" {{ $selectedRisiko === 'risiko_tinggi' ? 'selected' : '' }}>Risiko Tinggi</option>
                            <option value="risiko_amat_tinggi" {{ $selectedRisiko === 'risiko_amat_tinggi' ? 'selected' : '' }}>Risiko Amat Tinggi</option>
                        </select>

                        <select name="id_operator" class="w-full truncate rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2 text-sm focus:bg-white focus:ring-2 focus:ring-blue-500/20">
                            <option value="">Semua Petugas</option>
                            @foreach ($sanitarians as $sanitarian)
                                <option value="{{ $sanitarian->id_user }}" {{ request('id_operator') == $sanitarian->id_user ? 'selected' : '' }}>
                                    {{ $sanitarian->nama_lengkap }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Baris 3: Panel Filter Lanjutan Tab 2 --}}
                    <div
                        id="advanced-panel-rekap"
                        data-advanced-filter-panel="rekap"
                        class="{{ $hasAdvancedRekap ? 'block' : 'hidden' }} mt-3 pt-3 border-t border-slate-100"
                    >
                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
                            <div>
                                <label class="text-xs font-medium text-slate-600 mb-1 block">Desa</label>
                                <select name="id_desa" class="w-full text-sm bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 focus:bg-white focus:ring-2 focus:ring-blue-500/20 outline-none">
                                    <option value="">Semua Desa</option>
                                    @foreach ($desaList as $desa)
                                        <option value="{{ $desa->id_desa }}" {{ request('id_desa') == $desa->id_desa ? 'selected' : '' }}>
                                            {{ $desa->nama_desa }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label class="text-xs font-medium text-slate-600 mb-1 block">Kategori IKL</label>
                                <select name="kategori_ikl" class="w-full text-sm bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 focus:bg-white focus:ring-2 focus:ring-blue-500/20 outline-none">
                                    <option value="">Semua Instrumen</option>
                                    <option value="sumur_gali" {{ request('kategori_ikl') === 'sumur_gali' ? 'selected' : '' }}>Sumur Gali</option>
                                    <option value="sumur_bor" {{ request('kategori_ikl') === 'sumur_bor' ? 'selected' : '' }}>Sumur Bor</option>
                                    <option value="sarang_nyamuk_dbd" {{ request('kategori_ikl') === 'sarang_nyamuk_dbd' ? 'selected' : '' }}>Sarang Nyamuk / DBD</option>
                                    <option value="jamban_limbah_stbm" {{ request('kategori_ikl') === 'jamban_limbah_stbm' ? 'selected' : '' }}>Jamban & Limbah</option>
                                    <option value="tumpukan_sampah" {{ request('kategori_ikl') === 'tumpukan_sampah' ? 'selected' : '' }}>Tumpukan Sampah</option>
                                </select>
                            </div>

                            <div>
                                <label class="text-xs font-medium text-slate-600 mb-1 block">Dari Tanggal IKL</label>
                                <input
                                    type="date"
                                    name="date_from"
                                    value="{{ request('date_from', request('dari_tanggal')) }}"
                                    class="w-full text-sm bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 focus:bg-white focus:ring-2 focus:ring-blue-500/20 outline-none"
                                >
                            </div>

                            <div>
                                <label class="text-xs font-medium text-slate-600 mb-1 block">Sampai Tanggal IKL</label>
                                <input
                                    type="date"
                                    name="date_to"
                                    value="{{ request('date_to', request('sampai_tanggal')) }}"
                                    class="w-full text-sm bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 focus:bg-white focus:ring-2 focus:ring-blue-500/20 outline-none"
                                >
                            </div>

                            <div>
                                <label class="text-xs font-medium text-slate-600 mb-1 block">Intervensi Fisik</label>
                                <select name="intervensi" class="w-full text-sm bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 focus:bg-white focus:ring-2 focus:ring-blue-500/20 outline-none">
                                    <option value="">Semua</option>
                                    <option value="ada" {{ request('intervensi') === 'ada' ? 'selected' : '' }}>Ada Intervensi</option>
                                    <option value="tidak" {{ request('intervensi') === 'tidak' ? 'selected' : '' }}>Tanpa Intervensi</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    {{-- Baris 4: Badge Filter Aktif & Jumlah Inspeksi Ditemukan --}}
                    <div class="mt-3 flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 pt-3">
                        <div class="flex flex-wrap items-center gap-1.5 text-xs">
                            @if ($hasAnyRekap)
                                <span class="text-slate-500 font-medium">Filter aktif:</span>

                                @if (request('q'))
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-slate-100 border border-slate-200 text-slate-700 font-medium">
                                        Cari: "{{ request('q') }}"
                                        <a href="{{ request()->fullUrlWithQuery(['q' => null, 'tab' => 'rekap']) }}" class="hover:text-red-600 ml-0.5">&times;</a>
                                    </span>
                                @endif

                                @if ($selectedRisiko)
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-blue-50 border border-blue-200 text-blue-700 font-medium">
                                        Risiko: {{ ucwords(str_replace('_', ' ', $selectedRisiko)) }}
                                        <a href="{{ request()->fullUrlWithQuery(['risiko' => null, 'kategori_risiko' => null, 'page_rekap' => null, 'tab' => 'rekap']) }}" class="hover:text-red-600 ml-0.5">&times;</a>
                                    </span>
                                @endif

                                @foreach (['date_from' => 'Dari', 'dari_tanggal' => 'Dari', 'date_to' => 'Sampai', 'sampai_tanggal' => 'Sampai'] as $dateFilter => $dateLabel)
                                    @if (request($dateFilter))
                                        <a href="{{ request()->fullUrlWithQuery([$dateFilter => null, 'page_rekap' => null, 'tab' => 'rekap']) }}" class="inline-flex items-center gap-1 rounded-full border border-blue-200 bg-blue-50 px-2.5 py-1 font-medium text-blue-700">
                                            {{ $dateLabel }}: {{ request($dateFilter) }} <span aria-hidden="true">&times;</span>
                                        </a>
                                    @endif
                                @endforeach

                                @if (request('id_desa'))
                                    <span class="inline-flex items-center gap-1 rounded-full border border-blue-200 bg-blue-50 px-2.5 py-1 font-medium text-blue-700">
                                        Desa: {{ $desaList->firstWhere('id_desa', request('id_desa'))?->nama_desa ?? request('id_desa') }}
                                        <a href="{{ request()->fullUrlWithQuery(['id_desa' => null, 'page_rekap' => null, 'tab' => 'rekap']) }}" aria-label="Hapus filter desa">&times;</a>
                                    </span>
                                @endif

                                @if (request('kategori_ikl'))
                                    <span class="inline-flex items-center gap-1 rounded-full border border-blue-200 bg-blue-50 px-2.5 py-1 font-medium text-blue-700">
                                        Instrumen: {{ ucwords(str_replace('_', ' ', request('kategori_ikl'))) }}
                                        <a href="{{ request()->fullUrlWithQuery(['kategori_ikl' => null, 'page_rekap' => null, 'tab' => 'rekap']) }}" aria-label="Hapus filter instrumen">&times;</a>
                                    </span>
                                @endif

                                @if (request('intervensi'))
                                    <span class="inline-flex items-center gap-1 rounded-full border border-blue-200 bg-blue-50 px-2.5 py-1 font-medium text-blue-700">
                                        Intervensi: {{ request('intervensi') === 'ada' ? 'Ada' : 'Tidak ada' }}
                                        <a href="{{ request()->fullUrlWithQuery(['intervensi' => null, 'page_rekap' => null, 'tab' => 'rekap']) }}" aria-label="Hapus filter intervensi">&times;</a>
                                    </span>
                                @endif

                                @if (request('id_operator'))
                                    <span class="inline-flex items-center gap-1 rounded-full border border-blue-200 bg-blue-50 px-2.5 py-1 font-medium text-blue-700">
                                        Petugas: {{ $sanitarians->firstWhere('id_user', request('id_operator'))?->nama_lengkap ?? request('id_operator') }}
                                        <a href="{{ request()->fullUrlWithQuery(['id_operator' => null, 'page_rekap' => null, 'tab' => 'rekap']) }}" aria-label="Hapus filter petugas">&times;</a>
                                    </span>
                                @endif
                            @else
                                <span class="text-slate-400">Tidak ada filter aktif</span>
                            @endif
                        </div>

                        <span class="text-xs font-medium text-slate-500">
                            Ditemukan {{ $rekapIkl->total() }} inspeksi
                        </span>
                    </div>
                </div>
            </form>

            {{-- Tabel Data Tab 2 (Hasil JOIN 5 Tabel dari queryRekapIkl) --}}
            <div class="card overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-100">
                    <h3 class="font-bold text-gray-800">Rekap Hasil Inspeksi IKL Air</h3>
                    <p class="text-xs text-gray-400 mt-0.5">Data inspeksi kualitas sarana air yang telah selesai diverifikasi</p>
                </div>

                <div class="overflow-x-auto">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Tiket / Pelapor</th>
                                <th>Lokasi</th>
                                <th>Petugas</th>
                                <th>Tanggal IKL</th>
                                <th>Sarana Air</th>
                                <th>Skor</th>
                                <th>Risiko</th>
                                <th class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($rekapIkl as $row)
                                @php
                                    $risikoMap = [
                                        'aman'          => ['bg-green-100 text-green-700 border-green-200',  '✅ Aman'],
                                        'risiko_sedang' => ['bg-yellow-100 text-yellow-700 border-yellow-200', '⚠️ Sedang'],
                                        'risiko_tinggi' => ['bg-red-100 text-red-700 border-red-200',        '🔴 Tinggi'],
                                    ];
                                    [$risikoClass, $risikoLabel] = $risikoMap[$row->kategori_risiko] ?? ['bg-gray-100 text-gray-600 border-gray-200', $row->kategori_risiko];

                                    $skorColor = $row->total_skor_ya >= 3
                                        ? 'text-red-600'
                                        : ($row->total_skor_ya >= 1 ? 'text-yellow-600' : 'text-green-600');
                                @endphp

                                <tr>
                                    {{-- Tiket & Pelapor --}}
                                    <td>
                                        <span class="font-mono text-xs font-bold text-gray-600 bg-gray-100 px-2 py-1 rounded block mb-1">
                                            {{ $row->kode_tiket }}
                                        </span>
                                        <p class="text-sm font-medium text-gray-700">{{ $row->nama_pelapor }}</p>
                                    </td>

                                    {{-- Lokasi (langsung ->nama_desa dari hasil LEFT JOIN) --}}
                                    <td>
                                        <p class="text-sm text-gray-600">{{ $row->nama_desa ?? '-' }}</p>
                                        <p class="text-xs text-gray-400">RT {{ $row->rt }} / RW {{ $row->rw }}</p>
                                    </td>

                                    {{-- Petugas (langsung ->nama_petugas dari alias JOIN app_users) --}}
                                    <td>
                                        <p class="text-sm font-medium text-gray-700">{{ $row->nama_petugas }}</p>
                                        <p class="text-xs text-gray-400">{{ $row->wilayah_kerja }}</p>
                                    </td>

                                    {{-- Tanggal IKL --}}
                                    <td>
                                        <p class="text-sm text-gray-700">
                                            {{ \Carbon\Carbon::parse($row->tanggal_kunjungan)->format('d M Y') }}
                                        </p>
                                    </td>

                                    {{-- Jenis Sarana Air --}}
                                    <td>
                                        <span class="text-xs font-medium text-gray-600 bg-gray-100 px-2 py-1 rounded capitalize">
                                            {{ str_replace('_', ' ', $row->jenis_sarana_air) }}
                                        </span>
                                        <p class="text-xs text-gray-400 mt-1">Jarak: {{ $row->jarak_sumber_pencemar }}m</p>
                                    </td>

                                    {{-- Skor --}}
                                    <td class="text-center">
                                        <span class="text-lg font-bold {{ $skorColor }}">{{ $row->total_skor_ya }}</span>
                                        <span class="text-xs text-gray-400">/5</span>
                                    </td>

                                    {{-- Kategori Risiko --}}
                                    <td>
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold border {{ $risikoClass }}">
                                            {{ $risikoLabel }}
                                        </span>
                                    </td>

                                    {{-- Tombol Detail Inspeksi --}}
                                    <td class="text-center">
                                        <a href="{{ route('inspeksi.show', $row->id_inspeksi) }}" class="btn-secondary btn-sm" title="Lihat Detail Inspeksi">
                                            <i class="fas fa-eye text-gray-500"></i>
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="text-center py-12">
                                        <div class="flex flex-col items-center gap-3">
                                            <div class="w-16 h-16 bg-gray-100 rounded-2xl flex items-center justify-center">
                                                <i class="fas fa-flask text-2xl text-gray-300"></i>
                                            </div>
                                            <p class="text-gray-400 font-medium">Belum ada data inspeksi</p>
                                            <p class="text-xs text-gray-300">Data akan muncul setelah petugas mengisi form IKL</p>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{-- Pagination Tab 2 --}}
                <div class="flex flex-col gap-3 border-t border-gray-100 px-4 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                    @include('partials.pagination-circles', ['paginator' => $rekapIkl, 'showPerPage' => true])
                </div>
            </div>
        </div>

    </div> {{-- Penutup Alpine.js x-data tab --}}
</div>

{{-- =========================================================================== --}}
{{-- 5. MODAL-MODAL (JADWALKAN, TOLAK, DAN DETAIL LAPORAN)                       --}}
{{-- =========================================================================== --}}

{{-- MODAL A: JADWALKAN KUNJUNGAN --}}
<div
    id="jadwalModal"
    data-modal-backdrop
    aria-hidden="true"
    role="dialog"
    aria-modal="true"
    class="fixed inset-0 z-50 hidden bg-gray-900/50 backdrop-blur-sm items-center justify-center p-4"
>
    <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-xl">
        <div class="flex justify-between items-center pb-3 border-b border-gray-100 mb-4">
            <h3 class="font-bold text-gray-800 flex items-center gap-2">
                <i class="fas fa-calendar-plus text-blue-600"></i> Jadwalkan Kunjungan
            </h3>
            <button type="button" data-modal-close aria-label="Tutup" class="cursor-pointer text-gray-400 hover:text-gray-600 text-xl">&times;</button>
        </div>

        <p class="text-xs text-gray-500 mb-4">
            Laporan: <span id="jadwal_kode_tiket" class="font-mono font-bold text-gray-700"></span>
        </p>

        <form id="jadwalForm" method="POST" action="" class="space-y-4">
            @csrf

            <div>
                <label class="block text-xs font-semibold text-gray-600 mb-1">
                    Petugas Sanitarian <span class="text-red-500">*</span>
                </label>
                <select name="id_operator" required class="w-full text-sm border border-gray-200 rounded-xl px-3 py-2.5 focus:outline-none focus:ring-2 focus:ring-blue-300">
                    <option value="" disabled selected>— Pilih Petugas —</option>
                    @foreach ($sanitarians as $san)
                        <option value="{{ $san->id_user }}">
                            {{ $san->nama_lengkap }}{{ $san->wilayah_kerja ? ' — ' . $san->wilayah_kerja : '' }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-gray-600 mb-1">
                    Tanggal Kunjungan <span class="text-red-500">*</span>
                </label>
                @include('schedules._date-picker')
            </div>

            <div>
                <label class="block text-xs font-semibold text-gray-600 mb-1">
                    Jam Mulai <span class="text-red-500">*</span>
                </label>
                <input
                    type="time"
                    name="jam_mulai"
                    required
                    class="w-full text-sm rounded-xl px-3 py-2.5 focus:outline-none focus:ring-2 focus:ring-blue-300 @error('jam_mulai') border border-red-500 @else border border-gray-200 @enderror"
                >
                @error('jam_mulai')
                    <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label class="block text-xs font-semibold text-gray-600 mb-1">Jenis Kunjungan</label>
                <select name="jenis_kunjungan" class="w-full text-sm border border-gray-200 rounded-xl px-3 py-2.5 focus:outline-none focus:ring-2 focus:ring-blue-300">
                    <option value="ikl_laporan_warga" selected>IKL Laporan Warga</option>
                    <option value="ikl_rutin_rt">IKL Rutin RT</option>
                </select>
            </div>

            <div class="flex justify-end gap-2 pt-2">
                <button type="button" data-modal-close class="btn-secondary btn-sm cursor-pointer">Batal</button>
                <button type="submit" class="btn-primary btn-sm cursor-pointer">
                    <i class="fas fa-calendar-check"></i> Jadwalkan
                </button>
            </div>
        </form>
    </div>
</div>

{{-- MODAL B: TOLAK LAPORAN --}}
<div
    id="tolakModal"
    data-modal-backdrop
    aria-hidden="true"
    role="dialog"
    aria-modal="true"
    class="fixed inset-0 z-50 hidden bg-gray-900/50 backdrop-blur-sm items-center justify-center p-4"
>
    <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-xl">
        <div class="flex justify-between items-center pb-3 border-b border-gray-100 mb-4">
            <h3 class="font-bold text-gray-800 flex items-center gap-2">
                <i class="fas fa-times-circle text-red-500"></i> Tolak Laporan
            </h3>
            <button type="button" data-modal-close aria-label="Tutup" class="cursor-pointer text-gray-400 hover:text-gray-600 text-xl">&times;</button>
        </div>

        <p class="text-xs text-gray-500 mb-4">
            Laporan: <span id="tolak_kode_tiket" class="font-mono font-bold text-gray-700"></span>
        </p>

        <form id="tolakForm" method="POST" action="" class="space-y-4">
            @csrf

            <div>
                <label class="block text-xs font-semibold text-gray-600 mb-1">
                    Alasan Penolakan <span class="text-red-500">*</span>
                </label>
                <textarea
                    name="alasan_penolakan"
                    rows="3"
                    required
                    minlength="5"
                    placeholder="Jelaskan alasan penolakan laporan ini..."
                    class="w-full text-sm border border-gray-200 rounded-xl px-3 py-2.5 focus:outline-none focus:ring-2 focus:ring-red-300 resize-none"
                ></textarea>
            </div>

            <div class="flex justify-end gap-2 pt-2">
                <button type="button" data-modal-close class="btn-secondary btn-sm cursor-pointer">Batal</button>
                <button type="submit" class="cursor-pointer px-4 py-2 text-xs font-semibold text-white bg-red-500 hover:bg-red-600 rounded-lg transition-colors">
                    <i class="fas fa-times"></i> Tolak Laporan
                </button>
            </div>
        </form>
    </div>
</div>

{{-- MODAL C: DETAIL LAPORAN --}}
<div
    id="detailModal"
    data-modal-backdrop
    aria-hidden="true"
    role="dialog"
    aria-modal="true"
    class="fixed inset-0 z-50 hidden bg-gray-900/50 backdrop-blur-sm items-center justify-center p-4"
>
    <div class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-xl max-h-[90vh] overflow-y-auto">
        <div class="flex justify-between items-center pb-3 border-b border-gray-100 mb-4">
            <h3 class="font-bold text-gray-800 flex items-center gap-2">
                <i class="fas fa-file-alt text-blue-600"></i>
                Detail Laporan <span id="detail_kode" class="font-mono text-blue-600 text-sm"></span>
            </h3>
            <button type="button" data-modal-close aria-label="Tutup" class="cursor-pointer text-gray-400 hover:text-gray-600 text-xl">&times;</button>
        </div>

        <div class="space-y-3 text-sm">
            <div class="grid grid-cols-2 gap-3">
                <div class="bg-gray-50 rounded-xl p-3 border border-gray-100">
                    <p class="text-xs text-gray-400 font-medium">Pelapor</p>
                    <p id="detail_pelapor" class="font-semibold text-gray-700 mt-0.5">-</p>
                </div>
                <div class="bg-gray-50 rounded-xl p-3 border border-gray-100">
                    <p class="text-xs text-gray-400 font-medium">No. WhatsApp</p>
                    <p id="detail_wa" class="font-semibold text-gray-700 mt-0.5">-</p>
                </div>
            </div>

            <div class="bg-gray-50 rounded-xl p-3 border border-gray-100">
                <p class="text-xs text-gray-400 font-medium">Lokasi</p>
                <p id="detail_lokasi" class="font-semibold text-gray-700 mt-0.5">-</p>
            </div>

            <div class="bg-gray-50 rounded-xl p-3 border border-gray-100">
                <p class="text-xs text-gray-400 font-medium mb-1">Deskripsi Masalah</p>
                <p id="detail_deskripsi" class="text-gray-600 text-xs leading-relaxed">-</p>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div class="bg-gray-50 rounded-xl p-3 border border-gray-100">
                    <p class="text-xs text-gray-400 font-medium">Status</p>
                    <span id="detail_status" class="inline-block mt-0.5 text-xs font-semibold px-2 py-1 rounded-full border">-</span>
                </div>
                <div class="bg-gray-50 rounded-xl p-3 border border-gray-100">
                    <p class="text-xs text-gray-400 font-medium">Tanggal Lapor</p>
                    <p id="detail_tanggal" class="font-semibold text-gray-700 mt-0.5">-</p>
                </div>
            </div>

            {{-- Foto Bukti Pelapor --}}
            <div id="detail_foto_container" class="hidden">
                <p class="text-xs text-gray-400 font-medium mb-2">Foto Bukti</p>
                <button
                    id="detail_foto_trigger"
                    type="button"
                    data-image-viewer-trigger
                    class="relative group cursor-pointer overflow-hidden rounded-xl block focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500"
                    aria-label="Lihat foto bukti"
                >
                    <img id="detail_foto" src="" alt="Foto Bukti" class="rounded-xl max-h-48 object-cover border border-gray-200">
                    <span class="absolute inset-0 flex flex-col items-center justify-center gap-2 bg-black/40 text-white opacity-0 transition-opacity duration-200 group-hover:opacity-100 group-focus-visible:opacity-100">
                        <span class="rounded-full bg-white/20 p-3 backdrop-blur-sm">
                            <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12s3.5-6.75 9.75-6.75S21.75 12 21.75 12s-3.5 6.75-9.75 6.75S2.25 12 2.25 12Z"></path>
                                <circle cx="12" cy="12" r="3"></circle>
                            </svg>
                        </span>
                        <span class="text-xs font-semibold">Lihat Foto</span>
                    </span>
                </button>
            </div>

            {{-- Foto Bukti Kunjungan Petugas --}}
            <div id="detail_foto_inspeksi_container" class="hidden border-t border-gray-100 pt-3">
                <p class="text-xs text-gray-400 font-medium mb-2">Foto Bukti Kunjungan Petugas</p>
                <button
                    id="detail_foto_inspeksi_trigger"
                    type="button"
                    data-image-viewer-trigger
                    class="relative group cursor-pointer overflow-hidden rounded-xl block focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500"
                    aria-label="Lihat foto bukti kunjungan petugas"
                >
                    <img id="detail_foto_inspeksi" src="" alt="Foto Bukti Kunjungan Petugas" class="w-full rounded-xl max-h-48 object-cover border border-gray-200">
                    <span class="absolute inset-0 flex flex-col items-center justify-center gap-2 bg-black/40 text-white opacity-0 transition-opacity duration-200 group-hover:opacity-100 group-focus-visible:opacity-100">
                        <i class="fas fa-eye text-lg" aria-hidden="true"></i>
                        <span class="text-xs font-semibold">Lihat Foto Kunjungan</span>
                    </span>
                </button>
            </div>
        </div>

        <div class="flex justify-end mt-4">
            <button type="button" data-modal-close class="btn-secondary btn-sm cursor-pointer">Tutup</button>
        </div>
    </div>
</div>
@endsection

@section('modals')
    @include('partials.image-viewer')
@endsection

{{-- =========================================================================== --}}
{{-- 6. JAVASCRIPT (KONTROL MODAL, FILTER LANJUTAN, DAN AUTO-BUKA TAB REKAP)     --}}
{{-- =========================================================================== --}}
@section('scripts')
<script>
    // Mapping tampilan badge status untuk Modal Detail
    const STATUS_MAP = {
        menunggu:    { label: '⏳ Menunggu',    cls: 'bg-yellow-100 text-yellow-700 border-yellow-200' },
        dibaca:      { label: '👁 Dibaca',      cls: 'bg-blue-100 text-blue-700 border-blue-200' },
        diterima:    { label: '✅ Diterima',    cls: 'bg-green-100 text-green-700 border-green-200' },
        dijadwalkan: { label: '📅 Dijadwalkan', cls: 'bg-indigo-100 text-indigo-700 border-indigo-200' },
        selesai:     { label: '🎉 Selesai',     cls: 'bg-emerald-100 text-emerald-700 border-emerald-200' },
        ditolak:     { label: '❌ Ditolak',     cls: 'bg-red-100 text-red-700 border-red-200' },
    };

    const REPORT_MODAL_IDS = ['jadwalModal', 'tolakModal', 'detailModal'];

    // Fungsi buka modal
    function showModal(id) {
        const modal = document.getElementById(id);
        if (!modal) return;

        modal.classList.remove('hidden');
        modal.classList.add('flex');
        modal.setAttribute('aria-hidden', 'false');
    }

    // Fungsi tutup modal
    function hideModal(id) {
        const modal = document.getElementById(id);
        if (!modal) return;

        modal.classList.add('hidden');
        modal.classList.remove('flex');
        modal.setAttribute('aria-hidden', 'true');
    }

    // Fungsi mengisi data ke Modal Detail lalu menampilkannya
    function showReportDetail(button) {
        const report = button.dataset;

        document.getElementById('detail_kode').textContent      = report.ticket || '-';
        document.getElementById('detail_pelapor').textContent   = report.reporter || '-';
        document.getElementById('detail_wa').textContent        = report.phone || 'Tidak tersedia';
        document.getElementById('detail_lokasi').textContent    = `${report.village || '-'} RT ${report.rt || '-'} / RW ${report.rw || '-'}`;
        document.getElementById('detail_deskripsi').textContent = report.description || 'Tidak ada deskripsi.';
        document.getElementById('detail_tanggal').textContent   = report.createdAt || '-';

        // Atur badge status
        const statusEl = document.getElementById('detail_status');
        const status   = STATUS_MAP[report.status] || {
            label: report.status || '-',
            cls: 'bg-gray-100 text-gray-600 border-gray-200',
        };
        statusEl.textContent = status.label;
        statusEl.className   = 'inline-block mt-0.5 text-xs font-semibold px-2 py-1 rounded-full border ' + status.cls;

        // Tampilkan / sembunyikan Foto Bukti Laporan
        const fotoContainer = document.getElementById('detail_foto_container');
        const fotoTrigger   = document.getElementById('detail_foto_trigger');
        if (report.photoUrl) {
            document.getElementById('detail_foto').src = report.photoUrl;
            fotoTrigger.dataset.imageUrl               = report.photoUrl;
            fotoTrigger.dataset.imageCaption           = 'Foto bukti laporan ' + (report.ticket || '');
            fotoContainer.classList.remove('hidden');
        } else {
            fotoContainer.classList.add('hidden');
            fotoTrigger.removeAttribute('data-image-url');
            fotoTrigger.removeAttribute('data-image-caption');
        }

        // Tampilkan / sembunyikan Foto Bukti Kunjungan Petugas
        const visitPhotoContainer = document.getElementById('detail_foto_inspeksi_container');
        const visitPhotoTrigger   = document.getElementById('detail_foto_inspeksi_trigger');
        if (report.inspectionPhotoUrl) {
            document.getElementById('detail_foto_inspeksi').src = report.inspectionPhotoUrl;
            visitPhotoTrigger.dataset.imageUrl                  = report.inspectionPhotoUrl;
            visitPhotoTrigger.dataset.imageCaption              = 'Foto bukti kunjungan petugas ' + (report.ticket || '');
            visitPhotoContainer.classList.remove('hidden');
        } else {
            visitPhotoContainer.classList.add('hidden');
            visitPhotoTrigger.removeAttribute('data-image-url');
            visitPhotoTrigger.removeAttribute('data-image-caption');
        }

        showModal('detailModal');
    }

    // Event Listener klik global (Modal, Tombol Aksi, Clear Search, Toggle Filter)
    document.addEventListener('click', (event) => {
        if (!(event.target instanceof Element)) return;

        // 1. Klik tombol aksi di tabel (Detail / Jadwalkan / Tolak)
        const actionButton = event.target.closest('[data-action]');
        if (actionButton) {
            switch (actionButton.dataset.action) {
                case 'report-detail':
                    showReportDetail(actionButton);
                    break;

                case 'report-schedule': {
                    const form = document.getElementById('jadwalForm');
                    form.reset();
                    form.action = actionButton.dataset.url;
                    document.getElementById('jadwal_kode_tiket').textContent = actionButton.dataset.ticket || '';
                    showModal('jadwalModal');
                    break;
                }

                case 'report-reject': {
                    const form = document.getElementById('tolakForm');
                    form.action = actionButton.dataset.url;
                    form.elements.namedItem('alasan_penolakan').value = '';
                    document.getElementById('tolak_kode_tiket').textContent = actionButton.dataset.ticket || '';
                    showModal('tolakModal');
                    break;
                }
            }
        }

        // 2. Klik tombol 'x' di kotak pencarian
        const clearSearchButton = event.target.closest('[data-clear-search]');
        if (clearSearchButton) {
            const form  = clearSearchButton.closest('form');
            const query = form?.elements.namedItem('q');
            if (form && query) {
                query.value = '';
                form.requestSubmit();
            }
        }

        // 3. Klik tombol buka/tutup Filter Lanjutan
        const filterButton = event.target.closest('[data-toggle-advanced-filter]');
        if (filterButton) {
            const panel = document.getElementById(`advanced-panel-${filterButton.dataset.toggleAdvancedFilter}`);
            if (panel) {
                const isOpen = panel.classList.contains('hidden');
                panel.classList.toggle('hidden', !isOpen);
                filterButton.setAttribute('aria-expanded', String(isOpen));
                filterButton.querySelector('[data-advanced-filter-icon]')?.classList.toggle('rotate-180', isOpen);
            }
        }

        // 4. Klik tombol tutup modal atau area luar (backdrop)
        const closeButton = event.target.closest('[data-modal-close]');
        if (closeButton) {
            const modal = closeButton.closest('[data-modal-backdrop]');
            if (modal) hideModal(modal.id);
        }

        if (event.target.matches('[data-modal-backdrop]')) {
            hideModal(event.target.id);
        }
    });

    // Inisialisasi date-picker jadwal
    window.setupScheduleCalendars();

    // Tutup semua modal saat tombol Escape ditekan
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            REPORT_MODAL_IDS.forEach(hideModal);
        }
    });

    // Jika URL memiliki ?tab=rekap, otomatis klik Tab 2 setelah halaman selesai dimuat
    @if (request('tab') === 'rekap')
        document.addEventListener('DOMContentLoaded', () => {
            setTimeout(() => {
                document.getElementById('tab-btn-rekap')?.click();
            }, 50);
        });
    @endif
</script>
@endsection
