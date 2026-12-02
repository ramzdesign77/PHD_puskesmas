<?php

namespace Tests\Feature;

use App\Models\InspeksiIkl;
use App\Models\JadwalInspeksi;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class InspectionLegacyColumnMigrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_migration_backfills_descriptive_indicators_drops_duplicates_and_restores_them_on_rollback(): void
    {
        $officer = User::query()->create([
            'nama_lengkap' => 'Petugas Migration',
            'username' => 'petugas-migration',
            'email' => 'petugas-migration@example.test',
            'password' => 'secret123',
            'role' => 'petugas',
            'is_active' => true,
        ]);
        $schedule = JadwalInspeksi::query()->create([
            'id_operator' => $officer->id_user,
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
            'total_skor_ya' => 0,
            'kategori_risiko' => 'aman',
            'rekomendasi_sanitarian' => 'Periksa kondisi sumur secara berkala.',
            'tanggal_inspeksi' => now()->toDateString(),
        ]);

        Schema::table('trx_inspeksi_ikl', function (Blueprint $table): void {
            $table->boolean('p1')->default(false);
            $table->boolean('p2')->default(false);
            $table->boolean('p3')->default(false);
            $table->boolean('p4')->default(false);
            $table->boolean('p5')->default(false);
            $table->string('foto_inspeksi')->nullable();
        });
        $scheduleWithStandardPhoto = JadwalInspeksi::query()->create([
            'id_operator' => $officer->id_user,
            'tanggal_kunjungan' => now()->addDay()->toDateString(),
            'jam_mulai' => '09:00',
            'jenis_kunjungan' => 'ikl_rutin_rt',
            'status_kunjungan' => 'selesai',
        ]);
        $inspectionWithStandardPhoto = InspeksiIkl::query()->create([
            'id_jadwal' => $scheduleWithStandardPhoto->id_jadwal,
            'jenis_sarana_air' => 'sumur_terlindung',
            'kategori_ikl' => 'sumur_gali',
            'jarak_sumber_pencemar' => 12,
            'total_skor_ya' => 0,
            'kategori_risiko' => 'aman',
            'rekomendasi_sanitarian' => 'Periksa kondisi sumur secara berkala.',
            'tanggal_inspeksi' => now()->toDateString(),
            'foto_bukti' => 'inspeksi-ikl/standard.jpg',
        ]);
        DB::table('trx_inspeksi_ikl')->where('id_inspeksi', $inspection->id_inspeksi)->update([
            'p1' => true,
            'p2' => true,
            'foto_inspeksi' => 'inspeksi-ikl/legacy.jpg',
        ]);
        DB::table('trx_inspeksi_ikl')->where('id_inspeksi', $inspectionWithStandardPhoto->id_inspeksi)->update([
            'p1' => true,
            'foto_inspeksi' => 'inspeksi-ikl/legacy.jpg',
        ]);

        $migration = require base_path(
            'database/migrations/2026_12_01_000001_drop_duplicate_p1_p5_and_foto_inspeksi_from_trx_inspeksi_ikl.php'
        );
        $migration->up();

        $inspection->refresh();
        $this->assertTrue($inspection->p1_dinding_sumur_retak);
        $this->assertTrue($inspection->p2_penutup_tidak_rapat);
        $this->assertSame('inspeksi-ikl/legacy.jpg', $inspection->foto_bukti);
        $inspectionWithStandardPhoto->refresh();
        $this->assertTrue($inspectionWithStandardPhoto->p1_dinding_sumur_retak);
        $this->assertSame('inspeksi-ikl/standard.jpg', $inspectionWithStandardPhoto->foto_bukti);
        foreach ([
            'p1',
            'p2',
            'p3',
            'p4',
            'p5',
            'foto_inspeksi',
        ] as $legacyColumn) {
            $this->assertFalse(Schema::hasColumn('trx_inspeksi_ikl', $legacyColumn));
        }

        $migration->down();

        $this->assertTrue(Schema::hasColumn('trx_inspeksi_ikl', 'p1'));
        $this->assertTrue(Schema::hasColumn('trx_inspeksi_ikl', 'foto_inspeksi'));
        $this->assertDatabaseHas('trx_inspeksi_ikl', [
            'id_inspeksi' => $inspection->id_inspeksi,
            'p1' => true,
            'p2' => true,
            'foto_inspeksi' => 'inspeksi-ikl/legacy.jpg',
        ]);
        $this->assertDatabaseHas('trx_inspeksi_ikl', [
            'id_inspeksi' => $inspectionWithStandardPhoto->id_inspeksi,
            'p1' => true,
            'foto_inspeksi' => 'inspeksi-ikl/standard.jpg',
        ]);
    }
}
