<?php

namespace Tests\Feature\Api;

use App\Models\TipsHematEnergi;
use App\Models\User;
use Tests\DatabaseTestCase;

class AdminTipsApiTest extends DatabaseTestCase
{
    public function test_user_bukan_admin_ditolak_mengakses_api_admin_tips(): void
    {
        $user = User::factory()->create(['email' => 'biasa@example.test']);

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/admin/tips')
            ->assertStatus(403)
            ->assertJson([
                'sukses' => false,
            ]);
    }

    public function test_admin_bisa_mengakses_daftar_tips(): void
    {
        $admin = User::factory()->create(['email' => 'admin@gmail.com']);

        TipsHematEnergi::create([
            'judul_tips' => 'Tips Admin',
            'konten'     => 'Deskripsi tips admin.',
            'kategori'   => 'Efisiensi',
        ]);

        $response = $this->actingAs($admin, 'sanctum')->getJson('/api/admin/tips');

        $response->assertOk()
            ->assertJson([
                'sukses' => true,
            ])
            ->assertJsonCount(1, 'data.tips');
    }

    public function test_admin_bisa_membuat_tips_baru(): void
    {
        $admin = User::factory()->create(['email' => 'admin@gmail.com']);

        $response = $this->actingAs($admin, 'sanctum')->postJson('/api/admin/tips', [
            'judul_tips'  => 'Gunakan Timer Mesin Cuci',
            'konten'      => 'Cuci pakaian dengan muatan penuh.',
            'kategori'    => 'Laundry',
            'penghematan' => 'Hemat Rp25.000 / bulan',
            'is_featured' => 1,
        ]);

        $response->assertStatus(201)
            ->assertJson([
                'sukses' => true,
            ])
            ->assertJsonPath('data.judul_tips', 'Gunakan Timer Mesin Cuci');

        $this->assertDatabaseHas('tips_hemat_energis', [
            'judul_tips' => 'Gunakan Timer Mesin Cuci',
        ]);
    }

    public function test_admin_bisa_mengubah_tips(): void
    {
        $admin = User::factory()->create(['email' => 'admin@gmail.com']);

        $tip = TipsHematEnergi::create([
            'judul_tips' => 'Judul Lama',
            'konten'     => 'Konten lama',
            'kategori'   => 'Lainnya',
        ]);

        $response = $this->actingAs($admin, 'sanctum')->putJson("/api/admin/tips/{$tip->id_tips}", [
            'judul_tips'  => 'Judul Diperbarui',
            'konten'      => 'Konten diperbarui',
            'kategori'    => 'Efisiensi',
            'penghematan' => 'Hemat 15%',
        ]);

        $response->assertOk()
            ->assertJsonPath('data.judul_tips', 'Judul Diperbarui');

        $this->assertDatabaseHas('tips_hemat_energis', [
            'id_tips'    => $tip->id_tips,
            'judul_tips' => 'Judul Diperbarui',
        ]);
    }

    public function test_admin_bisa_menghapus_tips(): void
    {
        $admin = User::factory()->create(['email' => 'admin@gmail.com']);

        $tip = TipsHematEnergi::create([
            'judul_tips' => 'Tips Dihapus',
            'konten'     => 'Konten yang akan dihapus',
        ]);

        $response = $this->actingAs($admin, 'sanctum')->deleteJson("/api/admin/tips/{$tip->id_tips}");

        $response->assertOk()
            ->assertJson([
                'sukses' => true,
                'pesan'  => 'Tips "Tips Dihapus" berhasil dihapus.',
            ]);

        $this->assertDatabaseMissing('tips_hemat_energis', ['id_tips' => $tip->id_tips]);
    }
}
