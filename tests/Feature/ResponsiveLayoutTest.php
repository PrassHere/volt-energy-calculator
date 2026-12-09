<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\DatabaseTestCase;

class ResponsiveLayoutTest extends DatabaseTestCase
{
    public function test_asset_script_navigasi_mobile_tersedia(): void
    {
        $this->assertFileExists(public_path('js/mobile-nav.js'));
    }

    public function test_halaman_pengguna_memiliki_sidebar_drawer_tombol_hamburger_dan_layout_responsif(): void
    {
        $user = User::factory()->create(['email' => 'mobile@example.test']);

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertOk()
            ->assertSee('id="btnMobileNav"', false)
            ->assertSee('id="btnCloseMobileNav"', false)
            ->assertSee('id="sidebarNav"', false)
            ->assertSee('id="mobileNavBackdrop"', false)
            ->assertSee('-translate-x-full lg:translate-x-0', false)
            ->assertSee('ml-0 lg:ml-[230px]', false)
            ->assertSee('js/mobile-nav.js', false);
    }

    public function test_halaman_admin_juga_memiliki_navigasi_mobile_responsif(): void
    {
        $admin = User::factory()->create(['email' => 'admin@gmail.com']);

        $response = $this->actingAs($admin)->get(route('admin.tips'));

        $response->assertOk()
            ->assertSee('id="btnMobileNav"', false)
            ->assertSee('id="sidebarNav"', false)
            ->assertSee('Kelola Tips')
            ->assertDontSee('Halaman Utama');
    }

    public function test_halaman_utama_lainnya_dapat_dirender_dengan_kelas_responsif(): void
    {
        $user = User::factory()->create(['email' => 'pages@example.test']);

        $this->actingAs($user)->get(route('add-device'))
            ->assertOk()
            ->assertSee('id="btnMobileNav"', false);

        $this->actingAs($user)->get(route('history'))
            ->assertOk()
            ->assertSee('id="btnMobileNav"', false);

        $this->actingAs($user)->get(route('analytics'))
            ->assertOk()
            ->assertSee('id="toggle-week"', false);

        $this->actingAs($user)->get(route('eco-tips'))
            ->assertOk()
            ->assertSee('id="btnMobileNav"', false);

        $this->actingAs($user)->get(route('profil'))
            ->assertOk()
            ->assertSee('id="btnMobileNav"', false);
    }
}
