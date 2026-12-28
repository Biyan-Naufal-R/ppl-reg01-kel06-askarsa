<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_form_posts_to_the_login_route(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee(route('login.store'), false);
    }

    public function test_a_registered_user_can_log_in(): void
    {
        $user = User::factory()->create([
            'email' => 'ayu@example.com',
            'password' => 'password123',
        ]);

        $this->followingRedirects()
            ->post(route('login.store'), [
            'email' => 'ayu@example.com',
            'password' => 'password123',
        ])
            ->assertOk()
            ->assertSee('Login berhasil. Selamat datang kembali!')
            ->assertSee('id="status-toast"', false);

        $this->assertAuthenticatedAs($user);
    }

    private function bagianMenu(string $html, string $id, string $akhir): string
    {
        $mulai = strpos($html, 'id="'.$id.'"');
        if ($mulai === false) {
            return '';
        }

        $selesai = strpos($html, $akhir, $mulai);

        return $selesai === false ? substr($html, $mulai) : substr($html, $mulai, $selesai - $mulai);
    }

    public function test_authenticated_user_sees_the_account_menu(): void
    {
        $user = User::factory()->create([
            'name' => 'Ayu Pratama',
            'email' => 'ayu@example.com',
        ]);
        $user->notifications()->create([
            'id' => \Illuminate\Support\Str::uuid()->toString(),
            'type' => 'laporan_status',
            'data' => ['judul' => 'Notifikasi Uji', 'pesan' => 'Pesan uji'],
        ]);

        $html = $this->actingAs($user)
            ->get(route('home'))
            ->assertOk()
            ->assertSee('Ayu Pratama')
            ->assertSee('ayu@example.com')
            ->assertSee('Profil saya')
            ->assertSee('Edit profil / akun')
            ->assertSee(route('logout'), false)
            ->assertSee('data-notification-toggle', false)
            ->getContent();

        $dropdown = $this->bagianMenu($html, 'account-menu', 'data-menu-toggle');
        $mobile = $this->bagianMenu($html, 'mobile-menu', '</header>');

        foreach ([$dropdown, $mobile] as $menu) {
            $this->assertStringContainsString('Profil saya', $menu);
            $this->assertStringContainsString('Edit profil / akun', $menu);
            $this->assertStringContainsString(route('logout'), $menu);
            $this->assertStringNotContainsString('Notifikasi', $menu);
            $this->assertStringNotContainsString('Laporan saya', $menu);
            $this->assertStringNotContainsString('Riwayat Lamaran', $menu);
            $this->assertStringNotContainsString('Dashboard Admin', $menu);
            $this->assertStringNotContainsString('notifikasi belum dibaca', $menu);
        }

        $this->assertStringContainsString('Ayu Pratama', $dropdown);
        $this->assertStringContainsString('ayu@example.com', $dropdown);
        $this->assertStringNotContainsString('bg-red-500', $dropdown);
    }

    public function test_admin_still_sees_admin_menu_in_dropdown_and_mobile_menu(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $html = $this->actingAs($admin)
            ->get(route('home'))
            ->assertOk()
            ->assertSee('data-notification-toggle', false)
            ->getContent();

        $dropdown = $this->bagianMenu($html, 'account-menu', 'data-menu-toggle');
        $mobile = $this->bagianMenu($html, 'mobile-menu', '</header>');

        $this->assertStringContainsString('Dashboard Admin', $dropdown);
        $this->assertStringContainsString('Dashboard Admin', $mobile);
        $this->assertStringContainsString(route('admin.dashboard'), $dropdown);
        $this->assertStringContainsString(route('admin.dashboard'), $mobile);
    }

    public function test_authenticated_user_can_log_out(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('logout'))
            ->assertRedirect(route('home'))
            ->assertSessionHas('status', 'Anda berhasil logout.');

        $this->assertGuest();
    }

    public function test_login_rejects_invalid_credentials(): void
    {
        User::factory()->create([
            'email' => 'ayu@example.com',
            'password' => 'password123',
        ]);

        $this->from(route('login'))
            ->post(route('login.store'), [
                'email' => 'ayu@example.com',
                'password' => 'wrong-password',
            ])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }
}
