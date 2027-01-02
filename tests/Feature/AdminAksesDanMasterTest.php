<?php

namespace Tests\Feature;

use App\Models\Laporan;
use App\Models\MasterKategori;
use App\Models\User;
use App\Support\MasterData;
use Database\Seeders\AdminSeeder;
use Database\Seeders\MasterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAksesDanMasterTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin', 'aktif' => true]);
    }

    /** @return array<string, array{0: string, 1: array<string, mixed>}> */
    private function semuaRouteAdmin(): array
    {
        $laporan = Laporan::factory()->create();
        $user = User::factory()->create();

        return [
            'dashboard' => ['GET', route('admin.dashboard')],
            'reports' => ['GET', route('admin.reports')],
            'report-detail' => ['GET', route('admin.report-detail', $laporan)],
            'laporan.status' => ['POST', route('admin.laporan.status', $laporan)],
            'moderasi.nonaktifkan' => ['POST', route('admin.moderasi.nonaktifkan', $laporan)],
            'content' => ['GET', route('admin.content')],
            'moderasi.aktifkan-kembali' => ['POST', route('admin.moderasi.aktifkan-kembali', ['jenis' => 'profil-jasa', 'id' => 1])],
            'users' => ['GET', route('admin.users')],
            'users.status' => ['POST', route('admin.users.status', $user)],
            'master' => ['GET', route('admin.master')],
            'master.kategori.store' => ['POST', route('admin.master.kategori.store')],
        ];
    }

    public function test_admin_bisa_membuka_semua_halaman_dan_melihat_menu_admin(): void
    {
        $this->seed(MasterDataSeeder::class);
        $admin = $this->admin();

        foreach (['admin.dashboard', 'admin.reports', 'admin.content', 'admin.users', 'admin.master'] as $nama) {
            $this->actingAs($admin)
                ->get(route($nama))
                ->assertOk()
                ->assertSee('Dashboard Admin');
        }
    }

    public function test_user_biasa_mendapat_403_di_semua_route_admin_dan_tidak_melihat_menu_admin(): void
    {
        $user = User::factory()->create(['role' => 'user']);

        foreach ($this->semuaRouteAdmin() as [$method, $url]) {
            $this->actingAs($user)
                ->call($method, $url)
                ->assertForbidden();
        }

        $this->actingAs($user)
            ->get(route('admin.dashboard'))
            ->assertForbidden()
            ->assertDontSee(route('admin.dashboard'), false);

        $this->actingAs($user)
            ->get('/')
            ->assertOk()
            ->assertDontSee('Dashboard Admin');
    }

    public function test_tamu_diarahkan_ke_login_saat_membuka_halaman_admin(): void
    {
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
        $this->get(route('admin.users'))->assertRedirect(route('login'));
    }

    public function test_registrasi_publik_tidak_bisa_membuat_akun_admin(): void
    {
        $this->post(route('register.store'), [
            'name' => 'Penyusup',
            'email' => 'penyusup@example.com',
            'domisili' => 'Sokaraja',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'admin',
        ])->assertRedirect();

        $this->assertDatabaseHas('users', [
            'email' => 'penyusup@example.com',
            'role' => 'user',
            'aktif' => true,
        ]);
    }

    public function test_seeder_membuat_admin_dan_master_data(): void
    {
        $this->seed([AdminSeeder::class, MasterDataSeeder::class]);

        $admin = User::where('email', 'admin@askarsa.test')->firstOrFail();
        $this->assertTrue($admin->isAdmin());
        $this->assertTrue($admin->aktif);
        $this->assertGreaterThan(0, MasterKategori::count());
    }

    public function test_admin_bisa_menonaktifkan_dan_mengaktifkan_akun_lain(): void
    {
        $admin = $this->admin();
        $target = User::factory()->create(['name' => 'Warga Biasa', 'aktif' => true]);

        $this->actingAs($admin)
            ->post(route('admin.users.status', $target), [
                'aktif' => 0,
                'alasan' => 'Spam',
                'konfirmasi' => '1',
            ])
            ->assertRedirect();

        $target->refresh();
        $this->assertFalse($target->aktif);
        $this->assertSame('Spam', $target->alasan_nonaktif);
        $this->assertDatabaseHas('akun_status_logs', [
            'user_id' => $target->id,
            'admin_id' => $admin->id,
            'status_aktif' => false,
            'alasan' => 'Spam',
        ]);

        // Akun nonaktif tidak bisa login.
        $this->post(route('login.store'), [
            'email' => $target->email,
            'password' => 'password',
        ])->assertSessionHasErrors('email');

        // Sesi yang sudah aktif ikut diblokir dan di-logout.
        $this->actingAs($target)
            ->get(route('dashboard.profile'))
            ->assertRedirect(route('login'));
        $this->assertGuest();

        $this->actingAs($admin)
            ->post(route('admin.users.status', $target), [
                'aktif' => 1,
                'alasan' => 'Akun dipulihkan setelah verifikasi manual.',
                'konfirmasi' => '1',
            ])
            ->assertRedirect();

        $target->refresh();
        $this->assertTrue($target->aktif);
        $this->assertNull($target->alasan_nonaktif);
        $this->assertDatabaseHas('akun_status_logs', [
            'user_id' => $target->id,
            'admin_id' => $admin->id,
            'status_aktif' => true,
            'alasan' => 'Akun dipulihkan setelah verifikasi manual.',
        ]);
        $this->post(route('login.store'), [
            'email' => $target->email,
            'password' => 'password',
        ])->assertRedirect();
    }

    public function test_admin_tidak_bisa_menonaktifkan_akunnya_sendiri(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->post(route('admin.users.status', $admin), [
                'aktif' => 0,
                'alasan' => 'Spam',
                'konfirmasi' => '1',
            ])
            ->assertForbidden();

        $this->assertTrue($admin->fresh()->aktif);
    }

    public function test_validasi_status_akun_menolak_input_tidak_lengkap(): void
    {
        $admin = $this->admin();
        $target = User::factory()->create(['aktif' => true]);

        // Nonaktif tanpa alasan.
        $response = $this->actingAs($admin)
            ->from(route('admin.users'))
            ->post(route('admin.users.status', $target), [
                'aktif' => 0,
                'konfirmasi' => '1',
                'target_user_id' => $target->id,
            ]);
        $response->assertRedirect(route('admin.users'))
            ->assertSessionHasErrors('alasan');
        $this->assertTrue($target->fresh()->aktif);
        $this->actingAs($admin)
            ->get(route('admin.users'))
            ->assertOk()
            ->assertSee('Alasan wajib diisi.')
            ->assertSee('id="modal-status-akun-'.$target->id.'"', false)
            ->assertDontSee('id="modal-status-akun-'.$target->id.'" class="hidden', false)
            ->assertSee('name="target_user_id" value="'.$target->id.'"', false);

        // "Lainnya" tanpa keterangan.
        $this->actingAs($admin)
            ->from(route('admin.users'))
            ->post(route('admin.users.status', $target), [
                'aktif' => 0,
                'alasan' => 'Lainnya',
                'konfirmasi' => '1',
                'target_user_id' => $target->id,
            ])
            ->assertRedirect(route('admin.users'))
            ->assertSessionHasErrors('keterangan');
        $this->assertTrue($target->fresh()->aktif);
        $this->actingAs($admin)
            ->get(route('admin.users'))
            ->assertOk()
            ->assertSee('Keterangan wajib diisi jika memilih Lainnya.')
            ->assertSee('id="modal-status-akun-'.$target->id.'"', false)
            ->assertDontSee('id="modal-status-akun-'.$target->id.'" class="hidden', false);

        // Aktifkan kembali dengan alasan terlalu pendek.
        $target->forceFill(['aktif' => false, 'alasan_nonaktif' => 'Spam'])->save();
        $this->actingAs($admin)
            ->from(route('admin.users'))
            ->post(route('admin.users.status', $target), [
                'aktif' => 1,
                'alasan' => 'pendek',
                'konfirmasi' => '1',
                'target_user_id' => $target->id,
            ])
            ->assertRedirect(route('admin.users'))
            ->assertSessionHasErrors('alasan');
        $this->assertFalse($target->fresh()->aktif);
        $this->actingAs($admin)
            ->get(route('admin.users'))
            ->assertOk()
            ->assertSee('Alasan pengaktifan minimal 10 karakter.')
            ->assertSee('id="modal-status-akun-'.$target->id.'"', false)
            ->assertDontSee('id="modal-status-akun-'.$target->id.'" class="hidden', false);

        // Tanpa konfirmasi.
        $this->actingAs($admin)
            ->from(route('admin.users'))
            ->post(route('admin.users.status', $target), [
                'aktif' => 1,
                'alasan' => 'Akun dipulihkan setelah verifikasi manual.',
                'target_user_id' => $target->id,
            ])
            ->assertRedirect(route('admin.users'))
            ->assertSessionHasErrors('konfirmasi');
        $this->assertFalse($target->fresh()->aktif);
        $this->actingAs($admin)
            ->get(route('admin.users'))
            ->assertOk()
            ->assertSee('Konfirmasi tindakan wajib dicentang.')
            ->assertSee('id="modal-status-akun-'.$target->id.'"', false)
            ->assertDontSee('id="modal-status-akun-'.$target->id.'" class="hidden', false);

        $this->assertDatabaseCount('akun_status_logs', 0);
    }

    public function test_admin_bisa_menambah_mengubah_dan_menonaktifkan_kategori_tanpa_hapus_permanen(): void
    {
        $this->seed(MasterDataSeeder::class);
        $admin = $this->admin();

        $this->actingAs($admin)
            ->post(route('admin.master.kategori.store'), [
                'grup' => MasterKategori::GRUP_JASA,
                'kode' => 'laundry',
                'label' => 'Laundry',
            ])->assertRedirect();

        $kategori = MasterKategori::where('kode', 'laundry')->firstOrFail();
        $this->assertArrayHasKey('laundry', MasterData::kategoriJasa());

        $this->actingAs($admin)
            ->put(route('admin.master.kategori.update', $kategori), [
                'label' => 'Laundry Express',
                'aktif' => 0,
            ])->assertRedirect();

        $this->assertDatabaseHas('master_kategoris', [
            'id' => $kategori->id,
            'label' => 'Laundry Express',
            'aktif' => false,
        ]);
        $this->assertArrayNotHasKey('laundry', MasterData::kategoriJasa());
        $this->assertArrayNotHasKey('laundry', config('jasa.kategori'));

        $this->actingAs($admin)
            ->get(route('admin.master'))
            ->assertOk()
            ->assertSee('Laundry Express');
    }

    public function test_admin_bisa_menambah_dan_menonaktifkan_wilayah_tanpa_hapus_permanen(): void
    {
        $this->seed(MasterDataSeeder::class);
        $admin = $this->admin();

        $this->actingAs($admin)
            ->post(route('admin.master.wilayah.store'), [
                'kode' => 'Sumbang',
                'label' => 'Sumbang',
            ])->assertRedirect();

        $wilayah = \App\Models\MasterWilayah::where('kode', 'Sumbang')->firstOrFail();
        $this->assertContains('Sumbang', MasterData::kecamatan());

        $this->actingAs($admin)
            ->put(route('admin.master.wilayah.update', $wilayah), [
                'label' => 'Kecamatan Sumbang',
                'aktif' => 0,
            ])->assertRedirect();

        $this->assertDatabaseHas('master_wilayahs', [
            'id' => $wilayah->id,
            'label' => 'Kecamatan Sumbang',
            'aktif' => false,
        ]);
        $this->assertNotContains('Sumbang', MasterData::kecamatan());
    }

    public function test_wilayah_nonaktif_ditolak_oleh_validasi_registrasi(): void
    {
        $this->seed(MasterDataSeeder::class);
        $admin = $this->admin();

        $this->actingAs($admin)
            ->post(route('admin.master.wilayah.store'), [
                'kode' => 'Sumbang',
                'label' => 'Sumbang',
            ])->assertRedirect();

        $wilayah = \App\Models\MasterWilayah::where('kode', 'Sumbang')->firstOrFail();
        $this->actingAs($admin)
            ->put(route('admin.master.wilayah.update', $wilayah), [
                'label' => 'Sumbang',
                'aktif' => 0,
            ])->assertRedirect();

        $this->post(route('register.store'), [
            'name' => 'Warga Sumbang',
            'email' => 'sumbang@example.com',
            'domisili' => 'Sumbang',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertSessionHasErrors('domisili');
    }
}
