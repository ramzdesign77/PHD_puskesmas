@php
    $inspectionDate = $inspection->tanggal_inspeksi?->translatedFormat('d F Y') ?? '-';
    $riskLabel = $inspection->label_kategori_risiko ?? '-';
    $facilityLabel = match ($inspection->jenis_sarana_air) {
        'sumur_gali' => 'Sumur Gali',
        'sumur_bor' => 'Sumur Bor',
        'mata_air' => 'Mata Air',
        'perpipaan' => 'Perpipaan',
        default => ucwords(str_replace(['_', '-'], ' ', $inspection->jenis_sarana_air ?? '-')),
    };
    $categoryLabel = match ($inspection->kategori_ikl) {
        'sarang_nyamuk_dbd' => 'Sarang Nyamuk DBD',
        'jamban_limbah_stbm' => 'Jamban & Limbah (STBM)',
        'air_sumur_keruh_berbau' => 'Air Sumur Keruh / Berbau',
        'sumur_gali' => 'Sumur Gali',
        'sumur_bor' => 'Sumur Bor',
        default => ucwords(str_replace(['_', '-'], ' ', $inspection->kategori_ikl ?? '-')),
    };
    $reportLocation = $report?->desa?->nama_desa
        ? $report->desa->nama_desa.' / RT '.($report->rt ?? '-').' / RW '.($report->rw ?? '-')
        : 'Inspeksi rutin';
    $indicators = is_array($indicators) ? array_values($indicators) : [];
@endphp

<article class="print-report" aria-label="Laporan hasil inspeksi IKL">
    <header class="print-report__header">
        <div class="print-report__letterhead">
            <img src="{{ asset('images/logo-puskesmas.png') }}" alt="Logo Puskesmas Sumbersari" class="print-report__logo">
            <div class="print-report__institution">
                <p class="print-report__institution-line">DINAS KESEHATAN</p>
                <p class="print-report__institution-name">PUSKESMAS SUMBERSARI</p>
                <p class="print-report__institution-address">Sistem Informasi Manajemen Kesehatan Lingkungan</p>
            </div>
        </div>
        <div class="print-report__rule"></div>
        <h1 class="print-report__title">LAPORAN HASIL INSPEKSI KESEHATAN LINGKUNGAN</h1>
        <p class="print-report__subtitle">Pemeriksaan Kesehatan Lingkungan (IKL)</p>
    </header>

    <section class="print-report__section">
        <h2 class="print-report__section-title">A. IDENTITAS DAN PELAKSANAAN</h2>
        <table class="print-report__table">
            <tbody>
                <tr>
                    <th scope="row">Kode Referensi</th>
                    <td>{{ $report?->kode_tiket ?? 'IKL Rutin' }}</td>
                    <th scope="row">Tanggal Inspeksi</th>
                    <td>{{ $inspectionDate }}</td>
                </tr>
                <tr>
                    <th scope="row">Nama Pelapor</th>
                    <td>{{ $report?->nama_pelapor ?? '-' }}</td>
                    <th scope="row">Wilayah</th>
                    <td>{{ $reportLocation }}</td>
                </tr>
                <tr>
                    <th scope="row">Petugas Sanitarian</th>
                    <td>{{ $schedule?->operator?->nama_lengkap ?? '-' }}</td>
                    <th scope="row">Jenis Kunjungan</th>
                    <td>{{ $schedule?->jenis_kunjungan ? ucwords(str_replace('_', ' ', $schedule->jenis_kunjungan)) : 'Inspeksi rutin' }}</td>
                </tr>
            </tbody>
        </table>
    </section>

    <section class="print-report__section">
        <h2 class="print-report__section-title">B. HASIL PENILAIAN</h2>
        <table class="print-report__table">
            <tbody>
                <tr>
                    <th scope="row">Kategori Risiko</th>
                    <td>{{ $riskLabel }}</td>
                    <th scope="row">Jumlah Skor Risiko</th>
                    <td>{{ $inspection->total_skor_ya ?? 0 }} dari {{ count($indicators) ?: 7 }} indikator</td>
                </tr>
                <tr>
                    <th scope="row">Jenis Sarana</th>
                    <td>{{ $facilityLabel }}</td>
                    <th scope="row">Kategori IKL</th>
                    <td>{{ $categoryLabel }}</td>
                </tr>
                <tr>
                    <th scope="row">Jarak Sumber Pencemar</th>
                    <td colspan="3">{{ $inspection->jarak_sumber_pencemar ?? '-' }} meter</td>
                </tr>
            </tbody>
        </table>
    </section>

    <section class="print-report__section">
        <h2 class="print-report__section-title">C. RINCIAN HASIL PEMERIKSAAN</h2>
        <table class="print-report__table">
            <thead>
                <tr>
                    <th scope="col" class="print-report__number">No.</th>
                    <th scope="col">Indikator Pemeriksaan</th>
                    <th scope="col" class="print-report__answer">Hasil</th>
                    <th scope="col" class="print-report__score">Skor</th>
                </tr>
            </thead>
            <tbody>
                @forelse($indicators as $index => $indicator)
                    @php
                        $indicator = is_array($indicator) ? $indicator : [];
                        $answer = filter_var($indicator['jawaban'] ?? false, FILTER_VALIDATE_BOOLEAN);
                    @endphp
                    <tr>
                        <td class="print-report__number">{{ $indicator['nomor'] ?? $index + 1 }}</td>
                        <td>{{ $indicator['pertanyaan'] ?? 'Indikator '.($index + 1) }}</td>
                        <td class="print-report__answer">{{ $answer ? 'YA' : 'TIDAK' }}</td>
                        <td class="print-report__score">{{ $answer ? 1 : 0 }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4">Data indikator pemeriksaan tidak tersedia.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </section>

    <section class="print-report__section">
        <h2 class="print-report__section-title">D. REKOMENDASI DAN TINDAK LANJUT</h2>
        <p class="print-report__text">{{ $inspection->rekomendasi_sanitarian ?: 'Tidak ada rekomendasi yang dicatat.' }}</p>
        @if($inspection->catatan_intervensi)
            <p class="print-report__label">Catatan intervensi</p>
            <p class="print-report__text">{{ $inspection->catatan_intervensi }}</p>
        @endif
        @if($inspection->catatan_petugas)
            <p class="print-report__label">Catatan petugas</p>
            <p class="print-report__text">{{ $inspection->catatan_petugas }}</p>
        @endif
    </section>

    @if($inspection->foto_bukti_url)
        <section class="print-report__section print-report__photo">
            <h2 class="print-report__section-title">E. DOKUMENTASI</h2>
            <img src="{{ $inspection->foto_bukti_url }}" alt="Foto bukti inspeksi IKL">
        </section>
    @endif

    <section class="print-report__signatures">
        <p class="print-report__signature-date">Sumbersari, {{ now()->translatedFormat('d F Y') }}</p>
        <div class="print-report__signature-grid">
            <div>
                <p>Mengetahui,</p>
                <p>Kepala Puskesmas Sumbersari</p>
                <div class="print-report__signature-space"></div>
                <p class="print-report__signature-name">(........................................)</p>
            </div>
            <div>
                <p>Petugas Sanitarian,</p>
                <p>{{ $schedule?->operator?->nama_lengkap ?? '-' }}</p>
                <div class="print-report__signature-space"></div>
                <p class="print-report__signature-name">(........................................)</p>
            </div>
        </div>
    </section>
</article>
