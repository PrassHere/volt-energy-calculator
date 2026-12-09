<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Tests\DatabaseTestCase;

class SecurityHardeningTest extends DatabaseTestCase
{
    public function test_rate_limiting_login_web_memblokir_setelah_5_percobaan_gagal(): void
    {
        $user = User::factory()->create([
            'email'    => 'uji@example.test',
            'password' => Hash::make('benar123'),
        ]);

        RateLimiter::clear('login:uji@example.test|127.0.0.1');

        for ($i = 0; $i < 5; $i++) {
            $this->post(route('login.process'), [
                'email'    => $user->email,
                'password' => 'salah123',
            ])->assertRedirect();
        }

        // Percobaan ke-6 harus diblokir dengan HTTP 429
        $response = $this->post(route('login.process'), [
            'email'    => $user->email,
            'password' => 'benar123',
        ]);

        $response->assertStatus(429)
            ->assertSee('Terlalu banyak percobaan login yang gagal');

        $this->assertGuest();
    }

    public function test_login_berhasil_mereset_hitungan_rate_limit(): void
    {
        $user = User::factory()->create([
            'email'    => 'reset@example.test',
            'password' => Hash::make('benar123'),
        ]);

        RateLimiter::clear('login:reset@example.test|127.0.0.1');

        for ($i = 0; $i < 3; $i++) {
            $this->post(route('login.process'), [
                'email'    => $user->email,
                'password' => 'salah123',
            ])->assertRedirect();
        }

        $this->post(route('login.process'), [
            'email'    => $user->email,
            'password' => 'benar123',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
        $this->assertSame(0, RateLimiter::attempts('login:reset@example.test|127.0.0.1'));
    }

    public function test_rate_limiting_login_api_mengembalikan_429_setelah_5_kali_gagal(): void
    {
        $user = User::factory()->create([
            'email'    => 'apiuser@example.test',
            'password' => Hash::make('rahasia123'),
        ]);

        RateLimiter::clear('api-login:apiuser@example.test|127.0.0.1');

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/login', [
                'email'    => $user->email,
                'password' => 'salah',
            ])->assertStatus(422);
        }

        $this->postJson('/api/login', [
            'email'    => $user->email,
            'password' => 'rahasia123',
        ])->assertStatus(429)
            ->assertJson([
                'sukses' => false,
            ])
            ->assertJsonStructure(['sukses', 'pesan', 'retry_after']);
    }

    public function test_rate_limiting_registrasi_memblokir_permintaan_berlebihan(): void
    {
        for ($i = 1; $i <= 5; $i++) {
            $this->postJson('/api/register', [
                'nama'                  => "User {$i}",
                'email'                 => "user{$i}@example.test",
                'password'              => 'password123',
                'password_confirmation' => 'password123',
            ])->assertStatus(201);
        }

        $this->postJson('/api/register', [
            'nama'                  => 'User 6',
            'email'                 => 'user6@example.test',
            'password'              => 'password123',
            'password_confirmation' => 'password123',
        ])->assertStatus(429)
            ->assertJson([
                'sukses' => false,
            ]);
    }

    public function test_respons_web_dan_api_menyertakan_header_keamanan_lengkap(): void
    {
        $webResponse = $this->get('/login');
        $webResponse->assertOk()
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()')
            ->assertHeaderMissing('X-Powered-By');

        $csp = (string) $webResponse->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("default-src 'self'", $csp);
        $this->assertStringContainsString("frame-ancestors 'self'", $csp);

        $httpsProxyResponse = $this->withHeaders([
            'X-Forwarded-Proto' => 'https',
            'X-Forwarded-For'   => '1.2.3.4',
        ])->get('/login');
        $httpsProxyResponse->assertOk()
            ->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');

        $user = User::factory()->create();
        $apiResponse = $this->actingAs($user, 'sanctum')->getJson('/api/me');
        $apiResponse->assertOk()
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeaderMissing('X-Powered-By');
    }

    public function test_asset_lokal_tersedia_dan_halaman_tidak_memuat_script_cdn_eksternal(): void
    {
        $this->assertFileExists(public_path('css/style.css'));
        $this->assertFileExists(public_path('css/fonts.css'));
        $this->assertFileExists(public_path('js/vendor/tailwindcss.min.js'));
        $this->assertFileExists(public_path('js/vendor/chart.umd.min.js'));
        $this->assertFileExists(public_path('js/admin-tips.js'));

        $response = $this->get('/login');
        $response->assertOk()
            ->assertDontSee('https://cdn.tailwindcss.com', false)
            ->assertDontSee('https://cdn.jsdelivr.net', false)
            ->assertDontSee('https://fonts.googleapis.com', false)
            ->assertSee('js/vendor/tailwindcss.min.js', false)
            ->assertSee('css/fonts.css', false);
    }

    public function test_halaman_admin_tips_menggunakan_modal_konfirmasi_hapus_bukan_confirm_bawaan(): void
    {
        $admin = User::factory()->create(['email' => 'admin@gmail.com']);

        $response = $this->actingAs($admin)->get(route('admin.tips'));
        $response->assertOk()
            ->assertSee('id="modalDeleteTip"', false)
            ->assertSee('id="formDeleteTip"', false)
            ->assertSee('js/admin-tips.js', false)
            ->assertDontSee('return confirm(', false);
    }
}
