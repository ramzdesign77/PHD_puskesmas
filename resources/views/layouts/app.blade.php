<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="OtterSan - Sistem Informasi Manajemen Kesehatan Lingkungan Puskesmas Sumbersari">
    <title>@yield('title', 'Dashboard') — OtterSan</title>
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/logo-puskesmas.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700&family=Poppins:wght@500;600;700&family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..24,400..600,0..1,-25..0&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        .material-symbols-outlined { font-variation-settings: "FILL" 0, "wght" 400, "GRAD" 0, "opsz" 22; }

        @page {
            size: A4 portrait;
            margin: 15mm 18mm 18mm 18mm;
        }

        .print-report {
            display: none;
        }

        @media print {
            html,
            body {
                width: auto !important;
                height: auto !important;
                min-height: 0 !important;
                margin: 0 !important;
                background: #ffffff !important;
            }

            body {
                color: #111827 !important;
                font-family: "Times New Roman", Georgia, "Segoe UI", serif !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }

            #app-shell,
            #app-content {
                display: block !important;
                width: auto !important;
                height: auto !important;
                min-width: 0 !important;
                min-height: 0 !important;
                margin: 0 !important;
                padding: 0 !important;
                overflow: visible !important;
                background: #ffffff !important;
            }

            #app-main {
                display: block !important;
                width: auto !important;
                height: auto !important;
                min-height: 0 !important;
                margin: 0 !important;
                padding: 0 !important;
                overflow: visible !important;
                background: #ffffff !important;
            }

            .screen-report,
            .print-hidden,
            [data-image-viewer-trigger] {
                display: none !important;
            }

            .print-report {
                display: block !important;
                width: 100%;
                color: #111827;
                font-family: "Times New Roman", Georgia, "Segoe UI", serif;
                font-size: 10.5pt;
                line-height: 1.4;
            }

            .print-report *,
            .print-report *::before,
            .print-report *::after {
                box-sizing: border-box;
            }

            .print-report__header,
            .print-report__signatures,
            .print-report__photo {
                break-inside: avoid;
                page-break-inside: avoid;
            }

            .print-report__letterhead {
                display: flex;
                align-items: center;
                justify-content: center;
                gap: 16px;
                min-height: 28mm;
                text-align: center;
            }

            .print-report__logo {
                width: 22mm;
                height: 22mm;
                object-fit: contain;
            }

            .print-report__institution {
                flex: 1;
            }

            .print-report__institution-line,
            .print-report__institution-address {
                margin: 0;
                font-size: 9pt;
            }

            .print-report__institution-name {
                margin: 2px 0;
                font-size: 16pt;
                font-weight: 700;
                letter-spacing: 0.04em;
            }

            .print-report__rule {
                height: 2px;
                margin: 4mm 0 5mm;
                background: #111827;
            }

            .print-report__title {
                margin: 0;
                font-size: 14pt;
                font-weight: 700;
                text-align: center;
                break-after: avoid;
                page-break-after: avoid;
            }

            .print-report__subtitle {
                margin: 2mm 0 6mm;
                font-size: 10pt;
                text-align: center;
            }

            .print-report__section {
                margin: 0 0 5mm;
            }

            .print-report__section-title {
                margin: 0 0 2mm;
                font-size: 10.5pt;
                font-weight: 700;
                break-after: avoid;
                page-break-after: avoid;
            }

            .print-report__table {
                width: 100%;
                border-collapse: collapse;
                page-break-inside: auto;
            }

            .print-report__table thead {
                display: table-header-group;
            }

            .print-report__table tr {
                break-inside: avoid;
                page-break-inside: avoid;
            }

            .print-report__table th,
            .print-report__table td {
                border: 1px solid #6b7280;
                padding: 5px 7px;
                vertical-align: top;
            }

            .print-report__table th {
                background: #f3f4f6 !important;
                font-weight: 700;
            }

            .print-report__number,
            .print-report__score {
                width: 12mm;
                text-align: center;
                white-space: nowrap;
            }

            .print-report__answer {
                width: 18mm;
                text-align: center;
                white-space: nowrap;
            }

            .print-report__text {
                margin: 0;
                white-space: pre-line;
            }

            .print-report__label {
                margin: 3mm 0 1mm;
                font-weight: 700;
            }

            .print-report__photo img {
                max-width: 100%;
                max-height: 80mm;
                object-fit: contain;
            }

            .print-report__signatures {
                margin-top: 8mm;
                text-align: center;
                break-inside: avoid;
                page-break-inside: avoid;
            }

            .print-report__signature-date {
                margin: 0 0 4mm;
                text-align: right;
            }

            .print-report__signature-grid {
                display: grid;
                grid-template-columns: 1fr 1fr;
                gap: 12mm;
            }

            .print-report__signature-grid p {
                margin: 0;
            }

            .print-report__signature-space {
                height: 22mm;
            }

            .print-report__signature-name {
                font-weight: 700;
                text-decoration: underline;
            }
        }
    </style>
    @yield('styles')
