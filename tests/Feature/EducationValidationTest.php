<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EducationValidationTest extends TestCase
{
    use RefreshDatabase;

    public function test_title_rejects_special_characters(): void
    {
        $admin = User::create([
            'nama_lengkap' => 'Administrator',
            'username' => 'admin',
            'password' => 'password123',
            'role' => 'admin',
            'is_active' => true,
        ]);

        $response = $this->actingAs($admin)
            ->withSession(['role' => 'admin'])
            ->from('/admin/edukasi/create')
            ->post('/admin/edukasi', [
                'title' => '@#$%^&*(!&(#^E!)',
                'category' => 'Sanitasi',
                'content' => 'Ini adalah konten edukasi sanitasi yang valid untuk pengujian form agar minimal 50 karakter panjangnya.',
            ]);

        $response->assertSessionHasErrors('title');
    }
============================[]
    public function test_content_accepts_common_punctuation_and_line_breaks(): void
    {
        $admin = User::create([
            'nama_lengkap' => 'Administrator',
            'username' => 'admin',
            'password' => 'password123',
            'role' => 'admin',
            'is_active' => true,
        ]);
        $content = "Air bersih: gunakan 'wadah tertutup' - cuci tangan (20 detik), lalu periksa? Ya; pastikan air layak/minum! Terapkan setiap 1–3 bulan.\nAir \"bersih\" aman.";

        $response = $this->actingAs($admin)
            ->withSession(['role' => 'admin'])
            ->post('/admin/edukasi', [
                'title' => 'Edukasi Air Bersih',
                'category' => 'Air & Sanitasi',
                'content' => $content,
            ]);

        $response->assertRedirect(route('education.manage'));
        $this->assertDatabaseHas('ref_edukasi', [
            'title' => 'Edukasi Air Bersih',
            'content' => $content,
        ]);
    }
}
