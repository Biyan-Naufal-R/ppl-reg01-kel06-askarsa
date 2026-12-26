<?php

namespace Tests\Feature;

use App\Models\Laporan;
use App\Models\ProfilJasa;
use App\Models\User;
use App\Notifications\LaporanStatusDiperbarui;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminLaporanTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    public function test_antrean_laporan_bisa_difilter_status_dan_dipaginasi(): void
    {
        $admin = $this->admin();

        for ($i = 0; $i < 12; $i++) {
            Laporan::factory()->create(['status' => Laporan::STATUS_MENUNGGU]);
        }
        $profilDitinjau = ProfilJasa::factory()->create(['nama_profil' => 'Profil Sedang Ditinjau']);
        $profilSelesai = ProfilJasa::factory()->create(['nama_profil' => 'Profil Sudah Selesai']);
        $ditinjau = Laporan::factory()->create([
            'objek_type' => 'profil_jasa',
            'objek_id' => $profilDitinjau->id,
            'status' => Laporan::STATUS_SEDANG_DITINJAU,
        ]);
        $selesai = Laporan::factory()->create([
            'objek_type' => 'profil_jasa',
            'objek_id' => $profilSelesai->id,
            'status' => Laporan::STATUS_SELESAI,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.reports'))
            ->assertOk()
            ->assertSee('Antrean Laporan')
            ->assertSee('Menunggu Pemeriksaan')
            ->assertSee(route('admin.reports', ['status' => Laporan::STATUS_MENUNGGU]), false);

        $this->actingAs($admin)
            ->get(route('admin.reports', ['page' => 2]))
            ->assertOk()
            ->assertSee('Antrean Laporan');

        $this->actingAs($admin)
            ->get(route('admin.reports', ['status' => Laporan::STATUS_SEDANG_DITINJAU]))
            ->assertOk()
            ->assertSee('Profil Sedang Ditinjau')
            ->assertDontSee('Profil Sudah Selesai');

        $this->actingAs($admin)
            ->get(route('admin.reports', ['status' => Laporan::STATUS_SELESAI]))
            ->assertOk()
            ->assertSee('Profil Sudah Selesai')
            ->assertDontSee('Profil Sedang Ditinjau');

        $this->assertSame(12, Laporan::menunggu()->count());
        $this->assertTrue($ditinjau->exists && $selesai->exists);
    }

    public function test_detail_admin_menampilkan_objek_kategori_penjelasan_dan_bukti_privat(): void
    {
        Storage::fake('private');
        $admin = $this->admin();
        $profil = ProfilJasa::factory()->create(['nama_profil' => 'Bantu Bersih Rumah']);
        $bukti = UploadedFile::fake()->createWithContent('bukti.png', file_get_contents(__DIR__.'/../../public/images/icon_banyumas_pwt.jpg'));
        $path = $bukti->store('bukti-laporan', 'private');

        $laporan = Laporan::factory()->create([
            'objek_type' => 'profil_jasa',
            'objek_id' => $profil->id,
            'kategori' => 'penipuan',
            'penjelasan' => 'Penjelasan rahasia pelapor untuk admin.',
            'bukti_path' => $path,
            'bukti_nama' => 'bukti.png',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.report-detail', $laporan))
            ->assertOk()
            ->assertSee('Bantu Bersih Rumah')
            ->assertSee('Penipuan')
            ->assertSee('Penjelasan rahasia pelapor untuk admin.')
            ->assertSee(route('laporan.bukti', $laporan), false);

        $this->actingAs($admin)
            ->get(route('laporan.bukti', $laporan))
            ->assertOk();
    }

    public function test_user_biasa_tidak_bisa_melihat_antrean_detail_atau_bukti_laporan_orang_lain(): void
    {
        $admin = $this->admin();
        $user = User::factory()->create();
        $laporan = Laporan::factory()->create(['pelapor_id' => $admin->id]);

        $this->actingAs($user)->get(route('admin.reports'))->assertForbidden();
        $this->actingAs($user)->get(route('admin.report-detail', $laporan))->assertForbidden();
        $this->actingAs($user)->get(route('laporan.show', $laporan))->assertForbidden();
        $this->actingAs($user)->get(route('laporan.bukti', $laporan))->assertForbidden();
    }

    public function test_status_berubah_berurutan_dan_notifikasi_pelapor_dikirim(): void
    {
        Notification::fake();
        $admin = $this->admin();
        $pelapor = User::factory()->create();
        $laporan = Laporan::factory()->create([
            'pelapor_id' => $pelapor->id,
            'status' => Laporan::STATUS_MENUNGGU,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.laporan.status', $laporan), ['status' => Laporan::STATUS_SEDANG_DITINJAU])
            ->assertRedirect();

        $this->assertSame(Laporan::STATUS_SEDANG_DITINJAU, $laporan->fresh()->status);
        Notification::assertSentTo($pelapor, LaporanStatusDiperbarui::class, 1);

        $this->actingAs($admin)
            ->post(route('laporan.status', $laporan), ['status' => Laporan::STATUS_SELESAI])
            ->assertRedirect();

        $this->assertSame(Laporan::STATUS_SELESAI, $laporan->fresh()->status);
        Notification::assertSentTo($pelapor, LaporanStatusDiperbarui::class, 2);
    }

    public function test_transisi_status_tidak_boleh_melompat_atau_mundur(): void
    {
        Notification::fake();
        $admin = $this->admin();
        $pelapor = User::factory()->create();
        $laporan = Laporan::factory()->create([
            'pelapor_id' => $pelapor->id,
            'status' => Laporan::STATUS_MENUNGGU,
        ]);

        // Melompat: menunggu -> selesai.
        $this->actingAs($admin)
            ->from(route('admin.report-detail', $laporan))
            ->post(route('admin.laporan.status', $laporan), ['status' => Laporan::STATUS_SELESAI])
            ->assertSessionHasErrors('status');

        $this->assertSame(Laporan::STATUS_MENUNGGU, $laporan->fresh()->status);
        Notification::assertNothingSent();

        // Mundur: selesai -> sedang_ditinjau.
        $laporan->update(['status' => Laporan::STATUS_SELESAI]);
        $this->actingAs($admin)
            ->from(route('admin.report-detail', $laporan))
            ->post(route('admin.laporan.status', $laporan), ['status' => Laporan::STATUS_SEDANG_DITINJAU])
            ->assertSessionHasErrors('status');

        $this->assertSame(Laporan::STATUS_SELESAI, $laporan->fresh()->status);
        Notification::assertNothingSent();
    }

    public function test_perubahan_status_tidak_menonaktifkan_konten_secara_otomatis(): void
    {
        $admin = $this->admin();
        $pemilik = User::factory()->create();
        $profil = ProfilJasa::factory()->create(['user_id' => $pemilik->id]);
        $laporan = Laporan::factory()->create([
            'objek_type' => 'profil_jasa',
            'objek_id' => $profil->id,
            'status' => Laporan::STATUS_MENUNGGU,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.laporan.status', $laporan), ['status' => Laporan::STATUS_SEDANG_DITINJAU])
            ->assertRedirect();
        $this->actingAs($admin)
            ->post(route('admin.laporan.status', $laporan), ['status' => Laporan::STATUS_SELESAI])
            ->assertRedirect();

        $this->assertFalse($profil->fresh()->dinonaktifkanOlehAdmin());
        $this->assertTrue($profil->fresh()->aktif);
        $this->get(route('services.index'))->assertOk()->assertSee($profil->nama_profil);
    }

    public function test_pelapor_tidak_bisa_mengubah_status_laporannya_sendiri(): void
    {
        $pelapor = User::factory()->create();
        $laporan = Laporan::factory()->create(['pelapor_id' => $pelapor->id]);

        $this->actingAs($pelapor)
            ->post(route('laporan.status', $laporan), ['status' => Laporan::STATUS_SELESAI])
            ->assertForbidden();

        $this->assertSame(Laporan::STATUS_MENUNGGU, $laporan->fresh()->status);
    }
}
