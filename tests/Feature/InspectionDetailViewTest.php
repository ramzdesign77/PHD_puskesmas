<?php

namespace Tests\Feature;

use App\Models\InspeksiIkl;
use App\Models\JadwalInspeksi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class InspectionDetailViewTest extends TestCase
{
    use RefreshDatabase;

    public function test_detail_page_falls_back_when_indicator_json_is_false(): void
    {
        ['admin' => $admin, 'inspection' => $inspection] = $this->createInspection();
        $inspection->forceFill(['detail_indikator' => false])->save();

        $this->actingAs($admin)->withSession(['role' => 'admin'])
            ->get(route('inspeksi.show', $inspection->id_inspeksi))
            ->assertOk()
            ->assertSee('Apakah dinding sumur gali retak, berlubang, atau tidak diplester rapat?')
            ->assertSee('TIDAK (Baik)');
    }

    public function test_detail_page_falls_back_when_indicator_details_are_null(): void
    {
        ['admin' => $admin, 'inspection' => $inspection] = $this->createInspection();
        $inspection->forceFill(['detail_indikator' => null])->save();

        $this->actingAs($admin)->withSession(['role' => 'admin'])
            ->get(route('inspeksi.show', $inspection->id_inspeksi))
            ->assertOk()
            ->assertSee('Apakah dinding sumur gali retak, berlubang, atau tidak diplester rapat?');
    }

    public function test_detail_page_renders_all_seven_new_indicator_details(): void
    {
        ['admin' => $admin, 'inspection' => $inspection] = $this->createInspection();
        $inspection->forceFill([
            'detail_indikator' => InspeksiIkl::buildIndicatorDetails('sumur_gali', [
                'p1' => false,
                'p2' => false,
                'p3' => false,
                'p4' => false,
                'p5' => false,
                'p6' => false,
                'p7' => true,
            ]),
        ])->save();

        $this->actingAs($admin)->withSession(['role' => 'admin'])
            ->get(route('inspeksi.show', $inspection->id_inspeksi))
            ->assertOk()
            ->assertSee('Apakah dinding sumur gali retak, berlubang, atau tidak diplester rapat?')
            ->assertSee('Apakah air sumur tampak keruh, berwarna, atau berbau?')
            ->assertSee('YA (Buruk)');
    }

    public function test_detail_page_renders_boolean_and_zero_indicator_items_safely(): void
    {
        ['admin' => $admin, 'inspection' => $inspection] = $this->createInspection();
        $inspection->forceFill([
            'detail_indikator' => [
                false,
                0,
                ['pertanyaan' => 'Indikator valid dari JSON', 'jawaban' => true],
            ],
        ])->save();

        $this->actingAs($admin)->withSession(['role' => 'admin'])
            ->get(route('inspeksi.show', $inspection->id_inspeksi))
            ->assertOk()
            ->assertSee('Apakah dinding sumur gali retak, berlubang, atau tidak diplester rapat?')
            ->assertSee('Indikator valid dari JSON')
            ->assertSee('YA (Buruk)');
    }

    public function test_both_inspection_detail_pages_render_the_official_print_report(): void
    {
        ['admin' => $admin, 'inspection' => $inspection] = $this->createInspection();

        foreach ([
            route('inspeksi.show', $inspection->id_inspeksi),
            route('admin.inspeksi-ikl.show', $inspection->id_jadwal),
        ] as $url) {
            $this->actingAs($admin)->withSession(['role' => 'admin'])
                ->get($url)
                ->assertOk()
                ->assertSee('class="print-report"', false)
                ->assertSee('LAPORAN HASIL INSPEKSI KESEHATAN LINGKUNGAN')
                ->assertSee('Petugas Sanitarian')
                ->assertSee('Cetak Laporan')
                ->assertSee('print:hidden', false)
                ->assertSee('size: A4 portrait')
                ->assertSee('margin: 15mm 18mm 18mm 18mm')
                ->assertSee('class="water-sidebar print:hidden', false);
        }
    }

    #[TestWith([false])]
    #[TestWith([null])]
    public function test_admin_detail_page_falls_back_when_indicator_json_is_not_an_array(mixed $details): void
    {
        ['admin' => $admin, 'inspection' => $inspection] = $this->createInspection();
        $inspection->forceFill(['detail_indikator' => $details])->save();

        $this->actingAs($admin)->withSession(['role' => 'admin'])
            ->get(route('admin.inspeksi-ikl.show', $inspection->id_jadwal))
            ->assertOk()
            ->assertSee('Apakah dinding sumur gali retak, berlubang, atau tidak diplester rapat?')
            ->assertSee('TIDAK');
    }

    public function test_admin_cannot_submit_inspection_for_a_schedule_that_is_no_longer_active(): void
    {
        Storage::fake('public');
        $admin = User::query()->create([
            'nama_lengkap' => 'Admin Detail Inspeksi',
            'username' => 'admin-inactive-schedule',
            'email' => 'admin-inactive-schedule@example.test',
            'password' => 'secret123',
            'role' => 'admin',
            'is_active' => true,
        ]);
        $operator = User::query()->create([
            'nama_lengkap' => 'Petugas Detail Inspeksi',
            'username' => 'petugas-inactive-schedule',
            'email' => 'petugas-inactive-schedule@example.test',
            'password' => 'secret123',
            'role' => 'petugas',
            'is_active' => true,
        ]);
        $schedule = JadwalInspeksi::query()->create([
            'id_operator' => $operator->id_user,
            'tanggal_kunjungan' => now()->toDateString(),
            'jam_mulai' => '09:00',
            'jenis_kunjungan' => 'ikl_rutin_rt',
            'status_kunjungan' => 'selesai',
        ]);

        $this->actingAs($admin)->withSession(['role' => 'admin'])
            ->post(route('admin.inspeksi-ikl.store'), [
                'id_jadwal' => $schedule->id_jadwal,
                'jenis_sarana_air' => 'sumur_terlindung',
                'kategori_ikl' => 'sumur_gali',
                'jarak_sumber_pencemar' => 12,
                'p1_dinding_sumur_retak' => false,
                'p2_penutup_tidak_rapat' => false,
                'p3_lantai_becek_retak' => false,
                'p4_spal_tersumbat' => false,
                'p5_air_keruh_berbau' => false,
                'p6_indikator_6' => false,
                'p7_indikator_7' => false,
                'rekomendasi_sanitarian' => 'Periksa kondisi sarana secara berkala.',
                'tanggal_inspeksi' => now()->toDateString(),
                'foto_bukti' => UploadedFile::fake()->image('inspection.jpg'),
            ])
            ->assertConflict();

        $this->assertDatabaseMissing('trx_inspeksi_ikl', ['id_jadwal' => $schedule->id_jadwal]);
        $this->assertSame('selesai', $schedule->fresh()->status_kunjungan);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    /**
     * @return array{admin: User, inspection: InspeksiIkl}
     */
    private function createInspection(): array
    {
        $admin = User::query()->create([
            'nama_lengkap' => 'Admin Detail Inspeksi',
            'username' => 'admin-detail-inspeksi',
            'email' => 'admin-detail-inspeksi@example.test',
            'password' => 'secret123',
            'role' => 'admin',
            'is_active' => true,
        ]);
        $operator = User::query()->create([
            'nama_lengkap' => 'Petugas Detail Inspeksi',
            'username' => 'petugas-detail-inspeksi',
            'email' => 'petugas-detail-inspeksi@example.test',
            'password' => 'secret123',
            'role' => 'petugas',
            'is_active' => true,
        ]);
        $schedule = JadwalInspeksi::query()->create([
            'id_operator' => $operator->id_user,
            'tanggal_kunjungan' => now()->toDateString(),
            'jam_mulai' => '09:00',
            'jenis_kunjungan' => 'ikl_rutin_rt',
            'status_kunjungan' => 'selesai',
        ]);
        $inspection = InspeksiIkl::query()->create([
            'id_jadwal' => $schedule->id_jadwal,
            'jenis_sarana_air' => 'sumur_terlindung',
            'kategori_ikl' => 'sumur_gali',
            'jarak_sumber_pencemar' => 12,
            'p1_dinding_sumur_retak' => false,
            'p2_penutup_tidak_rapat' => false,
            'p3_lantai_becek_retak' => false,
            'p4_spal_tersumbat' => false,
            'p5_air_keruh_berbau' => false,
            'p6_indikator_6' => false,
            'p7_indikator_7' => false,
            'total_skor_ya' => 0,
            'kategori_risiko' => 'aman',
            'rekomendasi_sanitarian' => 'Periksa kondisi sarana secara berkala.',
            'tanggal_inspeksi' => now()->toDateString(),
        ]);

        return ['admin' => $admin, 'inspection' => $inspection];
    }
}
