<?php

namespace Tests\Feature\Api;

use App\Models\TipsHematEnergi;
use App\Models\User;
use Tests\DatabaseTestCase;

class EcoTipsApiTest extends DatabaseTestCase
{
    public function test_api_eco_tips_mengembalikan_daftar_tips(): void
    {
        $user = User::factory()->create();

        TipsHematEnergi::create([
            'judul_tips'  => 'Matikan Lampu Siang Hari',
            'konten'      => 'Manfaatkan cahaya alami sinar matahari.',
            'kategori'    => 'Efisiensi',
            'penghematan' => 'Hemat 10%',
            'is_featured' => true,
        ]);

        $response = $this->actingAs($user, 'sanctum')->getJson('/api/eco-tips');

        $response->assertOk()
            ->assertJson([
                'sukses' => true,
            ])
            ->assertJsonCount(1, 'data.tips')
            ->assertJsonPath('data.tips.0.judul_tips', 'Matikan Lampu Siang Hari');
    }

    public function test_api_eco_tips_pencarian(): void
    {
        $user = User::factory()->create();

        TipsHematEnergi::create([
            'judul_tips' => 'Atur Suhu AC 24 Derajat',
            'konten'     => 'Suhu optimal untuk menghemat energi.',
            'kategori'   => 'Peralatan',
        ]);

        TipsHematEnergi::create([
            'judul_tips' => 'Cabut Steker TV',
            'konten'     => 'Hindari konsumsi daya standby.',
            'kategori'   => 'Standby',
        ]);

        $response = $this->actingAs($user, 'sanctum')->getJson('/api/eco-tips?q=Suhu+AC');

        $response->assertOk()
            ->assertJsonCount(1, 'data.tips')
            ->assertJsonPath('data.tips.0.judul_tips', 'Atur Suhu AC 24 Derajat');
    }
}
