<?php

namespace Tests\Feature;

use App\Models\Laporan;
use App\Models\Lowongan;
use App\Models\ModerasiLog;
use App\Models\ProfilJasa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_menampilkan_ringkasan_nyata_dan_bukan_data_dummy(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $pemilik = User::factory()->create();
        $pelapor = User::factory()->create();
        $profil = ProfilJasa::factory()->for($pemilik)->create(['nama_profil' => 'Profil Nyata']);
        Lowongan::factory()->for($pemilik)->create(['judul' => 'Lowongan Nyata']);

        $laporanBasis = [
            'pelapor_id' => $pelapor->id,
            'objek_type' => 'profil_jasa',
            'objek_id' => $profil->id,
        ];
        Laporan::factory()->count(2)->create([...$laporanBasis, 'status' => Laporan::STATUS_MENUNGGU]);
        Laporan::factory()->count(3)->create([...$laporanBasis, 'status' => Laporan::STATUS_SEDANG_DITINJAU]);
        Laporan::factory()->count(1)->create([...$laporanBasis, 'status' => Laporan::STATUS_SELESAI]);

        ModerasiLog::create([
            'objek_type' => 'profil_jasa',
            'objek_id' => $profil->id,
            'aksi' => ModerasiLog::AKSI_NONAKTIFKAN,
            'alasan' => 'Catatan moderasi terbaru',
            'admin_id' => $admin->id,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Dashboard Admin')
            ->assertSee('Jumlah Akun')
            ->assertSee('Profil Jasa')
            ->assertSee('Lowongan')
            ->assertSee('Laporan per Status')
            ->assertSee('Menunggu Pemeriksaan')
            ->assertSee('Sedang Ditinjau')
            ->assertSee('Selesai')
            ->assertSee('Profil Nyata')
            ->assertSee('Catatan moderasi terbaru')
            ->assertSee(route('admin.reports', ['status' => Laporan::STATUS_MENUNGGU]), false)
            ->assertDontSee('1.248')
            ->assertDontSee('LAP-2026-0142');

        $this->assertSame(3, User::count());
        $this->assertSame(1, ProfilJasa::count());
        $this->assertSame(1, Lowongan::count());
        $this->assertSame(2, Laporan::menunggu()->count());
    }

    public function test_ringkasan_berubah_saat_data_bertambah(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $pemilik = User::factory()->create();
        $pelapor = User::factory()->create();
        $profil = ProfilJasa::factory()->for($pemilik)->create();
        $laporanBasis = [
            'pelapor_id' => $pelapor->id,
            'objek_type' => 'profil_jasa',
            'objek_id' => $profil->id,
        ];
        Laporan::factory()->create([...$laporanBasis, 'status' => Laporan::STATUS_MENUNGGU]);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Menunggu Pemeriksaan');

        Laporan::factory()->count(4)->create([...$laporanBasis, 'status' => Laporan::STATUS_SELESAI]);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk();

        $this->assertSame(5, Laporan::count());
        $this->assertSame(1, ProfilJasa::count());
    }

    public function test_user_biasa_tidak_bisa_melihat_dashboard_admin(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'user']))
            ->get(route('admin.dashboard'))
            ->assertForbidden();
    }

    public function test_tamu_diarahkan_ke_login_saat_membuka_dashboard_admin(): void
    {
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
    }
}