</head>
<body class="h-full print:h-auto print:bg-white" x-data="{ sidebarOpen: true, mobileMenuOpen: false }">

<div id="app-shell" class="flex h-screen w-screen min-w-[100vw] overflow-hidden print:h-auto print:w-auto print:min-w-0 print:overflow-visible print:p-0 print:m-0 print:bg-white">

    {{-- ═══════════════════════════════════════════ --}}
    {{--  SIDEBAR                                    --}}
    {{-- ═══════════════════════════════════════════ --}}
    {{-- Desktop Sidebar --}}
    <aside class="water-sidebar print:hidden hidden shrink-0 md:flex flex-col bg-white shadow-lg transition-all duration-300 z-30"
           :class="sidebarOpen ? 'w-64' : 'w-20'">

        {{-- Logo --}}
        <div class="sidebar-brand flex items-center gap-3 px-5 py-5 border-b border-gray-100">
            <div x-show="!sidebarOpen" class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white p-1 shadow-md">
                <img src="{{ asset('images/logo-puskesmas.png') }}" alt="Logo OtterSan" class="h-full w-full object-contain">
            </div>
            <div x-show="sidebarOpen" x-transition.opacity class="overflow-hidden">
                <img src="{{ asset('images/logo-teks-ottersan.png') }}" alt="OtterSan" class="h-auto w-full max-w-[190px] object-contain">
                <p class="text-gray-400 text-xs">Puskesmas Sumbersari</p>
            </div>
        </div>

        {{-- Navigation --}}
        <nav class="flex-1 px-3 py-4 space-y-1 overflow-y-auto">
            <div x-show="sidebarOpen" x-transition.opacity class="px-3 pb-2">
                <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider">Menu Utama</p>
            </div>

            {{-- Dashboard --}}
            <a href="{{ route('dashboard') }}" id="nav-dashboard"
               class="sidebar-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                <span class="sidebar-icon"><i class="fas fa-th-large"></i></span>
                <span x-show="sidebarOpen" x-transition.opacity>Dashboard</span>
            </a>

            {{-- Laporan --}}
            <a href="{{ route('reports.index') }}" id="nav-reports"
               class="sidebar-link {{ request()->routeIs('reports.*') ? 'active' : '' }}">
                <span class="sidebar-icon"><i class="fas fa-file-alt"></i></span>
                <span x-show="sidebarOpen" x-transition.opacity>
                    @if(session('role') === 'citizen')   Kirim Laporan
                    @elseif(session('role') === 'officer') Data Laporan
                    @else Rekap Laporan
                    @endif
                </span>
            </a>

            {{-- Edukasi untuk masyarakat dan petugas --}}
            @if(session('role') !== 'admin')
            <a href="{{ route('education.index') }}" id="nav-education"
               class="sidebar-link {{ request()->routeIs('education.index') ? 'active' : '' }}">
                <span class="sidebar-icon"><i class="fas fa-book-open"></i></span>
                <span x-show="sidebarOpen" x-transition.opacity>Edukasi Kesehatan</span>
            </a>
            @endif

            {{-- Jadwal --}}
            <a href="{{ route('schedules.index') }}" id="nav-schedules"
               class="sidebar-link {{ request()->routeIs('schedules.*') ? 'active' : '' }}">
                <span class="sidebar-icon"><i class="fas fa-calendar-alt"></i></span>
                <span x-show="sidebarOpen" x-transition.opacity>
                    @if(session('role') === 'citizen')   Jadwal Kunjungan
                    @elseif(session('role') === 'officer') Jadwal Saya
                    @else Kelola Jadwal
                    @endif
                </span>
            </a>

            {{-- Admin-only links --}}
            @if(session('role') === 'admin')
            <div x-show="sidebarOpen" x-transition.opacity class="px-3 pt-4 pb-2">
                <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider">Manajemen</p>
            </div>
            <a href="{{ route('users.index') }}" class="sidebar-link {{ request()->routeIs('users.*') ? 'active' : '' }}">
                <span class="sidebar-icon"><i class="fas fa-users-cog"></i></span>
                <span x-show="sidebarOpen" x-transition.opacity>Manajemen Petugas</span>
            </a>
            <a href="{{ route('warga.index') }}" class="sidebar-link {{ request()->routeIs('warga.*') ? 'active' : '' }}">
                <span class="sidebar-icon"><i class="fas fa-users"></i></span>
                <span x-show="sidebarOpen" x-transition.opacity>Manajemen Warga</span>
            </a>
            <a href="{{ route('education.manage') }}" class="sidebar-link {{ request()->routeIs('education.manage') ? 'active' : '' }}">
                <span class="sidebar-icon"><i class="fas fa-book-medical"></i></span>
                <span x-show="sidebarOpen" x-transition.opacity>Manajemen Edukasi</span>
            </a>

            @endif
        </nav>

        {{-- User Info Bottom --}}
        <div x-show="sidebarOpen" class="mt-auto border-t border-gray-100 p-4">
            <div class="flex w-full items-center gap-3 rounded-xl border border-slate-200 bg-slate-50 p-3 shadow-sm">
                <div class="medical-gradient flex h-10 w-10 shrink-0 items-center justify-center overflow-hidden rounded-xl text-white shadow-md">
                    @if(session('role') === 'admin')
                        <img src="{{ asset('images/profil-admin.jpg') }}" alt="Foto profil {{ session('user_name', 'Administrator') }}" class="h-full w-full object-cover">
                    @else
                        <span class="text-sm font-bold">
                            {{ strtoupper(substr(session('user_name', 'U'), 0, 1)) }}
                        </span>
                    @endif
                </div>
                <div class="min-w-0 flex-1">
                    <p class="truncate text-sm font-semibold text-gray-800">{{ session('user_name', 'User') }}</p>
                    <p class="truncate text-xs text-gray-400">
                        @if(session('role') === 'citizen') Masyarakat
                        @elseif(session('role') === 'officer') Petugas Kesling
                        @else Kepala Puskesmas
                        @endif
                    </p>
                </div>
            </div>
        </div>

        {{-- Collapse Toggle --}}
        <button @click="sidebarOpen = !sidebarOpen" id="sidebar-toggle"
                class="p-3 border-t border-gray-100 text-gray-400 hover:text-medical-red hover:bg-gray-50 transition-colors">
            <i class="fas" :class="sidebarOpen ? 'fa-chevron-left' : 'fa-chevron-right'"></i>
        </button>
    </aside>

    {{-- Mobile Overlay --}}
    <div x-show="mobileMenuOpen" x-transition.opacity
         @click="mobileMenuOpen = false"
         class="fixed inset-0 bg-black/50 z-40 md:hidden print:hidden"></div>

    {{-- Mobile Sidebar --}}
    <aside x-show="mobileMenuOpen"
           x-transition:enter="transition transform duration-300"
           x-transition:enter-start="-translate-x-full"
           x-transition:enter-end="translate-x-0"
           x-transition:leave="transition transform duration-300"
           x-transition:leave-start="translate-x-0"
           x-transition:leave-end="-translate-x-full"
           class="water-sidebar print:hidden fixed left-0 top-0 bottom-0 w-72 bg-white shadow-2xl z-50 md:hidden flex flex-col">

           <div class="sidebar-brand flex items-center gap-3 px-5 py-5 border-b border-gray-100">
               <div class="min-w-0 flex-1">
                   <img src="{{ asset('images/logo-teks-ottersan.png') }}" alt="OtterSan" class="h-auto w-full max-w-[190px] object-contain">
                   <p class="text-gray-400 text-xs">Puskesmas Sumbersari</p>
               </div>
            <button @click="mobileMenuOpen = false" class="ml-auto text-gray-400 hover:text-red-500">
                <i class="fas fa-times"></i>
            </button>
        </div>

        <nav class="flex-1 px-3 py-4 space-y-1 overflow-y-auto">
            <a href="{{ route('dashboard') }}" class="sidebar-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                <span class="sidebar-icon"><i class="fas fa-th-large"></i></span> Dashboard
            </a>
            <a href="{{ route('reports.index') }}" class="sidebar-link {{ request()->routeIs('reports.*') ? 'active' : '' }}">
                <span class="sidebar-icon"><i class="fas fa-file-alt"></i></span>
                @if(session('role') === 'citizen') Kirim Laporan @elseif(session('role') === 'officer') Data Laporan @else Rekap Laporan @endif
            </a>
            @if(session('role') !== 'admin')
            <a href="{{ route('education.index') }}" class="sidebar-link {{ request()->routeIs('education.*') ? 'active' : '' }}">
                <span class="sidebar-icon"><i class="fas fa-book-open"></i></span> Edukasi Kesehatan
            </a>
            @endif
            @if(session('role') === 'admin')
            <a href="{{ route('users.index') }}" class="sidebar-link {{ request()->routeIs('users.*') ? 'active' : '' }}">
                <span class="sidebar-icon"><i class="fas fa-users-cog"></i></span> Manajemen Petugas
            </a>
            <a href="{{ route('warga.index') }}" class="sidebar-link {{ request()->routeIs('warga.*') ? 'active' : '' }}">
                <span class="sidebar-icon"><i class="fas fa-users"></i></span> Manajemen Warga
            </a>
            <a href="{{ route('education.manage') }}" class="sidebar-link {{ request()->routeIs('education.manage') ? 'active' : '' }}">
                <span class="sidebar-icon"><i class="fas fa-book-medical"></i></span> Manajemen Edukasi
            </a>
            @endif
            <a href="{{ route('schedules.index') }}" class="sidebar-link {{ request()->routeIs('schedules.*') ? 'active' : '' }}">
                <span class="sidebar-icon"><i class="fas fa-calendar-alt"></i></span>
                @if(session('role') === 'citizen') Jadwal Kunjungan @elseif(session('role') === 'officer') Jadwal Saya @else Kelola Jadwal @endif
            </a>
        </nav>
    </aside>

    {{-- ═══════════════════════════════════════════ --}}
    {{--  MAIN CONTENT AREA                          --}}
    {{-- ═══════════════════════════════════════════ --}}
    <div id="app-content" class="flex min-w-0 flex-1 flex-col overflow-hidden print:h-auto print:min-h-0 print:overflow-visible print:bg-white">

        {{-- TOP NAVBAR --}}
        <header class="navbar-glass sticky top-0 z-20 flex items-center justify-between px-4 md:px-6 py-3 print:hidden">
            {{-- Left: Hamburger + Page Title --}}
            <div class="flex items-center gap-3">
                <button @click="mobileMenuOpen = !mobileMenuOpen" id="mobile-menu-btn"
                        class="md:hidden p-2 rounded-lg text-gray-500 hover:bg-gray-100 transition-colors">
                    <i class="fas fa-bars text-lg"></i>
                </button>
                <div>
                    <h2 class="font-heading font-bold text-gray-800 text-lg md:text-xl leading-tight">@yield('page-title', 'Dashboard')</h2>
                    <p class="text-xs text-gray-400 hidden md:block">@yield('page-subtitle', 'Selamat datang di OtterSan Puskesmas Sumbersari')</p>
                </div>
            </div>

            {{-- Right: Notifications + Role Badge + Logout --}}
            <div class="flex items-center gap-2 md:gap-4">

                {{-- Role Badge --}}
                <div class="hidden md:flex items-center gap-2 px-3 py-1.5 rounded-xl
                    {{ session('role') === 'citizen' ? 'role-badge-citizen' : (session('role') === 'officer' ? 'role-badge-officer' : 'role-badge-admin') }}">
                    <i class="fas
                        {{ session('role') === 'citizen' ? 'fa-user' : (session('role') === 'officer' ? 'fa-user-md' : 'fa-user-shield') }}
                        text-xs"></i>
                    <span class="text-xs font-semibold">
                        @if(session('role') === 'citizen') Masyarakat
                        @elseif(session('role') === 'officer') Petugas Kesling
                        @else Kepala Puskesmas
                        @endif
                    </span>
                </div>

                {{-- Logout --}}
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" id="btn-logout"
                            class="flex items-center gap-2 px-3 py-2 rounded-xl text-gray-500 hover:bg-red-500 hover:text-medical-light transition-colors text-sm font-medium">
                        <i class="fas fa-sign-out-alt"></i>
                        <span class="hidden md:inline">Logout</span>
                    </button>
                </form>
            </div>
        </header>

        {{-- Flash Messages --}}
        @if($errors->any())
        <div class="mx-4 md:mx-6 mt-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800 print:hidden" role="alert" aria-live="assertive">
            <p class="mb-1 font-semibold">Periksa kembali isian berikut:</p>
            <ul class="list-disc space-y-1 pl-5">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
        @endif
        @if(session('success'))
        <div class="mx-4 md:mx-6 mt-4 print:hidden" x-data="{ show: true }" x-show="show" x-transition
             x-init="setTimeout(() => show = false, 5000)">
            <div class="water-alert flex items-center gap-3 bg-green-50 border border-green-200 text-green-800 px-4 py-3 rounded-xl">
                <i class="fas fa-check-circle text-green-500"></i>
                <p class="text-sm font-medium flex-1">{{ session('success') }}</p>
                <button @click="show = false" class="text-green-400 hover:text-green-600"><i class="fas fa-times"></i></button>
            </div>
        </div>
        @endif

        @if(session('error'))
        <div class="mx-4 md:mx-6 mt-4 print:hidden" x-data="{ show: true }" x-show="show" x-transition>
            <div class="water-alert flex items-center gap-3 bg-red-50 border border-red-200 text-red-800 px-4 py-3 rounded-xl">
                <i class="fas fa-exclamation-circle text-red-500"></i>
                <p class="text-sm font-medium flex-1">{{ session('error') }}</p>
                <button @click="show = false" class="text-red-400 hover:text-red-600"><i class="fas fa-times"></i></button>
            </div>
        </div>
        @endif

        @if(session('inactive_logout_warning'))
        <div class="inactive-account-modal-overlay fixed inset-0 flex items-center justify-center bg-gray-950/60 p-4 backdrop-blur-sm print:hidden"
             x-data="{ show: true }"
             x-show="show"
             x-transition>
            <div class="w-full max-w-md rounded-2xl border-2 border-medical-red bg-white shadow-2xl"
                 role="alertdialog"
                 aria-modal="true"
                 aria-labelledby="inactive-account-title">
                <div class="bg-medical-light px-6 py-5 text-center border-b border-red-200">
                    <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-white text-medical-red shadow-sm">
                        <i class="fas fa-exclamation-triangle text-2xl"></i>
                    </div>
                    <h2 id="inactive-account-title" class="mt-4 text-lg font-bold text-gray-900">Akun Nonaktif</h2>
                </div>
                <div class="p-6 text-center">
                    <p class="text-sm leading-6 text-gray-600">{{ session('inactive_logout_warning') }}</p>
                    <p class="mt-3 text-xs text-gray-500">Aktifkan akun melalui Manajemen Akun sebelum dapat melakukan logout.</p>
                    <button type="button"
                            @click="show = false"
                            class="mt-6 inline-flex items-center justify-center gap-2 rounded-xl bg-medical-red px-5 py-3 text-sm font-semibold text-white shadow-md transition hover:bg-medical-dark">
                        <i class="fas fa-times-circle"></i>
                        Tutup
                    </button>
                </div>
            </div>
        </div>
        @endif

        {{-- Page Content --}}
        <main id="app-main" class="w-full min-w-0 flex-1 overflow-y-auto p-4 md:p-6 fade-in print:overflow-visible print:h-auto print:p-0 print:m-0 print:bg-white">
            @yield('content')
        </main>

        {{-- Footer --}}
        <footer class="border-t border-gray-100 bg-white px-6 py-3 print:hidden">
            <p class="text-xs text-gray-400 text-center">
                &copy; {{ date('Y') }} OtterSan — Puskesmas Sumbersari, Dinas Kesehatan Kabupaten
            </p>
        </footer>
    </div>
