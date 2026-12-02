<?php

namespace Tests\Feature;

use App\Models\Desa;
use App\Models\JadwalInspeksi;
use App\Models\LaporanWarga;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ScheduleWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_report_resolves_the_latest_schedule_after_a_cancelled_schedule_is_replaced(): void
    {
        $village = Desa::create([
            'nama_desa' => 'Schedule Test Village',
        ]);
        $report = LaporanWarga::create([
            'kode_tiket' => 'IKL-20261027-0001',
            'nama_pelapor' => 'Resident Test',
            'id_desa' => $village->id_desa,
            'rt' => '01',
            'rw' => '02',
            'kategori_laporan' => 'air_masalah',
            'deskripsi' => 'Test report description.',
            'status_laporan' => 'menunggu',
        ]);

        JadwalInspeksi::create([
            'id_laporan' => $report->id_laporan,
            'tanggal_kunjungan' => Carbon::tomorrow()->toDateString(),
            'jenis_kunjungan' => 'ikl_laporan_warga',
            'status_kunjungan' => 'batal',
        ]);
        $replacementSchedule = JadwalInspeksi::create([
            'id_laporan' => $report->id_laporan,
            'tanggal_kunjungan' => Carbon::tomorrow()->toDateString(),
            'jenis_kunjungan' => 'ikl_laporan_warga',
            'status_kunjungan' => 'terjadwal',
        ]);
        $replacementSchedule->forceFill(['created_at' => now()->addSecond()])->save();

        $this->assertSame($replacementSchedule->id_jadwal, $report->fresh()->jadwal->id_jadwal);
    }

    public function test_admin_can_create_a_routine_schedule_for_an_operator(): void
    {
        $admin = $this->createUser('admin');
        $operator = $this->createUser('petugas');
        $date = Carbon::tomorrow()->toDateString();

        $response = $this->actingAs($admin)
            ->withSession(['role' => 'admin'])
            ->post(route('schedules.store'), [
                'id_operator' => $operator->id_user,
                'tanggal_kunjungan' => $date,
                'jam_mulai' => '09:30',
                'jenis_kunjungan' => 'ikl_rutin_rt',
            ]);

        $response->assertRedirect(route('schedules.index'));
        $this->assertDatabaseHas('trx_jadwal_inspeksi', [
            'id_operator' => $operator->id_user,
            'tanggal_kunjungan' => $date.' 00:00:00',
            'jam_mulai' => '09:30',
            'jenis_kunjungan' => 'ikl_rutin_rt',
            'status_kunjungan' => 'terjadwal',
        ]);
    }

    public function test_admin_can_assign_an_existing_schedule_to_an_operator(): void
    {
        $admin = $this->createUser('admin');
        $operator = $this->createUser('petugas');
        $schedule = JadwalInspeksi::create([
            'id_laporan' => null,
            'id_operator' => null,
            'tanggal_kunjungan' => Carbon::tomorrow()->toDateString(),
            'jam_mulai' => null,
            'jenis_kunjungan' => 'ikl_rutin_rt',
            'status_kunjungan' => 'terjadwal',
        ]);
        $date = Carbon::tomorrow()->toDateString();

        $response = $this->actingAs($admin)
            ->withSession(['role' => 'admin'])
            ->put(route('schedules.assign.update', $schedule->id_jadwal), [
                'id_operator' => $operator->id_user,
                'tanggal_kunjungan' => $date,
                'jam_mulai' => '14:00',
            ]);

        $response->assertRedirect(route('schedules.index'));
        $this->assertDatabaseHas('trx_jadwal_inspeksi', [
            'id_jadwal' => $schedule->id_jadwal,
            'id_operator' => $operator->id_user,
            'tanggal_kunjungan' => $date.' 00:00:00',
            'jam_mulai' => '14:00',
        ]);
    }

    public function test_admin_can_schedule_a_report_for_a_user_with_admin_and_petugas_roles(): void
    {
        $admin = $this->createUser('admin');
        $operator = $this->createUser('admin,petugas');
        $village = Desa::create([
            'nama_desa' => 'Multi-role Test Village',
        ]);
        $report = LaporanWarga::create([
            'kode_tiket' => 'IKL-20261029-0001',
            'nama_pelapor' => 'Resident Test',
            'id_desa' => $village->id_desa,
            'rt' => '01',
            'rw' => '02',
            'kategori_laporan' => 'air_masalah',
            'deskripsi' => 'Test report description.',
            'status_laporan' => 'menunggu',
        ]);
        $date = Carbon::tomorrow()->toDateString();

        $this->actingAs($admin)
            ->withSession(['role' => 'admin'])
            ->get(route('reports.index'))
            ->assertSee($operator->nama_lengkap);

        $response = $this->from(route('reports.index'))
            ->post(route('reports.jadwalkan', $report->id_laporan), [
                'id_operator' => $operator->id_user,
                'tanggal_kunjungan' => $date,
                'jam_mulai' => '09:30',
                'jenis_kunjungan' => 'ikl_laporan_warga',
            ]);

        $response->assertRedirect(route('reports.index'));
        $this->assertDatabaseHas('trx_laporan_warga', [
            'id_laporan' => $report->id_laporan,
            'status_laporan' => 'dijadwalkan',
        ]);
        $this->assertDatabaseHas('trx_jadwal_inspeksi', [
            'id_laporan' => $report->id_laporan,
            'id_operator' => $operator->id_user,
            'tanggal_kunjungan' => $date.' 00:00:00',
            'status_kunjungan' => 'terjadwal',
        ]);
    }

    public function test_admin_cannot_reject_a_report_with_an_active_schedule(): void
    {
        $admin = $this->createUser('admin');
        $operator = $this->createUser('petugas');
        $village = Desa::create(['nama_desa' => 'Scheduled Report Village']);
        $report = LaporanWarga::create([
            'kode_tiket' => 'IKL-REJECT-SCHEDULED',
            'nama_pelapor' => 'Scheduled Resident',
            'id_desa' => $village->id_desa,
            'rt' => '01',
            'rw' => '02',
            'kategori_laporan' => 'air_masalah',
            'deskripsi' => 'Report with an active schedule.',
            'status_laporan' => 'diterima',
        ]);
        JadwalInspeksi::create([
            'id_laporan' => $report->id_laporan,
            'id_operator' => $operator->id_user,
            'tanggal_kunjungan' => Carbon::tomorrow()->toDateString(),
            'jam_mulai' => '09:00',
            'jenis_kunjungan' => 'ikl_laporan_warga',
            'status_kunjungan' => 'terjadwal',
        ]);

        $this->actingAs($admin)
            ->withSession(['role' => 'admin'])
            ->from(route('admin.laporan.show', $report->id_laporan))
            ->post(route('admin.laporan.tolak', $report->id_laporan), [
                'alasan_penolakan' => 'Tidak memenuhi persyaratan.',
            ])
            ->assertRedirect(route('admin.laporan.show', $report->id_laporan))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('trx_laporan_warga', [
            'id_laporan' => $report->id_laporan,
            'status_laporan' => 'diterima',
            'alasan_penolakan' => null,
        ]);
        $this->assertDatabaseHas('trx_jadwal_inspeksi', [
            'id_laporan' => $report->id_laporan,
            'status_kunjungan' => 'terjadwal',
        ]);
    }

    public function test_admin_cannot_reject_a_scheduled_report_from_the_reports_page(): void
    {
        $admin = $this->createUser('admin');
        $operator = $this->createUser('petugas');
        $village = Desa::create(['nama_desa' => 'Reports Page Village']);
        $report = LaporanWarga::create([
            'kode_tiket' => 'IKL-REPORTS-REJECT-SCHEDULED',
            'nama_pelapor' => 'Scheduled Resident',
            'id_desa' => $village->id_desa,
            'rt' => '01',
            'rw' => '02',
            'kategori_laporan' => 'air_masalah',
            'deskripsi' => 'Report with active schedule.',
            'status_laporan' => 'diterima',
        ]);
        JadwalInspeksi::create([
            'id_laporan' => $report->id_laporan,
            'id_operator' => $operator->id_user,
            'tanggal_kunjungan' => Carbon::tomorrow()->toDateString(),
            'jam_mulai' => '09:00',
            'jenis_kunjungan' => 'ikl_laporan_warga',
            'status_kunjungan' => 'terjadwal',
        ]);

        $this->actingAs($admin)
            ->withSession(['role' => 'admin'])
            ->from(route('reports.index'))
            ->post(route('reports.tolak', $report->id_laporan), [
                'alasan_penolakan' => 'Tidak memenuhi persyaratan.',
            ])
            ->assertRedirect(route('reports.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('trx_laporan_warga', [
            'id_laporan' => $report->id_laporan,
            'status_laporan' => 'diterima',
            'alasan_penolakan' => null,
        ]);
    }

    public function test_admin_cannot_schedule_the_same_operator_twice_on_one_date(): void
    {
        $admin = $this->createUser('admin');
        $operator = $this->createUser('petugas');
        $date = Carbon::tomorrow()->toDateString();
        JadwalInspeksi::create([
            'id_laporan' => null,
            'id_operator' => $operator->id_user,
            'tanggal_kunjungan' => $date,
            'jam_mulai' => '08:00',
            'jenis_kunjungan' => 'ikl_rutin_rt',
            'status_kunjungan' => 'terjadwal',
        ]);

        $this->actingAs($admin)
            ->withSession(['role' => 'admin'])
            ->from(route('schedules.index'))
            ->post(route('schedules.store'), [
                'id_operator' => $operator->id_user,
                'tanggal_kunjungan' => $date,
                'jam_mulai' => '14:00',
                'jenis_kunjungan' => 'ikl_rutin_rt',
            ])
            ->assertRedirect(route('schedules.index'))
            ->assertSessionHasErrors('jam_mulai');

        $this->assertDatabaseCount('trx_jadwal_inspeksi', 1);
    }

    public function test_unavailable_dates_include_only_active_schedules_and_can_exclude_one_schedule(): void
    {
        $admin = $this->createUser('admin');
        $operator = $this->createUser('petugas');
        $activeDate = Carbon::today()->addDays(2)->toDateString();
        $schedule = JadwalInspeksi::create([
            'id_laporan' => null,
            'id_operator' => $operator->id_user,
            'tanggal_kunjungan' => $activeDate,
            'jam_mulai' => '09:00',
            'jenis_kunjungan' => 'ikl_rutin_rt',
            'status_kunjungan' => 'terjadwal',
        ]);
        JadwalInspeksi::create([
            'id_laporan' => null,
            'id_operator' => $operator->id_user,
            'tanggal_kunjungan' => Carbon::today()->addDays(3)->toDateString(),
            'jam_mulai' => '09:00',
            'jenis_kunjungan' => 'ikl_rutin_rt',
            'status_kunjungan' => 'batal',
        ]);

        $response = $this->actingAs($admin)
            ->withSession(['role' => 'admin'])
            ->getJson(route('schedules.unavailable-dates', [
                'id_operator' => $operator->id_user,
                'month' => Carbon::today()->format('Y-m'),
            ]));

        $response->assertOk()->assertExactJson(['dates' => [$activeDate]]);

        $this->getJson(route('schedules.unavailable-dates', [
            'id_operator' => $operator->id_user,
            'month' => Carbon::today()->format('Y-m'),
            'except_id' => $schedule->id_jadwal,
        ]))->assertOk()->assertExactJson(['dates' => []]);
    }

    public function test_schedule_management_lists_users_with_admin_and_petugas_roles_as_officers(): void
    {
        $admin = $this->createUser('admin');
        $operator = $this->createUser('admin,petugas');

        $this->actingAs($admin)
            ->withSession(['role' => 'admin'])
            ->get(route('schedules.index'))
            ->assertSee($operator->nama_lengkap);
    }

    public function test_schedule_management_hides_completed_and_cancelled_schedules(): void
    {
        $admin = $this->createUser('admin');
        $operator = $this->createUser('petugas');
        $activeSchedule = JadwalInspeksi::create([
            'id_laporan' => null,
            'id_operator' => $operator->id_user,
            'tanggal_kunjungan' => '2026-11-20',
            'jenis_kunjungan' => 'ikl_rutin_rt',
            'status_kunjungan' => 'terjadwal',
        ]);
        JadwalInspeksi::create([
            'id_laporan' => null,
            'id_operator' => $operator->id_user,
            'tanggal_kunjungan' => '2026-11-21',
            'jenis_kunjungan' => 'ikl_rutin_rt',
            'status_kunjungan' => 'selesai',
        ]);
        JadwalInspeksi::create([
            'id_laporan' => null,
            'id_operator' => $operator->id_user,
            'tanggal_kunjungan' => '2026-11-22',
            'jenis_kunjungan' => 'ikl_rutin_rt',
            'status_kunjungan' => 'batal',
        ]);

        $this->actingAs($admin)
            ->withSession(['role' => 'admin'])
            ->get(route('schedules.index'))
            ->assertSee($activeSchedule->tanggal_kunjungan->format('d M Y'))
            ->assertDontSee('21 Nov 2026')
            ->assertDontSee('22 Nov 2026')
            ->assertDontSee('Skor:');
    }

    public function test_schedule_management_combines_waiting_reports_with_active_schedules_and_filters_them(): void
    {
        $admin = $this->createUser('admin');
        $operator = $this->createUser('petugas');
        $village = Desa::create(['nama_desa' => 'Combined Schedule Village']);
        $waitingReport = LaporanWarga::create([
            'kode_tiket' => 'IKL-COMBINED-WAITING',
            'nama_pelapor' => 'Waiting Resident',
            'id_desa' => $village->id_desa,
            'rt' => '01',
            'rw' => '02',
            'kategori_laporan' => 'air_masalah',
            'deskripsi' => 'Waiting report description.',
            'status_laporan' => 'menunggu',
        ]);
        $scheduledReport = LaporanWarga::create([
            'kode_tiket' => 'IKL-COMBINED-SCHEDULED',
            'nama_pelapor' => 'Scheduled Resident',
            'id_desa' => $village->id_desa,
            'rt' => '03',
            'rw' => '04',
            'kategori_laporan' => 'air_masalah',
            'deskripsi' => 'Scheduled report description.',
            'status_laporan' => 'menunggu',
        ]);
        $activeSchedule = JadwalInspeksi::create([
            'id_laporan' => $scheduledReport->id_laporan,
            'id_operator' => $operator->id_user,
            'tanggal_kunjungan' => Carbon::today()->toDateString(),
            'jenis_kunjungan' => 'ikl_laporan_warga',
            'status_kunjungan' => 'terjadwal',
        ]);

        $response = $this->actingAs($admin)
            ->withSession(['role' => 'admin'])
            ->get(route('schedules.index'))
            ->assertSee($waitingReport->kode_tiket)
            ->assertSee($scheduledReport->kode_tiket)
            ->assertSee('Belum dijadwalkan')
            ->assertSee('Terjadwal')
            ->assertSee('data-action="preview-report"', false)
            ->assertSee('data-action="schedule-report"', false)
            ->assertSee('data-action="reject-report"', false)
            ->assertSee('data-action="edit-schedule"', false)
            ->assertSee('data-action="cancel-schedule"', false)
            ->assertSee(route('admin.laporan.tolak', $waitingReport->id_laporan), false)
            ->assertSee(route('schedules.batal', $activeSchedule->id_jadwal), false)
            ->assertSee(route('schedules.assign.update', ['id' => '__ID__']), false);

        $this->get(route('schedules.index', ['status' => 'menunggu']))
            ->assertSee($waitingReport->kode_tiket)
            ->assertDontSee($scheduledReport->kode_tiket);

        $this->get(route('schedules.index', ['status' => 'terjadwal']))
            ->assertSee($scheduledReport->kode_tiket)
            ->assertDontSee($waitingReport->kode_tiket);
    }

    public function test_admin_pages_show_mobile_pending_status_without_web_ikl_form_actions(): void
    {
        $admin = $this->createUser('admin');
        $operator = $this->createUser('petugas');
        $village = Desa::create(['nama_desa' => 'Mobile Inspection Village']);
        $report = LaporanWarga::create([
            'kode_tiket' => 'IKL-MOBILE-001',
            'nama_pelapor' => 'Resident Test',
            'id_desa' => $village->id_desa,
            'rt' => '01',
            'rw' => '02',
            'kategori_laporan' => 'air_masalah',
            'deskripsi' => 'Test report description.',
            'status_laporan' => 'dijadwalkan',
        ]);
        $schedule = JadwalInspeksi::create([
            'id_laporan' => $report->id_laporan,
            'id_operator' => $operator->id_user,
            'tanggal_kunjungan' => Carbon::tomorrow()->toDateString(),
            'jenis_kunjungan' => 'ikl_laporan_warga',
            'status_kunjungan' => 'terjadwal',
        ]);

        $this->actingAs($admin)
            ->withSession(['role' => 'admin'])
            ->get(route('reports.index'))
            ->assertDontSee(route('inspeksi.form', $schedule->id_jadwal), false);

        $this->actingAs($admin)
            ->withSession(['role' => 'admin'])
            ->get(route('schedules.index'))
            ->assertDontSee(route('inspeksi.form', $schedule->id_jadwal), false)
            ->assertDontSee('Menunggu hasil dari aplikasi mobile')
            ->assertDontSee('Skor:');
    }

    private function createUser(string $role): User
    {
        return User::create([
            'nama_lengkap' => ucfirst($role),
            'username' => $role.'-'.uniqid(),
            'password' => 'password123',
            'role' => $role,
            'is_active' => true,
        ]);
    }
}
