<?php

namespace Tests\Feature;

use App\Core\JwtHelper;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthAndModulesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_web_protected_routes_redirect_to_login_when_unauthenticated(): void
    {
        $this->get('/')->assertRedirect('/login');
        $this->get('/kamar')->assertRedirect('/login');
        $this->get('/penghuni')->assertRedirect('/login');
    }

    public function test_web_login_displays_user_and_logout_in_header_and_protects_logout(): void
    {
        $this->get('/login')->assertStatus(200)->assertSee('Masuk ke Sistem');
        $this->get('/register')->assertStatus(200)->assertSee('Daftar Akun Baru');

        $loginResponse = $this->post('/login', [
            'email' => 'admin@kostgriya.test',
            'password' => 'admin123',
        ]);

        $loginResponse->assertRedirect('/');
        $loginResponse->assertSessionHas('jwt_token');

        $dashboard = $this->get('/');
        $dashboard->assertStatus(200);
        $dashboard->assertSee('Admin Kost Griya');
        $dashboard->assertSee('Logout');
        $dashboard->assertSee('Ringkasan Operasional Kost');

        $this->get('/kamar')->assertStatus(200)->assertSee('Daftar Kamar Kost');
        $this->get('/penghuni')->assertStatus(200)->assertSee('Data Penghuni Aktif');

        $logoutResponse = $this->post('/logout');
        $logoutResponse->assertRedirect('/login');

        $this->get('/')->assertRedirect('/login');
    }

    public function test_web_register_and_login_new_user(): void
    {
        $registerResponse = $this->post('/register', [
            'name' => 'Penjaga Kost',
            'email' => 'penjaga@kostgriya.test',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ]);

        $registerResponse->assertRedirect('/login');

        $this->post('/login', [
            'email' => 'penjaga@kostgriya.test',
            'password' => 'secret123',
        ])->assertRedirect('/');

        $this->get('/')->assertStatus(200)->assertSee('Penjaga Kost');
    }

    public function test_api_auth_register_login_and_me_with_jwt(): void
    {
        // Unauthenticated /api/auth/me returns 401 JSON
        $this->getJson('/api/auth/me')->assertStatus(401);

        // Register via API
        $reg = $this->postJson('/api/auth/register', [
            'name' => 'API Tester',
            'email' => 'api@kostgriya.test',
            'password' => 'password123',
        ]);

        $reg->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('token_type', 'Bearer')
            ->assertJsonPath('user.email', 'api@kostgriya.test');

        // Login via API with seeded admin
        $login = $this->postJson('/api/auth/login', [
            'email' => 'admin@kostgriya.test',
            'password' => 'admin123',
        ]);

        $login->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('user.role', 'admin');

        $token = $login->json('token');
        $this->assertNotEmpty($token);

        // Access /api/auth/me with Bearer token
        $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->getJson('/api/auth/me')
            ->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('user.email', 'admin@kostgriya.test');

        // Access /api/auth/me with expired token
        $expiredToken = JwtHelper::sign([
            'sub' => 1,
            'iat' => time() - 7200,
            'exp' => time() - 60,
        ]);

        $this->withHeaders([
            'Authorization' => 'Bearer ' . $expiredToken,
        ])->getJson('/api/auth/me')->assertStatus(401);
    }

    public function test_existing_kamar_and_penghuni_business_logic_preserved(): void
    {
        $this->post('/login', [
            'email' => 'admin@kostgriya.test',
            'password' => 'admin123',
        ]);

        // Create room
        $this->post('/kamar/simpan', [
            'nomor' => '401',
            'tipe' => 'VIP',
            'harga' => '2000000',
            'fasilitas' => 'AC, Wi-Fi',
        ])->assertRedirect('/kamar');

        $this->get('/kamar?keyword=401')->assertStatus(200)->assertSee('Kamar 401');

        // Cannot delete occupied room (ID 1 is 'terisi')
        $this->post('/kamar/hapus/1')
            ->assertRedirect('/kamar')
            ->assertSessionHas('flash_error');

        // Check-in validation (NIK < 16 fails)
        $this->post('/penghuni/simpan', [
            'nama_lengkap' => 'Test Penghuni',
            'nik' => '12345',
            'no_hp' => '08123456789',
            'kamar_id' => 2,
            'tgl_masuk' => '2026-03-01',
        ])->assertRedirect('/penghuni/tambah')->assertSessionHas('flash_error');

        // Valid check-in into available room 2
        $this->post('/penghuni/simpan', [
            'nama_lengkap' => 'Test Penghuni',
            'nik' => '3507123456789999',
            'no_hp' => '08123456789',
            'kamar_id' => 2,
            'tgl_masuk' => '2026-03-01',
        ])->assertRedirect('/penghuni')->assertSessionHas('flash_success');

        $this->get('/penghuni')->assertStatus(200)->assertSee('Test Penghuni');

        // Checkout tenant 1 (room 1) and verify room 1 becomes available again
        $this->post('/penghuni/checkout', [
            'penghuni_id' => 1,
            'kamar_id' => 1,
        ])->assertRedirect('/penghuni')->assertSessionHas('flash_success');

        $this->assertDatabaseHas('kamar', ['id' => 1, 'status' => 'tersedia']);
    }
}