</div>

<script>
window.setupScheduleCalendars = function () {
    const today = new Date();
    today.setHours(0, 0, 0, 0);
    const currentMonth = new Date(today.getFullYear(), today.getMonth(), 1);
    const dateKey = date => `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`;
    const parseDateKey = value => {
        const [year, month, day] = value.split('-').map(Number);
        return new Date(year, month - 1, day);
    };

    document.querySelectorAll('[data-schedule-calendar]').forEach(calendar => {
        const form = calendar.closest('form');
        const operatorField = form.elements.namedItem('id_operator');
        const dateField = form.elements.namedItem('tanggal_kunjungan');
        const toggle = calendar.querySelector('[data-calendar-toggle]');
        const popup = calendar.querySelector('[data-calendar-popup]');
        const monthLabel = calendar.querySelector('[data-calendar-month]');
        const dayGrid = calendar.querySelector('[data-calendar-grid]');
        const message = calendar.querySelector('[data-calendar-message]');
        const selectedLabel = calendar.querySelector('[data-calendar-selected]');
        const previousButton = calendar.querySelector('[data-calendar-prev]');
        const nextButton = calendar.querySelector('[data-calendar-next]');
        let visibleMonth = new Date(currentMonth);
        let unavailableDates = new Set();
        let requestId = 0;
        let loading = false;
        let loadFailed = false;

        const setMessage = (text, color = 'text-gray-500') => {
            message.textContent = text;
            message.className = `mt-1 text-xs ${color}`;
        };

        const render = () => {
            monthLabel.textContent = new Intl.DateTimeFormat('id-ID', {
                month: 'long',
                year: 'numeric',
            }).format(visibleMonth);

            previousButton.disabled = visibleMonth <= currentMonth;
            previousButton.classList.toggle('opacity-40', previousButton.disabled);
            toggle.disabled = !operatorField.value;
            toggle.classList.toggle('cursor-not-allowed', toggle.disabled);

            if (!operatorField.value) {
                selectedLabel.textContent = 'Pilih petugas terlebih dahulu';
            } else if (dateField.value) {
                selectedLabel.textContent = new Intl.DateTimeFormat('id-ID', {
                    day: 'numeric',
                    month: 'long',
                    year: 'numeric',
                }).format(parseDateKey(dateField.value));
            } else {
                selectedLabel.textContent = 'Pilih tanggal kunjungan';
            }

            dayGrid.replaceChildren();
            const firstWeekday = (visibleMonth.getDay() + 6) % 7;
            for (let index = 0; index < firstWeekday; index++) {
                const blank = document.createElement('span');
                blank.setAttribute('aria-hidden', 'true');
                dayGrid.append(blank);
            }

            const daysInMonth = new Date(visibleMonth.getFullYear(), visibleMonth.getMonth() + 1, 0).getDate();
            for (let day = 1; day <= daysInMonth; day++) {
                const date = new Date(visibleMonth.getFullYear(), visibleMonth.getMonth(), day);
                const value = dateKey(date);
                const isBooked = unavailableDates.has(value);
                const isPast = date < today;
                const isSelected = dateField.value === value;
                const dayButton = document.createElement('button');

                dayButton.type = 'button';
                dayButton.textContent = day;
                dayButton.setAttribute('aria-pressed', String(isSelected));
                dayButton.disabled = !operatorField.value || loading || isPast || isBooked;
                dayButton.className = 'flex h-8 w-8 items-center justify-center rounded-full text-xs transition-colors';

                if (isSelected) {
                    dayButton.classList.add('bg-blue-600', 'font-semibold', 'text-white');
                } else if (isBooked) {
                    dayButton.classList.add('cursor-not-allowed', 'bg-red-50', 'text-red-400');
                    dayButton.title = 'Petugas sudah memiliki jadwal pada tanggal ini';
                } else if (isPast || !operatorField.value || loading) {
                    dayButton.classList.add('cursor-not-allowed', 'text-gray-300');
                } else {
                    dayButton.classList.add('text-gray-700', 'hover:bg-blue-50', 'hover:text-blue-700');
                }

                dayButton.addEventListener('click', () => {
                    dateField.value = value;
                    popup.hidden = true;
                    toggle.setAttribute('aria-expanded', 'false');
                    setMessage(loadFailed
                        ? 'Tanggal akan tetap divalidasi saat jadwal disimpan.'
                        : 'Tanggal merah sudah memiliki jadwal petugas.');
                    render();
                });
                dayGrid.append(dayButton);
            }

            if (loading) {
                setMessage('Memuat tanggal jadwal petugas...', 'text-blue-600');
            } else if (loadFailed) {
                setMessage('Daftar tanggal tidak dapat dimuat; server tetap memvalidasi jadwal.', 'text-amber-700');
            } else if (!operatorField.value) {
                setMessage('Pilih petugas untuk melihat tanggal yang sudah terisi.');
            } else {
                setMessage('Tanggal merah sudah memiliki jadwal petugas.');
            }
        };

        const loadUnavailableDates = async () => {
            const currentRequestId = ++requestId;
            unavailableDates = new Set();
            loadFailed = false;

            if (!operatorField.value) {
                loading = false;
                render();
                return;
            }

            loading = true;
            render();
            const params = new URLSearchParams({
                id_operator: operatorField.value,
                month: `${visibleMonth.getFullYear()}-${String(visibleMonth.getMonth() + 1).padStart(2, '0')}`,
            });
            if (calendar.dataset.exceptId) {
                params.set('except_id', calendar.dataset.exceptId);
            }

            try {
                const response = await fetch(`${calendar.dataset.datesUrl}?${params}`, {
                    headers: { Accept: 'application/json' },
                });
                if (!response.ok) {
                    throw new Error('Unavailable dates request failed.');
                }

                const result = await response.json();
                if (currentRequestId !== requestId) {
                    return;
                }

                unavailableDates = new Set(result.dates);
                if (dateField.value && unavailableDates.has(dateField.value)) {
                    dateField.value = '';
                }
            } catch {
                if (currentRequestId !== requestId) {
                    return;
                }
                loadFailed = true;
            } finally {
                if (currentRequestId === requestId) {
                    loading = false;
                    render();
                }
            }
        };

        toggle.addEventListener('click', () => {
            popup.hidden = !popup.hidden;
            toggle.setAttribute('aria-expanded', String(!popup.hidden));
        });
        previousButton.addEventListener('click', () => {
            visibleMonth = new Date(visibleMonth.getFullYear(), visibleMonth.getMonth() - 1, 1);
            loadUnavailableDates();
        });
        nextButton.addEventListener('click', () => {
            visibleMonth = new Date(visibleMonth.getFullYear(), visibleMonth.getMonth() + 1, 1);
            loadUnavailableDates();
        });
        operatorField.addEventListener('change', () => {
            dateField.value = '';
            visibleMonth = new Date(currentMonth);
            loadUnavailableDates();
        });
        form.addEventListener('submit', event => {
            if (!dateField.value || unavailableDates.has(dateField.value)) {
                event.preventDefault();
                setMessage('Pilih tanggal yang masih tersedia.', 'text-red-600');
                toggle.focus();
                popup.hidden = false;
                toggle.setAttribute('aria-expanded', 'true');
            }
        });
        form.addEventListener('reset', () => {
            requestId++;
            unavailableDates = new Set();
            popup.hidden = true;
            toggle.setAttribute('aria-expanded', 'false');
            window.setTimeout(() => {
                visibleMonth = dateField.value ? new Date(parseDateKey(dateField.value).getFullYear(), parseDateKey(dateField.value).getMonth(), 1) : new Date(currentMonth);
                loadUnavailableDates();
            }, 0);
        });
        document.addEventListener('click', event => {
            if (!calendar.contains(event.target)) {
                popup.hidden = true;
                toggle.setAttribute('aria-expanded', 'false');
            }
        });

        form.scheduleCalendar = {
            setDate(value) {
                dateField.value = value;
                if (value) {
                    const selectedDate = parseDateKey(value);
                    visibleMonth = new Date(selectedDate.getFullYear(), selectedDate.getMonth(), 1);
                }
                loadUnavailableDates();
            },
        };

        render();
        loadUnavailableDates();
    });
};
</script>
<div class="print:hidden">
    @yield('modals')
