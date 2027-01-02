<?php

namespace Tests\Feature;

use App\Models\Laporan;
use App\Models\Lowongan;
use App\Models\Pesanan;
use App\Models\ProfilJasa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdminBatasanPeranTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin', 'aktif' => true]);
    }

    private function payloadPesan(User $penyedia): array
    {
        return [
            'penyedia_id' => $penyedia->id,
            'slug' => Str::slug($penyedia->name),
            'nama_pemesan' => 'Pemesan',
            'nomor_telepon' => '081234567890',
            'email_pemesan' => 'pemesan@example.com',
            'domisili_pemesan' => 'Sokaraja',
            'kategori' => $penyedia->profilJasa?->kategori ?? ['temani'],
            'titik_ambil' => 'Jl. Mawar No. 1',
            'tanggal_mulai' => now()->addDay()->toDateString(),
            'perkiraan_durasi' => '1-2 jam',
            'catatan_tambahan' => 'tolong bantu',
        ];
    }

    public function test_admin_mendapat_403_di_semua_aksi_user_biasa_termasuk_akses_url_langsung(): void
    {
        $admin = $this->admin();
        $penyedia = User::factory()->create();
        ProfilJasa::factory()->create(['user_id' => $penyedia->id, 'kategori' => ['temani']]);
        $lowongan = Lowongan::factory()->create(['user_id' => $admin->id]);
        $lowonganOrangLain = Lowongan::factory()->create();

        $aksi = [
            ['GET', route('lamaran.create', $lowonganOrangLain->slug)],
            ['POST', route('lamaran.store', $lowonganOrangLain->slug)],
            ['GET', route('dashboard.create-job')],
            ['POST', route('dashboard.create-job.store')],
            ['GET', route('dashboard.create-job.edit', $lowongan)],
            ['PUT', route('dashboard.create-job.update', $lowongan)],
            ['POST', route('dashboard.posts.toggle', $lowongan)],
            ['POST', route('dashboard.posts.tutup', $lowongan)],
            ['GET', route('dashboard.service-form')],
            ['GET', route('pesanan.create', Str::slug($penyedia->name))],
            ['POST', route('pesanan.store')],
        ];

        foreach ($aksi as [$method, $url]) {
            $this->actingAs($admin)->call($method, $url)->assertForbidden();
        }

        $this->assertDatabaseCount('lamarans', 0);
        $this->assertDatabaseCount('pesanan', 0);
        $this->assertDatabaseHas('lowongans', ['id' => $lowongan->id, 'status' => 'aktif']);
        $this->assertDatabaseCount('profil_jasa', 1);
    }

    public function test_admin_tidak_bisa_membuat_atau_mengaktifkan_profil_jasa_lewat_update_profil(): void
    {
        $admin = $this->admin();
        $profilLama = ProfilJasa::factory()->nonaktif()->create([
            'user_id' => $admin->id,
            'nama_profil' => 'Admin Lama',
            'aktif' => false,
        ]);

        $dataJasa = [
            'name' => $admin->name,
            'email' => $admin->email,
            'domisili' => $admin->domisili,
            'jasa_aktif' => 1,
            'nama_profil' => 'Jasa Baru Admin',
            'tarif' => 30000,
            'kategori' => ['temani'],
            'deskripsi' => 'Bantu urusan harian',
            'tersedia' => 1,
        ];

        $this->actingAs($admin)
            ->put(route('dashboard.profile.update'), $dataJasa)
            ->assertForbidden();

        $this->assertDatabaseHas('profil_jasa', [
            'id' => $profilLama->id,
            'nama_profil' => 'Admin Lama',
            'aktif' => false,
        ]);
        $this->assertDatabaseCount('profil_jasa', 1);
    }

    public function test_admin_tetap_bisa_mengubah_data_akun_tanpa_mengubah_data_jasa_lama(): void
    {
        $admin = $this->admin();
        ProfilJasa::factory()->create(['user_id' => $admin->id, 'aktif' => true]);

        $this->actingAs($admin)
            ->put(route('dashboard.profile.update'), [
                'name' => 'Admin Diperbarui',
                'email' => $admin->email,
                'domisili' => 'Sokaraja',
            ])
            ->assertRedirect(route('dashboard.profile'));

        $this->assertDatabaseHas('users', ['id' => $admin->id, 'name' => 'Admin Diperbarui']);
        $this->assertDatabaseHas('profil_jasa', ['user_id' => $admin->id, 'aktif' => true]);
    }

    public function test_admin_tidak_melihat_tombol_dan_form_aksi_user_biasa(): void
    {
        $admin = $this->admin();
        ProfilJasa::factory()->create(['user_id' => $admin->id, 'nama_profil' => 'Jasa Admin Lama']);
        $lowongan = Lowongan::factory()->create(['user_id' => $admin->id]);
        $penyedia = User::factory()->create(['name' => 'Penyedia Jasa']);
        ProfilJasa::factory()->create(['user_id' => $penyedia->id, 'kategori' => ['temani']]);

        $this->actingAs($admin)->get(route('dashboard.profile'))
            ->assertOk()
            ->assertDontSee('Profil jasa saya')
            ->assertDontSee('Buat profil jasa')
            ->assertDontSee('Kelola profil jasa')
            ->assertDontSee('Jasa Admin Lama');

        $this->actingAs($admin)->get(route('dashboard.edit-profile'))
            ->assertOk()
            ->assertDontSee('Status profil jasa')
            ->assertDontSee('Profil Jasa Minta Tolong')
            ->assertDontSee('id="toggle-jasa"', false)
            ->assertDontSee('id="jasa-section"', false);

        $this->actingAs($admin)->get(route('dashboard.posts'))
            ->assertOk()
            ->assertDontSee('Buat Lowongan')
            ->assertDontSee(route('dashboard.create-job.edit', $lowongan), false)
            ->assertDontSee(route('dashboard.posts.toggle', $lowongan), false)
            ->assertDontSee(route('dashboard.posts.tutup', $lowongan), false);

        $this->actingAs($admin)->get(route('jobs.freelance'))
            ->assertOk()
            ->assertDontSee('Pasang lowongan freelance');

        $this->actingAs($admin)->get(route('jobs.fulltime'))
            ->assertOk()
            ->assertDontSee('Pasang lowongan full-time');

        $this->actingAs($admin)->get(route('jobs.show', $lowongan->slug))
            ->assertOk()
            ->assertDontSee('Lamar Sekarang');

        $this->actingAs($admin)->get(route('services.show', Str::slug($penyedia->name)))
            ->assertOk()
            ->assertDontSee(route('pesanan.create', Str::slug($penyedia->name)), false)
            ->assertDontSee('Isi form pemesanan untuk menjelaskan kebutuhan Anda secara lengkap.');
    }

    public function test_user_biasa_tetap_melihat_tombol_dan_form_aksi(): void
    {
        $user = User::factory()->create();
        $lowongan = Lowongan::factory()->create(['user_id' => $user->id]);
        $penyedia = User::factory()->create(['name' => 'Penyedia Jasa']);
        ProfilJasa::factory()->create(['user_id' => $penyedia->id, 'kategori' => ['temani']]);

        $this->actingAs($user)->get(route('dashboard.edit-profile'))
            ->assertOk()
            ->assertSee('Status profil jasa')
            ->assertSee('id="toggle-jasa"', false);

        $this->actingAs($user)->get(route('dashboard.posts'))
            ->assertOk()
            ->assertSee('Buat Lowongan')
            ->assertSee(route('dashboard.create-job.edit', $lowongan), false);

        $this->actingAs($user)->get(route('jobs.freelance'))
            ->assertOk()
            ->assertSee('Pasang lowongan freelance');

        $this->actingAs($user)->get(route('jobs.show', $lowongan->slug))
            ->assertOk()
            ->assertSee('Kelola Postingan Saya');

        $lowonganOrangLain = Lowongan::factory()->create();
        $this->actingAs($user)->get(route('jobs.show', $lowonganOrangLain->slug))
            ->assertOk()
            ->assertSee('Lamar Sekarang');

        $this->actingAs($user)->get(route('services.show', Str::slug($penyedia->name)))
            ->assertOk()
            ->assertSee(route('pesanan.create', Str::slug($penyedia->name)), false);
    }

    public function test_moderasi_admin_tetap_berfungsi(): void
    {
        $admin = $this->admin();
        $pelapor = User::factory()->create();
        $profil = ProfilJasa::factory()->create();
        $laporan = Laporan::factory()->create([
            'pelapor_id' => $pelapor->id,
            'objek_type' => $profil->getMorphClass(),
            'objek_id' => $profil->id,
            'status' => Laporan::STATUS_MENUNGGU,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.laporan.status', $laporan), ['status' => Laporan::STATUS_SEDANG_DITINJAU])
            ->assertRedirect();

        $this->assertDatabaseHas('laporans', [
            'id' => $laporan->id,
            'status' => Laporan::STATUS_SEDANG_DITINJAU,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.laporan.status', $laporan), ['status' => Laporan::STATUS_SELESAI])
            ->assertRedirect();

        $this->actingAs($admin)
            ->post(route('admin.moderasi.nonaktifkan', $laporan), [
                'alasan' => 'Bukti menunjukkan pelanggaran ketentuan layanan.',
                'konfirmasi' => '1',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('profil_jasa', ['id' => $profil->id, 'dinonaktifkan_admin' => true]);
    }
}
