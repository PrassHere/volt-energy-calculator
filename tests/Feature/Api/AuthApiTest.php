<?php

namespace Tests\Feature\Api;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Tests\DatabaseTestCase;

class AuthApiTest extends DatabaseTestCase
{
    public function test_login_api_berhasil_mengembalikan_token_dan_data_user(): void
    {
        $user = User::factory()->create([
            'email'    => 'budi@example.test',
            'nama'     => 'Budi Santoso',
            'password' => Hash::make('rahasia123'),
        ]);

        $response = $this->postJson('/api/login', [
            'email'    => 'budi@example.test',
            'password' => 'rahasia123',
        ]);

        $response->assertOk()
            ->assertJson([
                'sukses' => true,
                'pesan'  => 'Login berhasil.',
            ])
            ->assertJsonStructure([
                'sukses',
                'pesan',
                'data' => [
                    'token',
                    'user' => ['email', 'nama', 'inisial', 'is_admin'],
                ],
            ]);
    }

    public function test_login_api_dengan_password_salah_ditolak(): void
    {
        User::factory()->create([
            'email'    => 'budi@example.test',
            'password' => Hash::make('rahasia123'),
        ]);

        $response = $this->postJson('/api/login', [
            'email'    => 'budi@example.test',
            'password' => 'passwordsalah',
        ]);

        $response->assertStatus(422)
            ->assertJson([
                'sukses' => false,
                'pesan'  => 'Email atau kata sandi salah.',
            ]);
    }

    public function test_registrasi_api_berhasil_membuat_user_dan_token(): void
    {
        $response = $this->postJson('/api/register', [
            'nama'                  => 'Siti Rahma',
            'email'                 => 'siti@example.test',
            'password'              => 'katasandi123',
            'password_confirmation' => 'katasandi123',
        ]);

        $response->assertStatus(201)
            ->assertJson([
                'sukses' => true,
                'pesan'  => 'Registrasi berhasil.',
            ])
            ->assertJsonPath('data.user.email', 'siti@example.test');

        $this->assertDatabaseHas('users', ['email' => 'siti@example.test']);
    }

    public function test_me_api_mengembalikan_profil_user_yang_sedang_login(): void
    {
        $user = User::factory()->create(['email' => 'andi@example.test', 'nama' => 'Andi']);

        $response = $this->actingAs($user, 'sanctum')->getJson('/api/me');

        $response->assertOk()
            ->assertJson([
                'sukses' => true,
                'data'   => [
                    'email' => 'andi@example.test',
                    'nama'  => 'Andi',
                ],
            ]);
    }

    public function test_logout_api_berhasil_mencabut_token(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('test_token')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/logout');

        $response->assertOk()
            ->assertJson([
                'sukses' => true,
                'pesan'  => 'Berhasil keluar.',
            ]);
    }
}