</div>
@yield('scripts')
<script>
const allowedFilterSearchCharacter = /[\p{L}\p{N}\s-]/u;
const cleanFilterSearchValue = value => value.replace(/[^\p{L}\p{N}\s-]/gu, '');

document.querySelectorAll('[data-search-safe]').forEach(input => {
    input.addEventListener('keydown', event => {
        if (event.key.length === 1 && !allowedFilterSearchCharacter.test(event.key)) {
            event.preventDefault();
        }
    });

    input.addEventListener('input', () => {
        const cleanedValue = cleanFilterSearchValue(input.value);
        if (input.value !== cleanedValue) {
            const cursorPosition = input.selectionStart;
            const cleanedCursorPosition = cleanFilterSearchValue(input.value.slice(0, cursorPosition)).length;
            input.value = cleanedValue;
            input.setSelectionRange(cleanedCursorPosition, cleanedCursorPosition);
        }
    });

    input.addEventListener('paste', event => {
        const pastedValue = event.clipboardData?.getData('text') ?? '';
        const cleanedValue = cleanFilterSearchValue(pastedValue);
        if (cleanedValue !== pastedValue) {
            event.preventDefault();
            input.setRangeText(cleanedValue, input.selectionStart, input.selectionEnd, 'end');
            input.dispatchEvent(new Event('input', { bubbles: true }));
        }
    });
});

