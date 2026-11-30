<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ComprehensiveValidationTest extends TestCase
{
    use RefreshDatabase;

    public function test_web_login_keeps_field_errors_in_the_session_in_indonesian(): void
    {
        $response = $this->from('/login')->post(route('login.post'), []);

        $response->assertRedirect('/login')
            ->assertSessionHasErrors(['username', 'password']);

        $errors = session('errors');
        $this->assertStringContainsString('wajib diisi', $errors->first('username'));
        $this->assertStringContainsString('wajib diisi', $errors->first('password'));
    }

    public function test_api_validation_is_json_422_even_without_accept_header(): void
    {
        $response = $this->post('/api/v1/login', []);

        $response->assertUnprocessable()
            ->assertHeader('content-type', 'application/json')
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Data tidak valid.')
            ->assertJsonStructure(['success', 'message', 'errors' => ['login', 'password']]);
    }

    public function test_v1_registration_route_returns_structured_validation_errors(): void
    {
        $response = $this->post('/api/v1/register', []);

        $response->assertUnprocessable()
            ->assertHeader('content-type', 'application/json')
            ->assertJsonPath('success', false)
            ->assertJsonStructure(['success', 'message', 'errors' => ['nama_lengkap', 'username', 'email', 'password', 'id_desa']]);
    }

    public function test_report_recap_search_rejects_symbols_except_hyphen(): void
    {
        $admin = User::query()->create([
            'nama_lengkap' => 'Administrator',
            'username' => 'admin-rekap',
            'password' => 'secret123',
            'role' => 'admin',
            'is_active' => true,
        ]);
        $this->actingAs($admin)->withSession(['role' => 'admin']);

        $this->from('/reports?tab=laporan&q=kode%40tiket')
            ->get('/reports?tab=laporan&q=kode%40tiket')
            ->assertRedirect('/reports?tab=laporan&q=kode%40tiket')
            ->assertSessionHasErrors('q');

        $this->from('/reports?tab=rekap&q=kode%40tiket')
            ->get('/reports?tab=rekap&q=kode%40tiket')
            ->assertRedirect('/reports?tab=rekap&q=kode%40tiket')
            ->assertSessionHasErrors(['q' => 'Pencarian hanya boleh berisi huruf, angka, spasi, dan tanda hubung (-).']);

        $this->get('/reports?tab=rekap&q=LPR-001')->assertOk();
    }

    public function test_schedule_and_account_management_searches_reject_symbols_except_hyphen(): void
    {
        $admin = User::query()->create([
            'nama_lengkap' => 'Administrator',
            'username' => 'admin-search',
            'password' => 'secret123',
            'role' => 'admin',
            'is_active' => true,
        ]);
        $this->actingAs($admin)->withSession(['role' => 'admin']);

        foreach (['/schedules', '/users', '/warga'] as $path) {
            $url = $path.'?q=nama%40petugas';
            $this->from($url)->get($url)->assertSessionHasErrors('q');
        }

        $this->get('/schedules?q=IKL-001')->assertOk();
        $this->get('/users?q=USR-001')->assertOk();
        $this->get('/warga?q=USR-001')->assertOk();
    }
}
