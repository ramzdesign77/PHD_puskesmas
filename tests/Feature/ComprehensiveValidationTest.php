<?php

namespace Tests\Feature;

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
}