const allowedPlainTextCharacter = /[\p{L}\p{N}\s]/u;
const cleanPlainTextValue = value => value.replace(/[^\p{L}\p{N}\s]/gu, '');

document.querySelectorAll('[data-plain-text]').forEach(input => {
    input.addEventListener('keydown', event => {
        if (event.key.length === 1 && !allowedPlainTextCharacter.test(event.key)) {
            event.preventDefault();
        }
    });

    input.addEventListener('input', () => {
        const cleanedValue = cleanPlainTextValue(input.value);
        if (input.value !== cleanedValue) {
            const cursorPosition = input.selectionStart;
            const cleanedCursorPosition = cleanPlainTextValue(input.value.slice(0, cursorPosition)).length;
            input.value = cleanedValue;
            input.setSelectionRange(cleanedCursorPosition, cleanedCursorPosition);
        }
    });

    input.addEventListener('paste', event => {
        const pastedValue = event.clipboardData?.getData('text') ?? '';
        const cleanedValue = cleanPlainTextValue(pastedValue);
        if (cleanedValue !== pastedValue) {
            event.preventDefault();
            input.setRangeText(cleanedValue, input.selectionStart, input.selectionEnd, 'end');
            input.dispatchEvent(new Event('input', { bubbles: true }));
        }
    });
});

