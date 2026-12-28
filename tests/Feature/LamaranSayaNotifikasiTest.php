<?php

namespace Tests\Feature;

use App\Models\Lamaran;
use App\Models\Laporan;
use App\Models\Lowongan;
use App\Models\Pesanan;
use App\Models\ProfilJasa;
use App\Models\User;
use App\Notifications\LaporanStatusDiperbarui;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LamaranSayaNotifikasiTest extends TestCase
{
    use RefreshDatabase;

    private function lowongan(User $pemilik, string $status = Lowongan::STATUS_AKTIF): Lowongan
    {
        return Lowongan::factory()->for($pemilik)->create([
            'status' => $status,
            'batas_lamaran' => now()->addDays(7)->toDateString(),
        ]);
    }

    private function lamaran(User $pelamar, Lowongan $lowongan, array $overrides = []): Lamaran
    {
        $path = 'cv/'.$pelamar->id.'-'.uniqid().'.pdf';
        Storage::disk('local')->put($path, "%PDF-1.4\n%CV");

        return Lamaran::factory()->create(array_merge([
            'user_id' => $pelamar->id,
            'lowongan_id' => $lowongan->id,
            'nama_pelamar' => $pelamar->name,
            'email_pelamar' => $pelamar->email,
            'cv_path' => $path,
            'cv_nama' => 'cv-saya.pdf',
            'pesan' => 'Pesan pengantar dari database.',
            'status' => Lamaran::STATUS_MENUNGGU,
        ], $overrides));
    }

    public function test_tc01_tc02_tc05_tc14_daftar_lamaran_hanya_milik_sendiri_dan_status_terbaru(): void
    {
        Storage::fake('local');
        $pemilik = User::factory()->create();
        $pelamar = User::factory()->create(['name' => 'Pelamar Utama']);
        $orangLain = User::factory()->create(['name' => 'Pelamar Lain']);
        $lowonganAktif = $this->lowongan($pemilik);
        $lowonganDitutup = $this->lowongan($pemilik, Lowongan::STATUS_DITUTUP);

        $lamaranSaya = $this->lamaran($pelamar, $lowonganAktif, ['status' => Lamaran::STATUS_DIPROSES]);
        $lamaranRiwayat = $this->lamaran($pelamar, $lowonganDitutup);
        $this->lamaran($orangLain, $lowonganAktif, ['pesan' => 'Rahasia orang lain']);

        $response = $this->actingAs($pelamar)->get(route('dashboard.applications'))->assertOk();

        $response->assertSee($lamaranSaya->lowongan->judul)
            ->assertSee($lamaranRiwayat->lowongan->judul)
            ->assertSee('Diproses')
            ->assertSee('Lihat Detail')
            ->assertDontSee('Rahasia orang lain')
            ->assertDontSee('Pelamar Lain');
    }

    public function test_tc03_tc04_empty_state_tampil_bila_belum_pernah_melamar(): void
    {
        $pelamar = User::factory()->create();

        $this->actingAs($pelamar)
            ->get(route('dashboard.applications'))
            ->assertOk()
            ->assertSee('Belum ada lamaran yang dikirim');
    }

    public function test_tc06_tc07_detail_lamaran_menampilkan_data_database(): void
    {
        Storage::fake('local');
        $pemilik = User::factory()->create();
        $pelamar = User::factory()->create();
        $lowongan = $this->lowongan($pemilik);
        $lamaran = $this->lamaran($pelamar, $lowongan, [
            'status' => Lamaran::STATUS_DITERIMA,
            'pesan' => 'Pesan pengantar khusus.',
        ]);

        $this->actingAs($pelamar)
            ->get(route('lamaran.show', $lamaran))
            ->assertOk()
            ->assertSee($lowongan->judul)
            ->assertSee($pelamar->name)
            ->assertSee('Diterima')
            ->assertSee('Pesan pengantar khusus.')
            ->assertSee('cv-saya.pdf')
            ->assertSee('Unduh CV');
    }

    public function test_tc08_tc09_cv_dapat_dibuka_pelamar_dan_pemilik_lowongan(): void
    {
        Storage::fake('local');
        $pemilik = User::factory()->create();
        $pelamar = User::factory()->create();
        $lamaran = $this->lamaran($pelamar, $this->lowongan($pemilik));

        $this->actingAs($pelamar)->get(route('lamaran.cv', $lamaran))->assertOk();
        $this->actingAs($pemilik)->get(route('lamaran.cv', $lamaran))->assertOk();
    }

    public function test_tc10_tc11_tc12_detail_dan_cv_orang_lain_serta_tamu_ditolak(): void
    {
        Storage::fake('local');
        $pemilik = User::factory()->create();
        $pelamar = User::factory()->create();
        $orangLain = User::factory()->create();
        $lamaran = $this->lamaran($pelamar, $this->lowongan($pemilik));

        $this->get(route('lamaran.show', $lamaran))->assertRedirect(route('login'));
        $this->get(route('lamaran.cv', $lamaran))->assertRedirect(route('login'));

        $this->actingAs($orangLain)->get(route('lamaran.show', $lamaran))->assertForbidden();
        $this->actingAs($orangLain)->get(route('lamaran.cv', $lamaran))->assertForbidden();
    }

    public function test_tc13_cv_tidak_ditemukan_menghasilkan_404_tanpa_path_internal(): void
    {
        Storage::fake('local');
        $pemilik = User::factory()->create();
        $pelamar = User::factory()->create();
        $lamaran = $this->lamaran($pelamar, $this->lowongan($pemilik), [
            'cv_path' => 'cv/file-yang-tidak-ada.pdf',
        ]);

        $response = $this->actingAs($pelamar)->get(route('lamaran.cv', $lamaran))->assertNotFound();
        $response->assertDontSee('storage/app');
    }

    public function test_tc16_notifikasi_lamaran_dibuat_hanya_untuk_pelamar_saat_status_berubah(): void
    {
        Storage::fake('local');
        $pemilik = User::factory()->create();
        $pelamar = User::factory()->create();
        $lowongan = $this->lowongan($pemilik);
        $lamaran = $this->lamaran($pelamar, $lowongan);

        $this->actingAs($pemilik)->post(route('lamaran.proses', $lamaran))->assertRedirect();

        $this->assertSame(Lamaran::STATUS_DIPROSES, $lamaran->fresh()->status);
        $this->assertSame(1, $pelamar->fresh()->notifications()->count());
        $this->assertSame(0, $pemilik->fresh()->notifications()->count());

        $notifikasi = $pelamar->fresh()->notifications()->first();
        $this->assertSame('lamaran', $notifikasi->data['entity_type']);
        $this->assertSame($lamaran->id, $notifikasi->data['entity_id']);
        $this->assertSame(Lamaran::STATUS_MENUNGGU, $notifikasi->data['status_from']);
        $this->assertSame(Lamaran::STATUS_DIPROSES, $notifikasi->data['status_to']);
        $this->assertSame(route('lamaran.show', $lamaran), $notifikasi->data['url']);
    }

    public function test_tc24_tc26_status_lamaran_sama_tidak_membuat_notifikasi_duplikat(): void
    {
        Storage::fake('local');
        $pemilik = User::factory()->create();
        $pelamar = User::factory()->create();
        $lamaran = $this->lamaran($pelamar, $this->lowongan($pemilik));

        $this->actingAs($pemilik)->post(route('lamaran.proses', $lamaran))->assertRedirect();
        $this->actingAs($pemilik)->post(route('lamaran.proses', $lamaran))->assertRedirect();

        $this->assertSame(1, $pelamar->fresh()->notifications()->count());
    }

    public function test_tc30_perubahan_status_lamaran_tanpa_kewenangan_ditolak_tanpa_notifikasi(): void
    {
        Storage::fake('local');
        $pemilik = User::factory()->create();
        $pelamar = User::factory()->create();
        $orangLain = User::factory()->create();
        $lamaran = $this->lamaran($pelamar, $this->lowongan($pemilik));

        $this->actingAs($orangLain)->post(route('lamaran.terima', $lamaran))->assertForbidden();

        $this->assertSame(Lamaran::STATUS_MENUNGGU, $lamaran->fresh()->status);
        $this->assertSame(0, $pelamar->fresh()->notifications()->count());
    }

    public function test_tc15_tc18_tc24_notifikasi_pesanan_dibuat_saat_status_berubah(): void
    {
        $pesanan = Pesanan::factory()->create(['status' => Pesanan::STATUS_MENUNGGU]);
        ProfilJasa::factory()->create(['user_id' => $pesanan->penyedia_id]);

        $this->actingAs($pesanan->penyedia)
            ->post(route('pesanan.terima', $pesanan))
            ->assertRedirect();

        $this->assertSame(Pesanan::STATUS_DIPROSES, $pesanan->fresh()->status);
        $notifikasi = $pesanan->pelanggan->fresh()->notifications()->first();
        $this->assertNotNull($notifikasi);
        $this->assertSame('pesanan', $notifikasi->data['entity_type']);
        $this->assertSame($pesanan->id, $notifikasi->data['entity_id']);
        $this->assertSame(route('pesanan.show', $pesanan), $notifikasi->data['url']);
        $this->assertSame(0, $pesanan->penyedia->fresh()->notifications()->count());
    }

    public function test_tc17_tc18_notifikasi_laporan_dibuat_untuk_pelapor_oleh_admin(): void
    {
        $pelapor = User::factory()->create();
        $admin = User::factory()->create(['role' => 'admin']);
        $laporan = Laporan::factory()->create([
            'pelapor_id' => $pelapor->id,
            'status' => Laporan::STATUS_MENUNGGU,
        ]);

        $this->actingAs($admin)
            ->post(route('laporan.status', $laporan), ['status' => Laporan::STATUS_SEDANG_DITINJAU])
            ->assertRedirect();

        $this->assertSame(Laporan::STATUS_SEDANG_DITINJAU, $laporan->fresh()->status);
        $notifikasi = $pelapor->fresh()->notifications()->first();
        $this->assertNotNull($notifikasi);
        $this->assertSame('laporan', $notifikasi->data['entity_type']);
        $this->assertSame($laporan->id, $notifikasi->data['entity_id']);
        $this->assertSame(route('laporan.show', $laporan), $notifikasi->data['url']);
        $this->assertSame(0, $admin->fresh()->notifications()->count());
    }

    public function test_tc24_tc26_status_laporan_sama_tidak_membuat_notifikasi_duplikat(): void
    {
        $pelapor = User::factory()->create();
        $admin = User::factory()->create(['role' => 'admin']);
        $laporan = Laporan::factory()->create([
            'pelapor_id' => $pelapor->id,
            'status' => Laporan::STATUS_SEDANG_DITINJAU,
        ]);

        $this->actingAs($admin)
            ->post(route('laporan.status', $laporan), ['status' => Laporan::STATUS_SEDANG_DITINJAU])
            ->assertRedirect();

        $this->assertSame(0, $pelapor->fresh()->notifications()->count());
    }

    public function test_tc25_penyimpanan_status_laporan_gagal_tidak_membuat_notifikasi(): void
    {
        $pelapor = User::factory()->create();
        $admin = User::factory()->create(['role' => 'admin']);
        $laporan = Laporan::factory()->create(['pelapor_id' => $pelapor->id]);

        $this->actingAs($admin)
            ->from(route('laporan.show', $laporan))
            ->post(route('laporan.status', $laporan), ['status' => 'status-tidak-valid'])
            ->assertSessionHasErrors('status');

        $this->assertSame(Laporan::STATUS_MENUNGGU, $laporan->fresh()->status);
        $this->assertSame(0, $pelapor->fresh()->notifications()->count());
    }

    public function test_tc30_pelapor_tidak_bisa_mengubah_status_laporannya_sendiri(): void
    {
        $pelapor = User::factory()->create();
        $laporan = Laporan::factory()->create(['pelapor_id' => $pelapor->id]);

        $this->actingAs($pelapor)
            ->post(route('laporan.status', $laporan), ['status' => Laporan::STATUS_SELESAI])
            ->assertForbidden();

        $this->assertSame(Laporan::STATUS_MENUNGGU, $laporan->fresh()->status);
        $this->assertSame(0, $pelapor->fresh()->notifications()->count());
    }

    public function test_tc19_halaman_notifikasi_hanya_menampilkan_notifikasi_akun_sendiri(): void
    {
        $pengguna = User::factory()->create();
        $orangLain = User::factory()->create();
        $laporanSaya = Laporan::factory()->create(['pelapor_id' => $pengguna->id]);
        $laporanOrangLain = Laporan::factory()->create(['pelapor_id' => $orangLain->id]);

        $pengguna->notify(new LaporanStatusDiperbarui($laporanSaya, Laporan::STATUS_MENUNGGU, Laporan::STATUS_SELESAI));
        $orangLain->notify(new LaporanStatusDiperbarui($laporanOrangLain, Laporan::STATUS_MENUNGGU, Laporan::STATUS_SELESAI));

        $notifikasiSaya = $pengguna->fresh()->notifications()->firstOrFail();
        $notifikasiOrangLain = $orangLain->fresh()->notifications()->firstOrFail();
        $notifikasiSaya->update(['data' => array_merge($notifikasiSaya->data, ['pesan' => 'Pesan khusus pemilik akun'])]);
        $notifikasiOrangLain->update(['data' => array_merge($notifikasiOrangLain->data, ['pesan' => 'Pesan rahasia akun lain'])]);

        $this->actingAs($pengguna)
            ->get(route('dashboard.notifications'))
            ->assertOk()
            ->assertSee('Status Laporan Diperbarui')
            ->assertSee('Pesan khusus pemilik akun')
            ->assertDontSee('Pesan rahasia akun lain')
            ->assertDontSee($notifikasiOrangLain->id, false);
    }

    public function test_tc20_tc22_notifikasi_akun_lain_tidak_dapat_diakses_atau_ditandai_dibaca(): void
    {
        $pengguna = User::factory()->create();
        $orangLain = User::factory()->create();
        $laporan = Laporan::factory()->create(['pelapor_id' => $orangLain->id]);
        $orangLain->notify(new LaporanStatusDiperbarui($laporan));
        $notifikasi = $orangLain->fresh()->notifications()->first();

        $this->actingAs($pengguna)
            ->post(route('dashboard.notifications.baca', $notifikasi->id))
            ->assertNotFound();
        $this->actingAs($pengguna)
            ->get(route('dashboard.notifications.buka', $notifikasi->id))
            ->assertNotFound();

        $this->assertNull($orangLain->fresh()->notifications()->first()->read_at);
    }

    public function test_tc21_tc23_tandai_dibaca_dan_tandai_semua_hanya_milik_sendiri(): void
    {
        $pengguna = User::factory()->create();
        $orangLain = User::factory()->create();
        $laporanSaya = Laporan::factory()->create(['pelapor_id' => $pengguna->id]);
        $laporanOrangLain = Laporan::factory()->create(['pelapor_id' => $orangLain->id]);

        $pengguna->notify(new LaporanStatusDiperbarui($laporanSaya));
        $orangLain->notify(new LaporanStatusDiperbarui($laporanOrangLain));

        $notifikasiSaya = $pengguna->fresh()->notifications()->first();

        $this->actingAs($pengguna)
            ->post(route('dashboard.notifications.baca', $notifikasiSaya->id))
            ->assertRedirect();

        $this->assertNotNull($pengguna->fresh()->notifications()->first()->read_at);
        $this->assertNull($orangLain->fresh()->notifications()->first()->read_at);

        $pengguna->notify(new LaporanStatusDiperbarui($laporanSaya));
        $this->actingAs($pengguna)
            ->post(route('dashboard.notifications.baca-semua'))
            ->assertRedirect();

        $this->assertSame(0, $pengguna->fresh()->unreadNotifications()->count());
        $this->assertSame(1, $orangLain->fresh()->unreadNotifications()->count());
    }

    public function test_tc27_membuka_notifikasi_menandai_dibaca_dan_mengarah_ke_detail(): void
    {
        Storage::fake('local');
        $pemilik = User::factory()->create();
        $pelamar = User::factory()->create();
        $lamaran = $this->lamaran($pelamar, $this->lowongan($pemilik));

        $this->actingAs($pemilik)->post(route('lamaran.proses', $lamaran))->assertRedirect();
        $notifikasi = $pelamar->fresh()->notifications()->first();

        $response = $this->actingAs($pelamar)
            ->get(route('dashboard.notifications.buka', $notifikasi->id))
            ->assertRedirect(route('lamaran.show', $lamaran));

        $response->assertSessionMissing('error');
        $this->assertNotNull($pelamar->fresh()->notifications()->first()->read_at);
    }

    public function test_tc28_tc29_notifikasi_tetap_tersimpan_dan_aman_setelah_logout_ganti_akun(): void
    {
        $pengguna = User::factory()->create();
        $laporan = Laporan::factory()->create(['pelapor_id' => $pengguna->id]);
        $pengguna->notify(new LaporanStatusDiperbarui($laporan));

        $this->actingAs($pengguna)->get(route('dashboard.notifications'))->assertOk();
        $this->post(route('logout'))->assertRedirect();
        $this->get(route('dashboard.notifications'))->assertRedirect(route('login'));

        $orangLain = User::factory()->create();
        $this->assertSame(1, $pengguna->fresh()->notifications()->count());
        $this->assertSame(0, $orangLain->fresh()->notifications()->count());
    }
}
