<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminNavigasiTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin', 'aktif' => true]);
    }

    private function bagian(string $html, string $mulaiPenanda, string $akhirPenanda): string
    {
        $mulai = strpos($html, $mulaiPenanda);
        if ($mulai === false) {
            return '';
        }

        $selesai = strpos($html, $akhirPenanda, $mulai);

        return $selesai === false ? substr($html, $mulai) : substr($html, $mulai, $selesai - $mulai);
    }

    /** @return array<string, array{0: string, 1: string}> */
    private function menuAdmin(): array
    {
        return [
            'Dashboard Admin' => 'admin.dashboard',
            'Laporan & Moderasi' => 'admin.reports',
            'Konten Dinonaktifkan' => 'admin.content',
            'Kelola Akun' => 'admin.users',
            'Master Data' => 'admin.master',
        ];
    }

    public function test_sidebar_admin_muat_lima_menu_di_layout_dan_kartu_menu_lama_hilang(): void
    {
        $admin = $this->admin();

        foreach ($this->menuAdmin() as $label => $namaRoute) {
            $html = $this->actingAs($admin)
                ->get(route($namaRoute))
                ->assertOk()
                ->getContent();

            $sidebar = $this->bagian($html, 'id="activity-sidebar"', '</aside>');

            foreach ($this->menuAdmin() as $menuLabel => $menuRoute) {
                $this->assertStringContainsString(e($menuLabel), $sidebar);
                $this->assertStringContainsString(route($menuRoute), $sidebar);
            }

            $this->assertStringContainsString('bg-askarsa-mint font-semibold text-askarsa-ink', $sidebar);
            $this->assertStringContainsString('bg-askarsa-gold', $sidebar);
            $this->assertStringContainsString('M3.98 8.223', $sidebar);
            $this->assertStringNotContainsString('M15 17h5l-1.4-1.4', $sidebar);
            $this->assertStringNotContainsString('lg:grid-cols-[230px_minmax(0,1fr)]', $html);
        }
    }

    public function test_menu_aktif_sesuai_halaman_admin(): void
    {
        $admin = $this->admin();
        $aktif = [
            'admin.dashboard' => 'Dashboard Admin',
            'admin.reports' => 'Laporan & Moderasi',
            'admin.content' => 'Konten Dinonaktifkan',
            'admin.users' => 'Kelola Akun',
            'admin.master' => 'Master Data',
        ];

        foreach ($aktif as $namaRoute => $label) {
            $html = $this->actingAs($admin)->get(route($namaRoute))->assertOk()->getContent();
            $sidebar = $this->bagian($html, 'id="activity-sidebar"', '</aside>');

            foreach ($aktif as $lain => $labelLain) {
                $posisi = strpos($sidebar, '<span>'.e($labelLain).'</span>');
                $this->assertNotFalse($posisi, $labelLain.' tidak ditemukan di sidebar');
                $awal = strrpos(substr($sidebar, 0, $posisi), '<a ');
                $this->assertNotFalse($awal);
                $tagPembuka = substr($sidebar, $awal, $posisi - $awal);
                if ($lain === $namaRoute) {
                    $this->assertStringContainsString('bg-askarsa-mint font-semibold text-askarsa-ink', $tagPembuka);
                } else {
                    $this->assertStringNotContainsString('bg-askarsa-mint font-semibold text-askarsa-ink', $tagPembuka);
                }
            }
        }
    }

    public function test_navbar_admin_hanya_berisi_elemen_yang_diminta_di_desktop_dan_mobile(): void
    {
        $admin = $this->admin();

        foreach (['admin.dashboard', 'home'] as $namaRoute) {
            $html = $this->actingAs($admin)->get(route($namaRoute))->assertOk()->getContent();
            $header = $this->bagian($html, '<header', '</header>');

            $this->assertStringContainsString('data-sidebar-toggle', $header);
            $this->assertStringContainsString('aria-controls="activity-sidebar"', $header);
            $this->assertStringContainsString('ASKARSA', $header);
            $this->assertStringContainsString('href="'.route('admin.dashboard').'"', $header);
            $this->assertDoesNotMatchRegularExpression(
                '/<a[^>]*>Dashboard Admin<\/a>/',
                $header
            );
            $this->assertStringNotContainsString('Lihat Situs', $header);
            $this->assertStringContainsString('data-notification-toggle', $header);
            $this->assertStringContainsString('data-account-toggle', $header);

            $this->assertStringContainsString('data-menu-toggle', $header);
            $this->assertStringContainsString('id="mobile-menu"', $header);

            $desktop = $this->bagian($header, 'aria-label="Navigasi utama"', '</nav>');
            $mobile = $this->bagian($header, 'id="mobile-menu"', '</nav>');

            foreach ([$desktop, $mobile] as $menu) {
                $this->assertStringContainsString(route('home'), $menu);
                $this->assertStringContainsString('Beranda', $menu);
                $this->assertStringContainsString(route('services.index'), $menu);
                $this->assertStringContainsString('Jasa Minta Tolong', $menu);
                $this->assertStringContainsString(route('jobs.freelance'), $menu);
                $this->assertStringContainsString('>Freelance<', $menu);
                $this->assertStringContainsString(route('jobs.fulltime'), $menu);
                $this->assertStringContainsString('>Full-Time<', $menu);
            }
        }
    }

    public function test_login_admin_selalu_mengarah_ke_dashboard_admin(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin@askarsa.test',
            'password' => 'password123',
            'role' => 'admin',
            'aktif' => true,
        ]);

        $this->from(route('services.index'))
            ->post(route('login.store'), [
                'email' => 'admin@askarsa.test',
                'password' => 'password123',
            ])
            ->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($admin);
    }

    public function test_navbar_dan_sidebar_user_biasa_tidak_diubah(): void
    {
        $user = User::factory()->create();

        $html = $this->actingAs($user)->get(route('home'))->assertOk()->getContent();
        $header = $this->bagian($html, '<header', '</header>');
        $sidebar = $this->bagian($html, 'id="activity-sidebar"', '</aside>');

        $this->assertStringContainsString('Jasa Minta Tolong', $header);
        $this->assertStringContainsString('id="mobile-menu"', $header);
        $this->assertStringContainsString('data-menu-toggle', $header);
        $this->assertStringContainsString('Kelola Aktivitas', $sidebar);
        $this->assertStringNotContainsString('Profil Jasa Saya', $sidebar);
        $this->assertStringContainsString('Postingan Saya', $sidebar);
        $this->assertStringNotContainsString('Dashboard Admin', $sidebar);
    }
}
