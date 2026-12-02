<?php

namespace Tests\Feature\Api;

use App\Models\Perangkat;
use App\Models\User;
use Tests\DatabaseTestCase;

class DashboardApiTest extends DatabaseTestCase
{
    public function test_tamu_tidak_bisa_mengakses_dashboard_api(): void
    {
        $response = $this->getJson('/api/dashboard');
        $response->assertUnauthorized();
    }

    public function test_user_terautentikasi_bisa_mengakses_statistik_dashboard(): void
    {
        $user = User::factory()->create(['email' => 'user@example.test']);

        Perangkat::factory()->create([
            'email'            => $user->email,
            'nama_perangkat'   => 'Kulkas 2 Pintu',
            'daya'             => 100,
            'waktu_penggunaan' => 24,
            'tarif_listrik'    => 1444.7,
            'kwh'              => 2.4,
            'tanggal_input'    => '2026-11-19',
        ]);

        $response = $this->actingAs($user, 'sanctum')->getJson('/api/dashboard');

        $response->assertOk()
            ->assertJson([
                'sukses' => true,
                'data'   => [
                    'kartu' => [
                        'total_perangkat' => 1,
                    ],
                    'kosong' => false,
                ],
            ])
            ->assertJsonStructure([
                'sukses',
                'data' => [
                    'kartu' => [
                        'total_perangkat',
                        'kwh_harian',
                        'kwh_bulanan',
                        'biaya_bulanan',
                        'teks_total_perangkat',
                        'teks_kwh_bulanan',
                        'teks_biaya_bulanan',
                    ],
                    'tren' => [
                        'week'  => ['labels', 'data'],
                        'month' => ['labels', 'data'],
                    ],
                    'kosong',
                    'akun_demo',
                    'is_admin',
                ],
            ]);
    }
}
