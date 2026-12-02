<?php

namespace Tests\Feature\Api;

use App\Models\Perangkat;
use App\Models\User;
use Tests\DatabaseTestCase;

class PerangkatApiTest extends DatabaseTestCase
{
    public function test_tamu_tidak_bisa_mengakses_api_perangkat(): void
    {
        $this->getJson('/api/perangkat')->assertUnauthorized();
        $this->postJson('/api/perangkat', [])->assertUnauthorized();
    }

    public function test_user_bisa_melihat_daftar_perangkat_miliknya_sendiri(): void
    {
        $user1 = User::factory()->create(['email' => 'user1@example.test']);
        $user2 = User::factory()->create(['email' => 'user2@example.test']);

        Perangkat::factory()->create(['email' => $user1->email, 'nama_perangkat' => 'AC Kamar']);
        Perangkat::factory()->create(['email' => $user2->email, 'nama_perangkat' => 'TV Ruang Tamu']);

        $response = $this->actingAs($user1, 'sanctum')->getJson('/api/perangkat');

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.nama_perangkat', 'AC Kamar');
    }

    public function test_user_bisa_menambah_perangkat_baru_via_api(): void
    {
        $user = User::factory()->create(['email' => 'user@example.test']);

        $response = $this->actingAs($user, 'sanctum')->postJson('/api/perangkat', [
            'nama_perangkat'   => 'Lampu LED 10W',
            'daya'             => '10',
            'waktu_penggunaan' => '8',
            'tarif_listrik'    => '1444.7',
        ]);

        $response->assertStatus(201)
            ->assertJson([
                'sukses' => true,
                'pesan'  => 'Perangkat "Lampu LED 10W" berhasil disimpan.',
            ])
            ->assertJsonPath('data.kwh_harian', 0.08);

        $this->assertDatabaseHas('perangkats', [
            'email'          => $user->email,
            'nama_perangkat' => 'Lampu LED 10W',
        ]);
    }

    public function test_validasi_gagal_menambah_perangkat_mengembalikan_422(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user, 'sanctum')->postJson('/api/perangkat', [
            'nama_perangkat'   => '',
            'daya'             => -10,
            'waktu_penggunaan' => 30, // lebih dari 24 jam
            'tarif_listrik'    => 0,
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['nama_perangkat', 'daya', 'waktu_penggunaan', 'tarif_listrik']);
    }

    public function test_user_bisa_melihat_rincian_perangkat_miliknya(): void
    {
        $user = User::factory()->create(['email' => 'user@example.test']);
        $p = Perangkat::factory()->create([
            'email'          => $user->email,
            'nama_perangkat' => 'Kipas Angin',
        ]);

        $response = $this->actingAs($user, 'sanctum')->getJson("/api/perangkat/{$p->id_perangkat}");

        $response->assertOk()
            ->assertJsonPath('data.nama_perangkat', 'Kipas Angin');
    }

    public function test_user_dilarang_melihat_atau_mengubah_perangkat_milik_orang_lain(): void
    {
        $user1 = User::factory()->create(['email' => 'user1@example.test']);
        $user2 = User::factory()->create(['email' => 'user2@example.test']);

        $p = Perangkat::factory()->create([
            'email'          => $user2->email,
            'nama_perangkat' => 'Mesin Cuci User 2',
        ]);

        // Show milik orang lain
        $this->actingAs($user1, 'sanctum')
            ->getJson("/api/perangkat/{$p->id_perangkat}")
            ->assertStatus(403);

        // Update milik orang lain
        $this->actingAs($user1, 'sanctum')
            ->putJson("/api/perangkat/{$p->id_perangkat}", [
                'nama_perangkat'   => 'Coba Ubah',
                'daya'             => 100,
                'waktu_penggunaan' => 2,
                'tarif_listrik'    => 1444.7,
            ])
            ->assertStatus(403);

        // Delete milik orang lain
        $this->actingAs($user1, 'sanctum')
            ->deleteJson("/api/perangkat/{$p->id_perangkat}")
            ->assertStatus(403);
    }

    public function test_user_bisa_mengubah_perangkat_miliknya_sendiri(): void
    {
        $user = User::factory()->create(['email' => 'user@example.test']);
        $p = Perangkat::factory()->create([
            'email'            => $user->email,
            'nama_perangkat'   => 'Kulkas Lama',
            'daya'             => 150,
            'waktu_penggunaan' => 24,
            'tarif_listrik'    => 1444.7,
            'kwh'              => 3.6,
        ]);

        $response = $this->actingAs($user, 'sanctum')->putJson("/api/perangkat/{$p->id_perangkat}", [
            'nama_perangkat'   => 'Kulkas Inverter Baru',
            'daya'             => 80,
            'waktu_penggunaan' => 24,
            'tarif_listrik'    => 1444.7,
        ]);

        $response->assertOk()
            ->assertJsonPath('data.nama_perangkat', 'Kulkas Inverter Baru')
            ->assertJsonPath('data.kwh_harian', 1.92);

        $this->assertDatabaseHas('perangkats', [
            'id_perangkat'   => $p->id_perangkat,
            'nama_perangkat' => 'Kulkas Inverter Baru',
            'daya'           => 80,
        ]);
    }

    public function test_user_bisa_menghapus_perangkat_miliknya_sendiri(): void
    {
        $user = User::factory()->create(['email' => 'user@example.test']);
        $p = Perangkat::factory()->create([
            'email'          => $user->email,
            'nama_perangkat' => 'Perangkat Dihapus',
        ]);

        $response = $this->actingAs($user, 'sanctum')->deleteJson("/api/perangkat/{$p->id_perangkat}");

        $response->assertOk()
            ->assertJson([
                'sukses' => true,
                'pesan'  => 'Perangkat "Perangkat Dihapus" berhasil dihapus.',
            ]);

        $this->assertDatabaseMissing('perangkats', ['id_perangkat' => $p->id_perangkat]);
    }
}
