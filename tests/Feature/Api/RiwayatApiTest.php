<?php

namespace Tests\Feature\Api;

use App\Models\Perangkat;
use App\Models\User;
use Tests\DatabaseTestCase;

class RiwayatApiTest extends DatabaseTestCase
{
    public function test_api_riwayat_menampilkan_daftar_dengan_filter_dan_pagination(): void
    {
        $user = User::factory()->create(['email' => 'riwayat@example.test']);

        Perangkat::factory()->create([
            'email'          => $user->email,
            'nama_perangkat' => 'Rice Cooker',
            'daya'           => 400,
            'tanggal_input'  => '2026-11-10',
        ]);

        Perangkat::factory()->create([
            'email'          => $user->email,
            'nama_perangkat' => 'Dispenser Air',
            'daya'           => 350,
            'tanggal_input'  => '2026-11-15',
        ]);

        $response = $this->actingAs($user, 'sanctum')->getJson('/api/riwayat?q=Rice');

        $response->assertOk()
            ->assertJson([
                'sukses' => true,
            ])
            ->assertJsonCount(1, 'data.items')
            ->assertJsonPath('data.items.0.nama_perangkat', 'Rice Cooker')
            ->assertJsonStructure([
                'sukses',
                'data' => [
                    'items',
                    'pagination' => ['current_page', 'last_page', 'per_page', 'total'],
                    'total',
                    'filter',
                ],
            ]);
    }

    public function test_api_riwayat_ekspor_csv(): void
    {
        $user = User::factory()->create(['email' => 'export@example.test']);

        Perangkat::factory()->create([
            'email'          => $user->email,
            'nama_perangkat' => 'TV LED',
        ]);

        $response = $this->actingAs($user, 'sanctum')->get('/api/riwayat/export');

        $response->assertOk();
        $this->assertStringContainsString('text/csv', $response->headers->get('content-type'));
    }
}
