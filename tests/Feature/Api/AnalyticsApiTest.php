<?php

namespace Tests\Feature\Api;

use App\Models\Perangkat;
use App\Models\User;
use Tests\DatabaseTestCase;

class AnalyticsApiTest extends DatabaseTestCase
{
    public function test_api_analytics_mengembalikan_ringkasan_dan_alokasi(): void
    {
        $user = User::factory()->create(['email' => 'analytics@example.test']);

        Perangkat::factory()->create([
            'email'            => $user->email,
            'nama_perangkat'   => 'AC 1 PK',
            'daya'             => 750,
            'waktu_penggunaan' => 8,
            'tarif_listrik'    => 1444.7,
            'kwh'              => 6.0,
        ]);

        $response = $this->actingAs($user, 'sanctum')->getJson('/api/analytics');

        $response->assertOk()
            ->assertJson([
                'sukses' => true,
                'data'   => [
                    'kosong' => false,
                ],
            ])
            ->assertJsonStructure([
                'sukses',
                'data' => [
                    'ringkasan' => [
                        'total_perangkat',
                        'kwh_harian',
                        'kwh_mingguan',
                        'kwh_bulanan',
                        'biaya_harian',
                        'biaya_mingguan',
                        'biaya_bulanan',
                        'teks_kwh_bulanan',
                        'teks_biaya_bulanan',
                    ],
                    'alokasi' => ['labels', 'data', 'items'],
                    'tren' => ['week', 'month'],
                    'kosong',
                ],
            ]);
    }
}
