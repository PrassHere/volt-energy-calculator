<?php

namespace Tests\Feature\Api;

use App\Models\HasilKalkulasi;
use App\Models\Perangkat;
use App\Models\User;
use Tests\DatabaseTestCase;

class KalkulasiApiTest extends DatabaseTestCase
{
    public function test_tamu_tidak_bisa_mengakses_api_kalkulasi(): void
    {
        $this->postJson('/api/kalkulasi/hitung', [
            'daya'             => '1000',
            'waktu_penggunaan' => '1',
            'tarif_listrik'    => '1444.7',
        ])->assertUnauthorized();

        $this->postJson('/api/kalkulasi/simpan')->assertUnauthorized();
    }

    public function test_api_hitung_kalkulasi_mengembalikan_kwh_dan_biaya(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user, 'sanctum')->postJson('/api/kalkulasi/hitung', [
            'daya'             => '1000',
            'waktu_penggunaan' => '1',
            'tarif_listrik'    => '1444.7',
        ]);

        $response->assertOk()
            ->assertJson([
                'sukses' => true,
                'data'   => [
                    'kwh' => [
                        'harian'   => 1.0,
                        'mingguan' => 7.0,
                        'bulanan'  => 30.0,
                    ],
                    'biaya' => [
                        'harian'   => 1444.7,
                        'mingguan' => 10112.9,
                        'bulanan'  => 43341.0,
                    ],
                ],
            ]);
    }

    public function test_api_simpan_kalkulasi_memperbarui_database(): void
    {
        $user = User::factory()->create(['email' => 'kalkulasi@example.test']);

        Perangkat::factory()->create([
            'email'            => $user->email,
            'nama_perangkat'   => 'AC',
            'daya'             => 500,
            'waktu_penggunaan' => 8,
            'tarif_listrik'    => 1444.7,
            'kwh'              => 4.0,
        ]);

        $response = $this->actingAs($user, 'sanctum')->postJson('/api/kalkulasi/simpan');

        $response->assertOk()
            ->assertJson([
                'sukses' => true,
                'pesan'  => 'Hasil kalkulasi berhasil disimpan.',
                'data'   => [
                    'periode'          => HasilKalkulasi::periodeBulan(),
                    'jumlah_perangkat' => 1,
                ],
            ]);

        $this->assertDatabaseHas('hasil_kalkulasis', [
            'email'   => $user->email,
            'periode' => HasilKalkulasi::periodeBulan(),
        ]);
    }
}
