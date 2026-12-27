<?php

namespace Tests\Feature;

use App\Models\Lamaran;
use App\Models\Lowongan;
use App\Models\Pesanan;
use App\Models\ProfilJasa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\View;
use Tests\TestCase;

class ActivitySidebarVisibilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_menu_selalu_tampil_dan_menu_kondisional_disembunyikan_untuk_user_baru(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('dashboard.profile'))->assertOk();

        $response->assertSee('Kelola Aktivitas')
            ->assertSee('Profil Jasa Saya')
            ->assertSee('Postingan Saya')
            ->assertSee('Laporan Saya')
            ->assertSee('Notifikasi')
            ->assertSee('Riwayat Lamaran')
            ->assertSee(route('dashboard.applications'), false)
            ->assertDontSee('Pesanan Jasa')
            ->assertDontSee('Permintaan Jasa Masuk')
            ->assertDontSee('Lamaran Saya')
            ->assertDontSee('Pelamar Masuk');

        $view = View::make('components.activity-sidebar');
        $view->render();
        $sidebar = $view->getData()['sidebarMenu'];
        $this->assertSame([
            'pesanan' => false,
            'permintaan' => false,
            'lamaran' => false,
            'pelamar' => false,
        ], $sidebar);
    }

    public function test_pesanan_jasa_tampil_jika_pernah_memesan_jasa(): void
    {
        $pemesan = User::factory()->create();
        $penyedia = User::factory()->create();
        Pesanan::factory()->for($pemesan, 'pelanggan')->for($penyedia, 'penyedia')->selesai()->create();

        $this->actingAs($pemesan)->get(route('dashboard.profile'))
            ->assertOk()
            ->assertSee('Pesanan Jasa')
            ->assertSee('Dalam Proses')
            ->assertSee('Riwayat')
            ->assertDontSee('Permintaan Jasa Masuk');
    }

    public function test_permintaan_jasa_masuk_tampil_jika_profil_aktif_atau_ada_pesanan_masuk_belum_selesai(): void
    {
        $penyedia = User::factory()->create();
        $pemesan = User::factory()->create();

        ProfilJasa::factory()->for($penyedia)->create(['aktif' => true]);

        $this->actingAs($penyedia)->get(route('dashboard.profile'))
            ->assertOk()
            ->assertSee('Permintaan Jasa Masuk');

        ProfilJasa::where('user_id', $penyedia->id)->update(['aktif' => false]);

        $this->actingAs($penyedia)->get(route('dashboard.profile'))
            ->assertOk()
            ->assertDontSee('Permintaan Jasa Masuk');

        Pesanan::factory()->for($pemesan, 'pelanggan')->for($penyedia, 'penyedia')->diproses()->create();

        $this->actingAs($penyedia)->get(route('dashboard.profile'))
            ->assertOk()
            ->assertSee('Permintaan Jasa Masuk');

        Pesanan::query()->where('penyedia_id', $penyedia->id)->update(['status' => Pesanan::STATUS_SELESAI]);

        $this->actingAs($penyedia)->get(route('dashboard.profile'))
            ->assertOk()
            ->assertDontSee('Permintaan Jasa Masuk');
    }

    public function test_lamaran_saya_hanya_tampil_untuk_status_menunggu_atau_diproses(): void
    {
        $pelamar = User::factory()->create();

        Lamaran::factory()->for($pelamar)->create(['status' => Lamaran::STATUS_DITERIMA]);

        $this->actingAs($pelamar)->get(route('dashboard.profile'))
            ->assertOk()
            ->assertDontSee('Lamaran Saya')
            ->assertSee('Riwayat Lamaran');

        Lamaran::factory()->for($pelamar)->create(['status' => Lamaran::STATUS_DIPROSES]);

        $this->actingAs($pelamar)->get(route('dashboard.profile'))
            ->assertOk()
            ->assertSee('Lamaran Saya');
    }

    public function test_pelamar_masuk_tampil_jika_ada_pelamar_di_lowongan_miliknya(): void
    {
        $pemberiKerja = User::factory()->create();
        $pelamar = User::factory()->create();
        $lowongan = Lowongan::factory()->for($pemberiKerja)->create();

        $this->actingAs($pemberiKerja)->get(route('dashboard.profile'))
            ->assertOk()
            ->assertDontSee('Pelamar Masuk');

        Lamaran::factory()->for($pelamar)->for($lowongan, 'lowongan')->create();

        $this->actingAs($pemberiKerja)->get(route('dashboard.profile'))
            ->assertOk()
            ->assertSee('Pelamar Masuk');
    }
}
