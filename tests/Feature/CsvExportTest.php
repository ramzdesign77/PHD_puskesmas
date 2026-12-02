<?php

namespace Tests\Feature;

use App\Models\Desa;
use App\Models\InspeksiIkl;
use App\Models\JadwalInspeksi;
use App\Models\LaporanWarga;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CsvExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_report_export_is_excel_ready_safe_and_preserves_filters(): void
    {
        $this->travelTo(Carbon::parse('2026-12-02 14:30:00'));

        $admin = User::factory()->create([
            'username' => 'csv-admin',
            'role' => 'admin',
            'roles' => ['admin'],
            'is_active' => true,
        ]);
        $operator = User::factory()->create([
            'username' => 'csv-officer',
            'role' => 'petugas',
            'roles' => ['petugas'],
            'is_active' => true,
        ]);
        $targetVillage = Desa::query()->create(['nama_desa' => 'Desa Target']);
        $otherVillage = Desa::query()->create(['nama_desa' => 'Desa Lain']);

        $this->createCompletedInspection(
            $operator,
            $targetVillage,
            'IKL-CSV-TARGET',
            'risiko_tinggi',
            '2026-12-02',
            [
                'rekomendasi_sanitarian' => "=SUM(1,1)\r\nTindak lanjut",
                'kategori_laporan' => 'air_masalah',
                'kategori_ikl' => 'jamban_limbah_stbm',
            ],
        );
        $this->createCompletedInspection(
            $operator,
            $otherVillage,
            'IKL-CSV-OTHER-VILLAGE',
            'risiko_tinggi',
            '2026-12-02',
        );
        $this->createCompletedInspection(
            $operator,
            $targetVillage,
            'IKL-CSV-OTHER-RISK',
            'aman',
            '2026-12-02',
        );

        $response = $this->actingAs($admin)->get(route('reports.export', [
            'id_desa' => $targetVillage->id_desa,
            'risiko' => 'risiko_tinggi',
            'date_from' => '2026-12-01',
            'date_to' => '2026-12-03',
            'q' => 'IKL-CSV',
        ]));

        $response->assertOk()
            ->assertHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->assertHeaderContains('Cache-Control', 'no-store')
            ->assertHeaderContains('Cache-Control', 'no-cache')
            ->assertHeaderContains('Content-Disposition', 'attachment; filename="rekap_ikl_air_');

        $content = $response->streamedContent();
        $this->assertTrue(str_starts_with($content, "\xEF\xBB\xBF"));
        $headerLine = strtok(substr($content, 3), "\n");
        $this->assertIsString($headerLine);
        $this->assertStringContainsString(';', $headerLine);
        $this->assertStringNotContainsString('sep=', $content);

        $rows = $this->parseCsv($content);
        $this->assertSame('Kode Tiket', $rows[0][0]);
        $this->assertContains('Kategori Inspeksi', $rows[0]);
        $this->assertCount(2, $rows);

        $header = array_flip($rows[0]);
        $data = $rows[1];
        $this->assertSame("\tIKL-CSV-TARGET", $data[$header['Kode Tiket']]);
        $this->assertSame('Masalah Air', $data[$header['Kategori Laporan']]);
        $this->assertSame('Jamban & Limbah (STBM)', $data[$header['Kategori Inspeksi']]);
        $this->assertSame('02/12/2026 14:30', $data[$header['Tanggal Laporan']]);
        $this->assertSame('Ya', $data[$header['Dinding Retak']]);
        $this->assertSame('Tidak', $data[$header['Air Keruh/Berbau']]);
        $this->assertSame('Risiko Tinggi', $data[$header['Kategori Risiko']]);
        $this->assertSame("'=SUM(1,1) Tindak lanjut", $data[$header['Rekomendasi Sanitarian']]);
    }

    public function test_staff_export_is_excel_ready_safe_and_preserves_filters(): void
    {
        $this->travelTo(Carbon::parse('2026-12-02 14:30:00'));

        $admin = User::factory()->create([
            'username' => 'csv-admin',
            'role' => 'admin',
            'roles' => ['admin'],
            'is_active' => true,
        ]);
        User::factory()->create([
            'nama_lengkap' => '=HYPERLINK("https://example.test")',
            'username' => 'csv-target',
            'email' => null,
            'no_telepon' => '081234567890',
            'role' => 'petugas,sanitarian',
            'is_active' => true,
            'created_at' => '2026-11-30 10:15:00',
        ]);
        User::factory()->create([
            'nama_lengkap' => 'Petugas Tidak Aktif',
            'username' => 'csv-target-inactive',
            'role' => 'petugas',
            'is_active' => false,
        ]);
        User::factory()->create([
            'nama_lengkap' => 'Admin Target',
            'username' => 'csv-target-admin',
            'role' => 'admin',
            'is_active' => true,
        ]);

        $response = $this->actingAs($admin)->get(route('users.export', [
            'q' => 'csv-target',
            'role' => 'petugas',
            'status' => 'active',
        ]));

        $response->assertOk()
            ->assertHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->assertHeaderContains('Cache-Control', 'no-store')
            ->assertHeaderContains('Cache-Control', 'no-cache')
            ->assertHeaderContains('Content-Disposition', 'attachment; filename="daftar-petugas-');

        $content = $response->streamedContent();
        $this->assertTrue(str_starts_with($content, "\xEF\xBB\xBF"));
        $headerLine = strtok(substr($content, 3), "\n");
        $this->assertIsString($headerLine);
        $this->assertStringContainsString(';', $headerLine);
        $this->assertStringNotContainsString('sep=', $content);

        $rows = $this->parseCsv($content);
        $this->assertSame('Nama Lengkap', $rows[0][0]);
        $this->assertCount(2, $rows);

        $header = array_flip($rows[0]);
        $data = collect(array_slice($rows, 1))->firstWhere($header['Username'], 'csv-target');
        $this->assertNotNull($data);
        $this->assertSame("'=HYPERLINK(\"https://example.test\")", $data[$header['Nama Lengkap']]);
        $this->assertSame("\t081234567890", $data[$header['No. HP']]);
        $this->assertSame('-', $data[$header['Email']]);
        $this->assertSame('Petugas + Sanitarian', $data[$header['Peran']]);
        $this->assertSame('30/11/2026 10:15', $data[$header['Tanggal Dibuat']]);
    }

    public function test_staff_export_escapes_all_excel_formula_prefixes(): void
    {
        $admin = User::factory()->create([
            'username' => 'csv-formula-admin',
            'role' => 'admin',
            'roles' => ['admin'],
            'is_active' => true,
        ]);

        foreach ([
            '+SUM(1,1)' => 'csv-formula-plus',
            '-1+2' => 'csv-formula-minus',
            '@SUM(A1:A2)' => 'csv-formula-at',
        ] as $name => $username) {
            User::factory()->create([
                'nama_lengkap' => $name,
                'username' => $username,
                'role' => 'petugas',
                'is_active' => true,
            ]);
        }

        $content = $this->actingAs($admin)
            ->get(route('users.export', ['q' => 'csv-formula']))
            ->assertOk()
            ->streamedContent();

        $rows = $this->parseCsv($content);
        $names = array_column(array_slice($rows, 1), 0);

        $this->assertContains("'+SUM(1,1)", $names);
        $this->assertContains("'-1+2", $names);
        $this->assertContains("'@SUM(A1:A2)", $names);
    }

    /**
     * @return array<int, array<int, string>>
     */
    private function parseCsv(string $content): array
    {
        $content = substr($content, 3);
        $lines = explode("\n", rtrim($content, "\r\n"));

        return array_map(
            static fn (string $line): array => str_getcsv($line, ';', '"', '\\'),
            $lines,
        );
    }

    /**
     * @param  array<string, mixed>  $inspectionAttributes
     */
    private function createCompletedInspection(
        User $operator,
        Desa $village,
        string $ticket,
        string $risk,
        string $inspectionDate,
        array $inspectionAttributes = [],
    ): void {
        $report = LaporanWarga::query()->create([
            'kode_tiket' => $ticket,
            'nama_pelapor' => 'Pelapor '.$ticket,
            'id_desa' => $village->id_desa,
            'rt' => '01',
            'rw' => '02',
            'kategori_laporan' => $inspectionAttributes['kategori_laporan'] ?? 'sanitasi_lingkungan',
            'deskripsi' => 'Laporan untuk ekspor CSV.',
            'status_laporan' => 'selesai',
        ]);
        $report->created_at = Carbon::parse('2026-12-02 14:30:00');
        $report->save();

        $schedule = JadwalInspeksi::query()->create([
            'id_laporan' => $report->id_laporan,
            'id_operator' => $operator->id_user,
            'tanggal_kunjungan' => $inspectionDate,
            'jam_mulai' => '09:00',
            'jenis_kunjungan' => 'ikl_laporan_warga',
            'status_kunjungan' => 'selesai',
        ]);

        InspeksiIkl::query()->create(array_merge([
            'id_jadwal' => $schedule->id_jadwal,
            'jenis_sarana_air' => 'sumur_bor',
            'kategori_ikl' => 'sumur_bor',
            'jarak_sumber_pencemar' => 12,
            'p1_dinding_sumur_retak' => true,
            'p2_penutup_tidak_rapat' => true,
            'p3_lantai_becek_retak' => true,
            'p4_spal_tersumbat' => true,
            'p5_air_keruh_berbau' => false,
            'p6_indikator_6' => false,
            'p7_indikator_7' => false,
            'total_skor_ya' => 4,
            'kategori_risiko' => $risk,
            'rekomendasi_sanitarian' => 'Periksa kondisi sarana.',
            'tanggal_inspeksi' => $inspectionDate,
        ], $inspectionAttributes));
    }
}
