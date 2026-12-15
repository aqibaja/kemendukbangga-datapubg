<?php

namespace Tests\Feature;

use App\Models\Innovation;
use App\Models\PresentationLink;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class NavbarTest extends TestCase
{
    use RefreshDatabase;

    private function createUser(int $roleId): User
    {
        Role::firstOrCreate(['id' => 1], ['nama_role' => 'admin_utama']);
        Role::firstOrCreate(['id' => 2], ['nama_role' => 'user']);

        return User::create([
            'nama' => $roleId === 1 ? 'Admin Utama' : 'Pegawai Test',
            'username' => $roleId === 1 ? 'admin_test' : 'user_test',
            'password' => bcrypt('password'),
            'id_role' => $roleId,
        ]);
    }

    public function test_guest_sees_five_grouped_menus_all_submenus_and_two_presensi_buttons(): void
    {
        $response = $this->get('/about');

        $response->assertOk();

        // 5 kategori utama
        $response->assertSee('Beranda');
        $response->assertSee('Data & Laporan', false);
        $response->assertSee('Layanan');
        $response->assertSee('Inovasi');
        $response->assertSee('Tentang');

        // Submenu publik (izin-sakit & sppd disembunyikan dari navbar publik)
        $response->assertSee('href="/datas"', false);
        $response->assertSee('href="/laporan-capaian"', false);
        $response->assertSee('href="/update-k0-sppg"', false);
        $response->assertSee('href="/update-skp-desa"', false);
        $response->assertSee('Update SKP Desa');
        $response->assertSee('href="/zoomdesk"', false);
        $response->assertDontSee('href="/sppd"', false);
        $response->assertDontSee('Buat Dokumen SPPD');
        $response->assertDontSee('href="/izin-sakit"', false);
        $response->assertDontSee('Izin & Sakit Apel', false);
        $response->assertSee('href="/about"', false);
        $response->assertSee('href="/contact"', false);

        // 2 tombol presensi 1-klik + Login
        $response->assertSee('Apel Senin');
        $response->assertSee('Zoom');
        $response->assertSee('href="/login"', false);
        $response->assertSee('Masuk');
        $response->assertSee('Masuk / Login');
    }

    public function test_non_admin_user_sees_public_menus_and_user_profile_link(): void
    {
        $user = $this->createUser(2);

        $response = $this->actingAs($user)->get('/sppd');

        $response->assertOk();
        $response->assertSee('Data & Laporan', false);
        $response->assertSee('Layanan');
        $response->assertSee('Pegawai Test');
        $response->assertSee('href="/user"', false);
        $response->assertDontSee('Master Pegawai');
    }

    public function test_admin_user_sees_admin_menus(): void
    {
        $admin = $this->createUser(1);

        $response = $this->actingAs($admin)->get('/about');

        $response->assertOk();
        $response->assertSee('Master Pegawai');
        $response->assertSee('Sesi QR');
        $response->assertSee('Izin & Sakit', false);
        $response->assertSee('Voting ASN');
        $response->assertSee('Pengaturan');
        $response->assertSee('Admin Utama');
    }

    public function test_admin_updates_clear_navbar_caches(): void
    {
        $admin = $this->createUser(1);

        $link = PresentationLink::create([
            'name' => 'Apel Senin',
            'key' => 'apel_senin',
            'url' => 'https://example.com/apel-lama',
        ]);

        Innovation::create([
            'title' => 'Portal Lama',
            'url' => 'https://example.com/lama',
            'is_active' => true,
            'order' => 1,
        ]);

        // Prime caches via guest page render
        $this->get('/about')->assertSee('https://example.com/apel-lama')->assertSee('Portal Lama');
        $this->assertTrue(Cache::has('navbar_presentation_links'));
        $this->assertTrue(Cache::has('navbar_active_innovations'));

        // Update presentation link -> clears cache
        $this->actingAs($admin)
            ->postJson(route('presentation-link.update', $link->id), [
                'url' => 'https://example.com/apel-baru',
            ])
            ->assertOk();

        $this->assertFalse(Cache::has('navbar_presentation_links'));

        // Create innovation -> clears cache
        $this->actingAs($admin)
            ->postJson(route('admin.innovations.store'), [
                'title' => 'Portal Baru',
                'url' => 'https://example.com/baru',
                'is_active' => true,
            ])
            ->assertOk();

        $this->assertFalse(Cache::has('navbar_active_innovations'));

        // Switch back to guest to inspect Inovasi dropdown
        Auth::logout();

        $this->get('/about')
            ->assertSee('https://example.com/apel-baru')
            ->assertSee('Portal Baru');
    }

    public function test_izin_sakit_remains_publicly_accessible_and_linked_inside_admin_leaves(): void
    {
        $publicUrl = route('public.leaves.create');

        // Guest tetap bisa buka URL langsung untuk ketua tim, tanpa link /izin-sakit muncul di navbar
        $publicPage = $this->get('/izin-sakit');
        $publicPage->assertOk();
        $publicPage->assertSee('Form Izin & Sakit Apel', false);
        $publicPage->assertDontSee('href="/izin-sakit"', false);

        // Admin melihat tombol salin & buka form publik di halaman /admin/leaves
        $admin = $this->createUser(1);
        $adminPage = $this->actingAs($admin)->get('/admin/leaves');
        $adminPage->assertOk();
        $adminPage->assertSee('Salin Link Form');
        $adminPage->assertSee('Buka Form Publik');
        $adminPage->assertSee($publicUrl, false);
    }
}
