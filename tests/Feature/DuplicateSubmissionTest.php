<?php

namespace Tests\Feature;

use App\Models\Perangkat;
use App\Models\TipsHematEnergi;
use App\Models\User;
use Tests\DatabaseTestCase;

class DuplicateSubmissionTest extends DatabaseTestCase
{
    public function test_pengiriman_ganda_tambah_perangkat_dengan_payload_sama_dicegah(): void
    {
        $user = User::factory()->create();

        $payload = [
            'nama_perangkat'   => 'AC Ruang Tamu',
            'daya'             => '1000',
            'waktu_penggunaan' => '8',
            'tarif_listrik'    => '1444',
        ];

        $this->actingAs($user)
            ->post(route('add-device.store'), $payload)
            ->assertRedirect(route('add-device'))
            ->assertSessionHas('success');

        $this->actingAs($user)
            ->from(route('add-device'))
            ->post(route('add-device.store'), $payload)
            ->assertRedirect(route('add-device'))
            ->assertHeader('X-Duplicate-Submission', 'blocked')
            ->assertSessionHas('error');

        $this->assertSame(1, Perangkat::where('email', $user->email)->count());
    }

    public function test_penggunaan_ulang_submission_token_dicegah_meski_payload_berbeda(): void
    {
        $user = User::factory()->create();
        $token = 'token-unik-form-123';

        $this->actingAs($user)
            ->post(route('add-device.store'), [
                '_submission_token' => $token,
                'nama_perangkat'    => 'Kulkas',
                'daya'              => '150',
                'waktu_penggunaan'  => '24',
                'tarif_listrik'     => '1444',
            ])
            ->assertRedirect(route('add-device'))
            ->assertSessionHas('success');

        $this->actingAs($user)
            ->from(route('add-device'))
            ->post(route('add-device.store'), [
                '_submission_token' => $token,
                'nama_perangkat'    => 'Televisi',
                'daya'              => '100',
                'waktu_penggunaan'  => '5',
                'tarif_listrik'     => '1444',
            ])
            ->assertRedirect(route('add-device'))
            ->assertHeader('X-Duplicate-Submission', 'blocked')
            ->assertSessionHas('error');

        $this->assertSame(1, Perangkat::where('email', $user->email)->count());
    }

    public function test_kegagalan_validasi_tidak_mengunci_pengiriman_ulang_yang_valid(): void
    {
        $user = User::factory()->create();
        $token = 'token-validasi-ulang';

        $this->actingAs($user)
            ->from(route('add-device'))
            ->post(route('add-device.store'), [
                '_submission_token' => $token,
                'nama_perangkat'    => 'Kipas Angin',
                'daya'              => '0',
                'waktu_penggunaan'  => '5',
                'tarif_listrik'     => '1444',
            ])
            ->assertRedirect(route('add-device'))
            ->assertSessionHasErrors('daya');

        $this->actingAs($user)
            ->post(route('add-device.store'), [
                '_submission_token' => $token,
                'nama_perangkat'    => 'Kipas Angin',
                'daya'              => '50',
                'waktu_penggunaan'  => '5',
                'tarif_listrik'     => '1444',
            ])
            ->assertRedirect(route('add-device'))
            ->assertSessionHas('success');

        $this->assertSame(1, Perangkat::where('email', $user->email)->count());
    }

    public function test_pengiriman_ganda_admin_tips_dicegah(): void
    {
        $admin = User::factory()->create(['email' => 'admin@gmail.com']);

        $payload = [
            'title'       => 'Matikan Lampu Siang Hari',
            'category'    => 'Efisiensi',
            'savings'     => 'Hemat 10%',
            'description' => 'Gunakan pencahayaan alami di siang hari.',
        ];

        $this->actingAs($admin)
            ->post(route('admin.tips.store'), $payload)
            ->assertRedirect(route('admin.tips'))
            ->assertSessionHas('success');

        $this->actingAs($admin)
            ->from(route('admin.tips'))
            ->post(route('admin.tips.store'), $payload)
            ->assertRedirect(route('admin.tips'))
            ->assertHeader('X-Duplicate-Submission', 'blocked')
            ->assertSessionHas('error');

        $this->assertSame(1, TipsHematEnergi::count());
    }

    public function test_api_duplicate_submission_mengembalikan_status_409(): void
    {
        $user = User::factory()->create();

        $payload = [
            'nama_perangkat'   => 'Dispenser',
            'daya'             => '350',
            'waktu_penggunaan' => '6',
            'tarif_listrik'    => '1444',
        ];

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/perangkat', $payload)
            ->assertStatus(201);

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/perangkat', $payload)
            ->assertStatus(409)
            ->assertHeader('X-Duplicate-Submission', 'blocked')
            ->assertJson([
                'sukses' => false,
            ]);

        $this->assertSame(1, Perangkat::where('email', $user->email)->count());
    }

    public function test_script_prevent_duplicate_submit_tersedia_dan_dimuat_di_halaman(): void
    {
        $this->assertFileExists(public_path('js/prevent-duplicate-submit.js'));

        $this->get('/login')
            ->assertOk()
            ->assertSee('js/prevent-duplicate-submit.js', false);
    }
}