const characterFilters = {
    letters: {
        allowed: /[\p{L}\s]/u,
        invalid: /[^\p{L}\s]/gu,
    },
    digits: {
        allowed: /[0-9]/u,
        invalid: /[^0-9]/gu,
    },
    alphanumeric: {
        allowed: /[\p{L}\p{N}\s]/u,
        invalid: /[^\p{L}\p{N}\s]/gu,
    },
};

const getCharacterFilterInput = target => target instanceof Element
    ? target.closest('[data-character-filter]')
    : null;

document.addEventListener('keydown', event => {
    const input = getCharacterFilterInput(event.target);
    const filter = input ? characterFilters[input.dataset.characterFilter] : null;
    if (filter && event.key.length === 1 && !filter.allowed.test(event.key)) {
        event.preventDefault();
    }
});

document.addEventListener('input', event => {
    const input = getCharacterFilterInput(event.target);
    const filter = input ? characterFilters[input.dataset.characterFilter] : null;
    if (!filter) {
        return;
    }

    const cleanedValue = input.value.replace(filter.invalid, '');
    if (input.value !== cleanedValue) {
        const cursorPosition = input.selectionStart;
        const cleanedCursorPosition = input.value.slice(0, cursorPosition).replace(filter.invalid, '').length;
        input.value = cleanedValue;
        input.setSelectionRange(cleanedCursorPosition, cleanedCursorPosition);
    }
});

document.addEventListener('paste', event => {
    const input = getCharacterFilterInput(event.target);
    const filter = input ? characterFilters[input.dataset.characterFilter] : null;
    if (!filter) {
        return;
    }

    const pastedValue = event.clipboardData?.getData('text') ?? '';
    const cleanedValue = pastedValue.replace(filter.invalid, '');
    if (cleanedValue !== pastedValue) {
        event.preventDefault();
        input.setRangeText(cleanedValue, input.selectionStart, input.selectionEnd, 'end');
        input.dispatchEvent(new Event('input', { bubbles: true }));
    }
});
</script>
</body>
</html>
