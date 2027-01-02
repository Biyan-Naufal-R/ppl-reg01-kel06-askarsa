<?php

namespace Tests\Feature;

use App\Models\Lamaran;
use App\Models\Laporan;
use App\Models\Lowongan;
use App\Models\Pesanan;
use App\Models\ProfilJasa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class NotifikasiPenerimaTeksTest extends TestCase
{
    use RefreshDatabase;

    private function pdf(string $nama = 'cv.pdf'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($nama, "%PDF-1.4\n1 0 obj\n<<>>\nendobj\n%%EOF");
    }

    private function lowongan(User $pemilik, string $status = Lowongan::STATUS_AKTIF): Lowongan
    {
        return Lowongan::factory()->for($pemilik)->create([
            'status' => $status,
            'batas_lamaran' => now()->addDays(7)->toDateString(),
        ]);
    }

    private function lamaran(User $pelamar, Lowongan $lowongan, string $status = Lamaran::STATUS_MENUNGGU): Lamaran
    {
        $path = 'cv/'.$pelamar->id.'-'.uniqid().'.pdf';
        Storage::disk('local')->put($path, "%PDF-1.4\n%CV");

        return Lamaran::factory()->create([
            'user_id' => $pelamar->id,
            'lowongan_id' => $lowongan->id,
            'nama_pelamar' => $pelamar->name,
            'email_pelamar' => $pelamar->email,
            'cv_path' => $path,
            'cv_nama' => 'cv-saya.pdf',
            'pesan' => 'Pesan pengantar.',
            'status' => $status,
        ]);
    }

    /** @return array<string, mixed> */
    private function notifikasiTunggal(User $user, string $type): array
    {
        return $this->notifikasiDenganData($user, ['type' => $type]);
    }

    /** @param array<string, mixed> $kriteria
     *  @return array<string, mixed> */
    private function notifikasiDenganData(User $user, array $kriteria): array
    {
        $cocok = $user->fresh()->notifications()
            ->get()
            ->filter(fn ($notifikasi) => collect($kriteria)->every(
                fn ($nilai, $kunci) => ($notifikasi->data[$kunci] ?? null) === $nilai
            ))
            ->values();

        $this->assertCount(1, $cocok, 'Tidak ditemukan tepat satu notifikasi dengan kriteria: '.json_encode($kriteria));

        return $cocok->first()->data;
    }

    public function test_notifikasi_status_lamaran_ke_pelamar_dengan_teks_exact_dan_tidak_ke_pemilik(): void
    {
        Storage::fake('local');
        $pemilik = User::factory()->create();
        $pelamar = User::factory()->create();
        $lowonganSatu = $this->lowongan($pemilik);
        $lowonganDua = $this->lowongan($pemilik);
        $lamaranSatu = $this->lamaran($pelamar, $lowonganSatu);
        $lamaranDua = $this->lamaran($pelamar, $lowonganDua);

        $this->actingAs($pemilik)->post(route('lamaran.proses', $lamaranSatu))->assertRedirect();
        $dataProses = $this->notifikasiTunggal($pelamar, 'lamaran_status');
        $this->assertSame(
            'Lamaran Anda untuk lowongan '.$lowonganSatu->judul.' sedang diproses.',
            $dataProses['pesan']
        );
        $this->assertSame(route('lamaran.show', $lamaranSatu), $dataProses['url']);
        $this->assertSame(0, $pemilik->fresh()->notifications()->count());

        $this->actingAs($pemilik)->post(route('lamaran.terima', $lamaranSatu))->assertRedirect();
        $dataDiterima = $this->notifikasiDenganData($pelamar, ['type' => 'lamaran_status', 'status_to' => Lamaran::STATUS_DITERIMA]);
        $this->assertSame(
            'Selamat, lamaran Anda untuk lowongan '.$lowonganSatu->judul.' diterima!',
            $dataDiterima['pesan']
        );
        $this->assertSame(0, $pemilik->fresh()->notifications()->count());

        $this->actingAs($pemilik)->post(route('lamaran.tolak', $lamaranDua))->assertRedirect();
        $dataDitolak = $this->notifikasiDenganData($pelamar, ['type' => 'lamaran_status', 'status_to' => Lamaran::STATUS_DITOLAK]);
        $this->assertSame(
            'Mohon maaf, lamaran Anda untuk lowongan '.$lowonganDua->judul.' tidak diterima. Tetap semangat, ya!',
            $dataDitolak['pesan']
        );
        $this->assertSame(0, $pemilik->fresh()->notifications()->count());
    }

    public function test_notifikasi_lamaran_baru_ke_pemberi_kerja_dengan_teks_exact_tanpa_duplikat(): void
    {
        Storage::fake('local');
        $pemilik = User::factory()->create();
        $pelamar = User::factory()->create(['name' => 'Rina Pelamar']);
        $lowongan = $this->lowongan($pemilik);

        $this->actingAs($pelamar)->post(route('lamaran.store', $lowongan->slug), [
            'cv' => $this->pdf(),
        ])->assertRedirect(route('dashboard.applications'));

        $data = $this->notifikasiTunggal($pemilik, 'lamaran_baru');
        $this->assertSame('Rina Pelamar melamar lowongan '.$lowongan->judul.'.', $data['pesan']);
        $this->assertSame(route('dashboard.candidates'), $data['url']);
        $this->assertSame(0, $pelamar->fresh()->notifications()->count());

        $this->actingAs($pemilik)
            ->get(route('dashboard.notifications.buka', $pemilik->fresh()->notifications()->first()->id))
            ->assertRedirect(route('dashboard.candidates'));

        $this->actingAs($pelamar)->post(route('lamaran.store', $lowongan->slug), [
            'cv' => $this->pdf(),
        ])->assertSessionHasErrors('lamaran');

        $this->assertSame(1, $pemilik->fresh()->notifications()->count());
    }

    public function test_notifikasi_status_pesanan_ke_pemesan_dengan_teks_exact(): void
    {
        $diproses = Pesanan::factory()->create([
            'judul' => 'Servis AC',
            'status' => Pesanan::STATUS_MENUNGGU,
        ]);
        ProfilJasa::factory()->create(['user_id' => $diproses->penyedia_id]);

        $this->actingAs($diproses->penyedia)
            ->post(route('pesanan.terima', $diproses))
            ->assertRedirect();

        $data = $this->notifikasiTunggal($diproses->pelanggan, 'pesanan_status');
        $this->assertSame('Pesanan jasa Servis AC Anda sedang dikerjakan.', $data['pesan']);
        $this->assertSame(0, $diproses->penyedia->fresh()->notifications()->count());

        $this->actingAs($diproses->penyedia)
            ->post(route('pesanan.selesaikan', $diproses))
            ->assertRedirect(route('dashboard.permintaan.riwayat'));

        $this->assertSame(
            'Pesanan jasa Servis AC Anda telah selesai.',
            $this->notifikasiDenganData($diproses->pelanggan, ['type' => 'pesanan_status', 'status_to' => Pesanan::STATUS_SELESAI])['pesan']
        );
        $this->assertSame(0, $diproses->penyedia->fresh()->notifications()->count());

        $ditolak = Pesanan::factory()->create([
            'judul' => 'Cat Dinding',
            'status' => Pesanan::STATUS_MENUNGGU,
        ]);
        $this->actingAs($ditolak->penyedia)
            ->post(route('pesanan.tolak', $ditolak), ['alasan' => 'Jadwal penuh pada hari itu.'])
            ->assertRedirect();

        $this->assertSame(
            'Mohon maaf, pesanan jasa Cat Dinding Anda ditolak penyedia.',
            $this->notifikasiDenganData($ditolak->pelanggan, ['type' => 'pesanan_status', 'status_to' => Pesanan::STATUS_DITOLAK])['pesan']
        );
        $this->assertSame(0, $ditolak->penyedia->fresh()->notifications()->count());
    }

    public function test_notifikasi_pesanan_baru_dan_pembatalan_ke_penyedia_dengan_teks_exact(): void
    {
        $penyedia = User::factory()->create(['name' => 'Bima Saputra']);
        ProfilJasa::factory()->create([
            'user_id' => $penyedia->id,
            'nama_profil' => 'Jasa Bima',
            'kategori' => ['antar-jemput'],
            'tarif' => 50000,
        ]);
        $pemesan = User::factory()->create(['name' => 'Sinta Pemesan']);

        $this->actingAs($pemesan)->post(route('pesanan.store'), [
            'penyedia_id' => $penyedia->id,
            'slug' => Str::slug($penyedia->name),
            'nama_pemesan' => 'Sinta Pemesan',
            'nomor_telepon' => '081234567890',
            'email_pemesan' => $pemesan->email,
            'domisili_pemesan' => 'Sokaraja',
            'kategori' => ['antar-jemput'],
            'titik_ambil' => 'Jl. Mawar No. 1',
            'titik_antar' => 'Jl. Melati No. 2',
            'tanggal_mulai' => now()->addDay()->toDateString(),
            'perkiraan_durasi' => '1-2 jam',
        ])->assertRedirect();

        $pesanan = Pesanan::firstOrFail();
        $dataBaru = $this->notifikasiTunggal($penyedia, 'pesanan_baru');
        $this->assertSame('Sinta Pemesan mengirim permintaan untuk jasa Pesan jasa: Jasa Bima.', $dataBaru['pesan']);
        $this->assertSame(route('dashboard.permintaan.proses'), $dataBaru['url']);
        $this->assertSame(0, $pemesan->fresh()->notifications()->count());

        $this->actingAs($penyedia)
            ->get(route('dashboard.notifications.buka', $penyedia->fresh()->notifications()->first()->id))
            ->assertRedirect(route('dashboard.permintaan.proses'));

        $this->actingAs($pemesan)
            ->post(route('pesanan.batalkan', $pesanan))
            ->assertRedirect();

        $dataBatal = $this->notifikasiTunggal($penyedia, 'pesanan_dibatalkan');
        $this->assertSame('pesanan_dibatalkan', $dataBatal['type']);
        $this->assertSame('Sinta Pemesan membatalkan pesanan jasa Pesan jasa: Jasa Bima.', $dataBatal['pesan']);
        $this->assertSame(route('dashboard.permintaan.proses'), $dataBatal['url']);
        $this->assertSame(2, $penyedia->fresh()->notifications()->count());

        $dataPemesan = $this->notifikasiTunggal($pemesan, 'pesanan_status');
        $this->assertSame('Pesanan jasa Pesan jasa: Jasa Bima Anda telah dibatalkan.', $dataPemesan['pesan']);
    }

    public function test_notifikasi_status_laporan_ke_pelapor_dengan_teks_exact(): void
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

        $data = $this->notifikasiTunggal($pelapor, 'laporan_status');
        $this->assertSame('Laporan Anda sedang ditinjau.', $data['pesan']);
        $this->assertSame(route('laporan.show', $laporan), $data['url']);
        $this->assertSame(0, $admin->fresh()->notifications()->count());

        $this->actingAs($admin)
            ->post(route('laporan.status', $laporan), ['status' => Laporan::STATUS_SELESAI])
            ->assertRedirect();

        $this->assertSame(
            'Laporan Anda telah selesai ditinjau.',
            $this->notifikasiDenganData($pelapor, ['type' => 'laporan_status', 'status_to' => Laporan::STATUS_SELESAI])['pesan']
        );
        $this->assertSame(0, $admin->fresh()->notifications()->count());
    }

    public function test_status_tidak_berubah_tidak_membuat_notifikasi_pada_semua_alur(): void
    {
        Storage::fake('local');
        $pemilik = User::factory()->create();
        $pelamar = User::factory()->create();
        $admin = User::factory()->create(['role' => 'admin']);
        $lamaran = $this->lamaran($pelamar, $this->lowongan($pemilik), Lamaran::STATUS_DIPROSES);
        $laporan = Laporan::factory()->create([
            'pelapor_id' => $pelamar->id,
            'status' => Laporan::STATUS_SEDANG_DITINJAU,
        ]);
        $pesanan = Pesanan::factory()->create(['status' => Pesanan::STATUS_MENUNGGU]);

        $this->actingAs($pemilik)->post(route('lamaran.proses', $lamaran))->assertSessionHasErrors('status');
        $this->actingAs($admin)->post(route('laporan.status', $laporan), ['status' => Laporan::STATUS_SEDANG_DITINJAU])->assertRedirect();
        $this->actingAs($pesanan->penyedia)->post(route('pesanan.selesaikan', $pesanan))->assertSessionHasErrors('status');
        $this->actingAs($pesanan->pelanggan)->post(route('pesanan.terima', $pesanan))->assertForbidden();

        $this->assertSame(0, $pelamar->fresh()->notifications()->count());
        $this->assertSame(0, $pesanan->pelanggan->fresh()->notifications()->count());
        $this->assertSame(0, $pesanan->penyedia->fresh()->notifications()->count());
    }

    public function test_halaman_lamaran_saya_tetap_menampilkan_semua_status(): void
    {
        Storage::fake('local');
        $pemilik = User::factory()->create();
        $pelamar = User::factory()->create();
        $diterima = $this->lamaran($pelamar, $this->lowongan($pemilik), Lamaran::STATUS_DITERIMA);
        $ditolak = $this->lamaran($pelamar, $this->lowongan($pemilik, Lowongan::STATUS_DITUTUP), Lamaran::STATUS_DITOLAK);

        $this->actingAs($pelamar)
            ->get(route('dashboard.applications'))
            ->assertOk()
            ->assertSee('Lamaran Saya')
            ->assertDontSee('Riwayat Lamaran')
            ->assertSee(route('dashboard.applications'), false)
            ->assertSee($diterima->lowongan->judul)
            ->assertSee($ditolak->lowongan->judul)
            ->assertSee('Diterima')
            ->assertSee('Ditolak');
    }

    public function test_paginasi_pelamar_masuk_membawa_filter_dan_pencarian(): void
    {
        Storage::fake('local');
        $this->freezeTime();
        $pemilik = User::factory()->create();
        $lowongan = $this->lowongan($pemilik);

        for ($i = 1; $i <= 12; $i++) {
            $pelamar = User::factory()->create(['name' => sprintf('Pelamar %02d', $i)]);
            $this->lamaran($pelamar, $lowongan);
        }

        $response = $this->actingAs($pemilik)
            ->get(route('dashboard.candidates', ['q' => 'Pelamar', 'status' => Lamaran::STATUS_MENUNGGU]))
            ->assertOk();

        $halamanSatu = $response->viewData('lamarans');
        $this->assertSame(10, $halamanSatu->count());
        $this->assertSame(12, $halamanSatu->total());
        $this->assertStringContainsString('q=Pelamar', (string) $halamanSatu->nextPageUrl());
        $this->assertStringContainsString('status=menunggu', (string) $halamanSatu->nextPageUrl());

        $this->actingAs($pemilik)
            ->get(route('dashboard.candidates', ['q' => 'Pelamar', 'status' => Lamaran::STATUS_MENUNGGU, 'page' => 2]))
            ->assertOk()
            ->assertSee('Pelamar 11')
            ->assertSee('Pelamar 12')
            ->assertDontSee('Pelamar 01');
    }

    public function test_urutan_kedua_id_membuat_pelamar_masuk_konsisten_saat_created_at_sama(): void
    {
        Storage::fake('local');
        $pemilik = User::factory()->create();
        $lowongan = $this->lowongan($pemilik);
        $waktuAwal = now()->subHour()->startOfSecond();

        $lama1 = $this->lamaran(User::factory()->create(), $lowongan);
        $lama2 = $this->lamaran(User::factory()->create(), $lowongan);
        $lama3 = $this->lamaran(User::factory()->create(), $lowongan);
        foreach ([$lama1, $lama2, $lama3] as $lamaran) {
            $lamaran->forceFill(['created_at' => $waktuAwal, 'updated_at' => $waktuAwal])->saveQuietly();
        }

        $baru = $this->lamaran(User::factory()->create(), $lowongan);
        $baru->forceFill(['created_at' => $waktuAwal->copy()->addMinute(), 'updated_at' => now()])->saveQuietly();

        $ids = $this->actingAs($pemilik)
            ->get(route('dashboard.candidates'))
            ->assertOk()
            ->viewData('lamarans')
            ->pluck('id')
            ->all();

        $this->assertSame([$baru->id, $lama1->id, $lama2->id, $lama3->id], $ids);
    }

    public function test_badge_notifikasi_menampilkan_jumlah_belum_dibaca_dan_maksimal_lima_terbaru(): void
    {
        $pengguna = User::factory()->create();
        $orangLain = User::factory()->create();

        for ($i = 1; $i <= 7; $i++) {
            $pengguna->notifications()->create([
                'id' => Str::uuid()->toString(),
                'type' => 'laporan_status',
                'data' => [
                    'judul' => 'Notifikasi Uji',
                    'pesan' => 'Pesan uji #'.$i,
                    'url' => route('dashboard.notifications'),
                ],
                'created_at' => now()->subMinutes(7 - $i),
            ]);
        }

        $orangLain->notifications()->create([
            'id' => Str::uuid()->toString(),
            'type' => 'laporan_status',
            'data' => ['judul' => 'Notifikasi Orang Lain', 'pesan' => 'Pesan milik orang lain'],
        ]);

        $this->actingAs($pengguna)
            ->get(route('dashboard.applications'))
            ->assertOk()
            ->assertSee('7 notifikasi belum dibaca')
            ->assertSee('Pesan uji #7')
            ->assertSee('Pesan uji #3')
            ->assertDontSee('Pesan uji #2')
            ->assertDontSee('Pesan uji #1')
            ->assertDontSee('Pesan milik orang lain');

        $this->actingAs($pengguna)
            ->post(route('dashboard.notifications.baca-semua'))
            ->assertRedirect();

        $this->actingAs($pengguna)
            ->get(route('dashboard.applications'))
            ->assertOk()
            ->assertDontSee('notifikasi belum dibaca');

        $this->assertSame(0, $pengguna->fresh()->unreadNotifications()->count());
        $this->assertSame(1, $orangLain->fresh()->notifications()->count());
    }
}
