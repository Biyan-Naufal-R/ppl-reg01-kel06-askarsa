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

class AkunNonaktifDanModerasiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin', 'aktif' => true]);
    }

    private function nonaktifkanAkun(User $admin, User $target, string $alasan = 'Penipuan', ?string $keterangan = null)
    {
        $payload = [
            'aktif' => 0,
            'alasan' => $alasan,
            'konfirmasi' => '1',
        ];
        if ($keterangan !== null) {
            $payload['keterangan'] = $keterangan;
        }

        return $this->actingAs($admin)->post(route('admin.users.status', $target), $payload);
    }

    private function aktifkanAkun(User $admin, User $target, string $alasan = 'Akun telah diverifikasi ulang dengan baik')
    {
        return $this->actingAs($admin)->post(route('admin.users.status', $target), [
            'aktif' => 1,
            'alasan' => $alasan,
            'konfirmasi' => '1',
        ]);
    }

    private function moderasiNonaktifkan(User $admin, ProfilJasa|Lowongan $objek, string $alasan = 'Konten melanggar aturan komunitas')
    {
        $laporan = Laporan::factory()->create([
            'objek_type' => $objek->getMorphClass(),
            'objek_id' => $objek->id,
            'status' => Laporan::STATUS_SELESAI,
        ]);

        return $this->actingAs($admin)->post(route('admin.moderasi.nonaktifkan', $laporan), [
            'alasan' => $alasan,
            'konfirmasi' => '1',
        ]);
    }

    private function pdf(string $nama = 'cv.pdf'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($nama, "%PDF-1.4\n%%EOF");
    }

    /** @return array<string, mixed> */
    private function payloadPesan(User $penyedia): array
    {
        return [
            'penyedia_id' => $penyedia->id,
            'slug' => Str::slug($penyedia->name),
            'nama_pemesan' => 'Pemesan Uji',
            'nomor_telepon' => '081234567890',
            'email_pemesan' => 'pemesan@example.com',
            'domisili_pemesan' => 'Sokaraja',
            'kategori' => ['temani'],
            'titik_ambil' => 'Jl. Mawar No. 1',
            'tanggal_mulai' => now()->addDay()->toDateString(),
            'perkiraan_durasi' => '1-2 jam',
            'catatan_tambahan' => 'Mohon bantuannya.',
        ];
    }

    private function notifikasiDenganType(User $user, string $type)
    {
        return $user->fresh()->notifications()
            ->get()
            ->filter(fn ($n) => ($n->data['type'] ?? null) === $type)
            ->values();
    }

    public function test_tiga_kasus_login_akun_nonaktif_password_salah_dan_alasan_kosong(): void
    {
        $aktif = User::factory()->create([
            'email' => 'aktif@example.com',
            'password' => 'password123',
            'aktif' => true,
        ]);

        // 1. Email dan password benar pada akun aktif -> berhasil login.
        $this->from(route('login'))->post(route('login.store'), [
            'email' => $aktif->email,
            'password' => 'password123',
        ])->assertRedirect();
        $this->assertAuthenticatedAs($aktif);
        $this->post(route('logout'))->assertRedirect(route('home'));

        // 2. Password salah pada akun aktif maupun nonaktif -> pesan generik tetap sama.
        $this->from(route('login'))->post(route('login.store'), [
            'email' => $aktif->email,
            'password' => 'salah-password',
        ])->assertRedirect(route('login'))
            ->assertSessionHasErrors(['email' => 'Email atau password tidak sesuai.']);
        $this->assertGuest();

        $nonaktif = User::factory()->create([
            'email' => 'nonaktif@example.com',
            'password' => 'password123',
            'aktif' => false,
            'alasan_nonaktif' => 'Penipuan',
        ]);

        // 3. Email dan password benar pada akun nonaktif -> pesan alasan nonaktif.
        $pesanNonaktif = 'Akun Anda telah dinonaktifkan karena melakukan pelanggaran: Penipuan. Hubungi admin untuk informasi lebih lanjut.';
        $this->from(route('login'))->post(route('login.store'), [
            'email' => $nonaktif->email,
            'password' => 'password123',
        ])->assertRedirect(route('login'))
            ->assertSessionHasErrors(['email' => $pesanNonaktif]);
        $this->assertGuest();
        $this->get(route('login'))->assertOk()->assertSee($pesanNonaktif, false);

        // Akun nonaktif dengan password salah tetap pesan kredensial salah.
        $this->from(route('login'))->post(route('login.store'), [
            'email' => $nonaktif->email,
            'password' => 'salah-password',
        ])->assertRedirect(route('login'))
            ->assertSessionHasErrors(['email' => 'Email atau password tidak sesuai.']);
        $this->assertGuest();

        // Alasan belum tersimpan -> bagian alasan dihilangkan.
        $tanpaAlasan = User::factory()->create([
            'email' => 'tanpaalasan@example.com',
            'password' => 'password123',
            'aktif' => false,
            'alasan_nonaktif' => null,
        ]);
        $pesanTanpaAlasan = 'Akun Anda telah dinonaktifkan. Hubungi admin untuk informasi lebih lanjut.';
        $this->from(route('login'))->post(route('login.store'), [
            'email' => $tanpaAlasan->email,
            'password' => 'password123',
        ])->assertSessionHasErrors(['email' => $pesanTanpaAlasan]);
        $this->assertGuest();
        $this->get(route('login'))->assertOk()->assertSee($pesanTanpaAlasan, false);
    }

    public function test_login_nonaktif_lainnya_memakai_keterangan(): void
    {
        $admin = $this->admin();
        $target = User::factory()->create([
            'password' => 'password123',
            'aktif' => true,
        ]);

        $this->nonaktifkanAkun($admin, $target, 'Lainnya', 'Terbukti membuat penawaran fiktif')
            ->assertSessionHasNoErrors();

        $this->assertFalse($target->fresh()->aktif);
        $this->assertSame('Terbukti membuat penawaran fiktif', $target->fresh()->alasan_nonaktif);
        $this->assertDatabaseHas('akun_status_logs', [
            'user_id' => $target->id,
            'status_aktif' => false,
            'alasan' => 'Lainnya: Terbukti membuat penawaran fiktif',
        ]);

        $pesan = 'Akun Anda telah dinonaktifkan karena melakukan pelanggaran: Terbukti membuat penawaran fiktif. Hubungi admin untuk informasi lebih lanjut.';
        $this->post(route('logout'));
        $this->post(route('login.store'), [
            'email' => $target->email,
            'password' => 'password123',
        ])->assertSessionHasErrors(['email' => $pesan]);
        $this->assertGuest();
    }

    public function test_user_yang_sedang_login_otomatis_logout_dengan_pesan_alasan_saat_dinonaktifkan(): void
    {
        $admin = $this->admin();
        $target = User::factory()->create(['aktif' => true, 'domisili' => 'Sokaraja']);

        $this->actingAs($target)->get(route('dashboard.profile'))->assertOk();

        $this->nonaktifkanAkun($admin, $target, 'Pelecehan atau perilaku kasar')->assertSessionHasNoErrors();

        $pesan = 'Akun Anda telah dinonaktifkan karena melakukan pelanggaran: Pelecehan atau perilaku kasar. Hubungi admin untuk informasi lebih lanjut.';
        $this->actingAs($target)->get(route('dashboard.profile'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors(['email' => $pesan]);
        $this->assertGuest();
        $this->get(route('login'))->assertOk()->assertSee($pesan, false);

        // Sesi lain yang mencoba aksi transaksi juga langsung diputus tanpa membuat data.
        $penyedia = User::factory()->create();
        $target2 = User::factory()->create(['aktif' => false, 'alasan_nonaktif' => null]);
        $this->actingAs($target2)->post(route('pesanan.store'), $this->payloadPesan($penyedia))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors(['email' => 'Akun Anda telah dinonaktifkan. Hubungi admin untuk informasi lebih lanjut.']);
        $this->assertDatabaseCount('pesanan', 0);
    }

    public function test_akun_nonaktif_tidak_bisa_posting_memesan_melamar_maupun_memproses(): void
    {
        $nonaktif = User::factory()->create([
            'aktif' => false,
            'alasan_nonaktif' => 'Penipuan',
        ]);
        $orangLain = User::factory()->create(['aktif' => true]);
        ProfilJasa::factory()->create(['user_id' => $orangLain->id, 'kategori' => ['temani'], 'aktif' => true, 'tersedia' => true]);
        $lowonganOrangLain = Lowongan::factory()->create(['user_id' => $orangLain->id, 'status' => Lowongan::STATUS_AKTIF]);
        $lowonganMilikSendiri = Lowongan::factory()->create(['user_id' => $nonaktif->id]);
        $lamaranMasuk = Lamaran::factory()->create([
            'lowongan_id' => $lowonganMilikSendiri->id,
            'status' => Lamaran::STATUS_MENUNGGU,
        ]);
        $pesananMasuk = Pesanan::factory()->create([
            'penyedia_id' => $nonaktif->id,
            'pelanggan_id' => $orangLain->id,
            'status' => Pesanan::STATUS_MENUNGGU,
        ]);

        // Posting lowongan.
        $this->actingAs($nonaktif)->post(route('dashboard.create-job.store'), [
            'judul' => 'Lowongan Baru Ditolak',
        ])->assertRedirect(route('login'));
        $this->assertDatabaseMissing('lowongans', ['judul' => 'Lowongan Baru Ditolak']);

        // Memesan jasa orang lain.
        $this->actingAs($nonaktif)->post(route('pesanan.store'), $this->payloadPesan($orangLain))
            ->assertRedirect(route('login'));
        $this->assertSame(1, Pesanan::count());

        // Melamar lowongan.
        $this->actingAs($nonaktif)->post(route('lamaran.store', $lowonganOrangLain->slug), [
            'cv' => $this->pdf(),
        ])->assertRedirect(route('login'));
        $this->assertSame(1, Lamaran::count());

        // Memproses pesanan maupun lamaran yang masuk kepadanya.
        $this->actingAs($nonaktif)->post(route('pesanan.terima', $pesananMasuk))
            ->assertRedirect(route('login'));
        $this->assertSame(Pesanan::STATUS_MENUNGGU, $pesananMasuk->fresh()->status);

        $this->actingAs($nonaktif)->post(route('lamaran.tolak', $lamaranMasuk))
            ->assertRedirect(route('login'));
        $this->assertSame(Lamaran::STATUS_MENUNGGU, $lamaranMasuk->fresh()->status);
    }

    public function test_akun_nonaktif_menyembunyikan_konten_dari_publik_url_dan_transaksi_lalu_pulih(): void
    {
        $admin = $this->admin();
        $penyedia = User::factory()->create(['name' => 'Bima Karya Sejahtera', 'aktif' => true]);
        $profil = ProfilJasa::factory()->create([
            'user_id' => $penyedia->id,
            'nama_profil' => 'Jasa Bima Karya',
            'kategori' => ['temani'],
            'aktif' => true,
            'tersedia' => true,
        ]);
        $lowongan = Lowongan::factory()->create([
            'user_id' => $penyedia->id,
            'judul' => 'Lowongan Kreator Karya',
            'kategori' => 'Freelance',
            'status' => Lowongan::STATUS_AKTIF,
            'batas_lamaran' => now()->addDays(7)->toDateString(),
        ]);
        $slugJasa = Str::slug($penyedia->name);
        $pemesan = User::factory()->create(['name' => 'Calon Pemesan']);
        $pelamar = User::factory()->create(['name' => 'Calon Pelamar']);

        // Sebelum dinonaktifkan: tampil di daftar dan URL detail.
        $this->get(route('home'))->assertOk()->assertSee('Jasa Bima Karya')->assertSee('Lowongan Kreator Karya');
        $this->get(route('services.index'))->assertOk()->assertSee('Jasa Bima Karya');
        $this->get(route('services.show', $slugJasa))->assertOk();
        $this->get(route('jobs.freelance'))->assertOk()->assertSee('Lowongan Kreator Karya');
        $this->get(route('jobs.show', $lowongan->slug))->assertOk();

        $this->nonaktifkanAkun($admin, $penyedia, 'Informasi palsu')->assertSessionHasNoErrors();

        // Hilang dari halaman publik.
        $this->get(route('home'))->assertOk()->assertDontSee('Jasa Bima Karya')->assertDontSee('Lowongan Kreator Karya');
        $this->get(route('services.index'))->assertOk()->assertDontSee('Jasa Bima Karya');
        $this->get(route('jobs.freelance'))->assertOk()->assertDontSee('Lowongan Kreator Karya');
        $this->get(route('jobs.fulltime'))->assertOk()->assertDontSee('Lowongan Kreator Karya');

        // Hilang juga lewat URL langsung.
        $this->get(route('services.show', $slugJasa))->assertNotFound();
        $this->get(route('jobs.show', $lowongan->slug))->assertNotFound();

        // Menolak transaksi baru (pesan jasa dan lamar).
        $this->actingAs($pemesan)->get(route('pesanan.create', $slugJasa))->assertNotFound();
        $this->actingAs($pemesan)->post(route('pesanan.store'), $this->payloadPesan($penyedia))->assertNotFound();
        $this->actingAs($pelamar)->get(route('lamaran.create', $lowongan->slug))->assertNotFound();
        $this->actingAs($pelamar)->post(route('lamaran.store', $lowongan->slug), [
            'cv' => $this->pdf(),
            'pesan' => 'Saya siap melamar.',
        ])->assertNotFound();

        $this->assertDatabaseCount('pesanan', 0);
        $this->assertDatabaseCount('lamarans', 0);

        // Data dan status milik pemilik tidak dihapus / tidak diubah otomatis.
        $this->assertDatabaseHas('profil_jasa', ['id' => $profil->id, 'aktif' => true, 'dinonaktifkan_admin' => false]);
        $this->assertDatabaseHas('lowongans', ['id' => $lowongan->id, 'status' => Lowongan::STATUS_AKTIF, 'dinonaktifkan_admin' => false]);

        // Aktifkan kembali: konten tampil lagi dan user mendapat notifikasi alasan pengaktifan.
        $alasanAktif = 'Akun telah diverifikasi ulang oleh tim admin';
        $this->aktifkanAkun($admin, $penyedia, $alasanAktif)->assertSessionHasNoErrors();

        $this->get(route('services.index'))->assertOk()->assertSee('Jasa Bima Karya');
        $this->get(route('services.show', $slugJasa))->assertOk();
        $this->get(route('jobs.freelance'))->assertOk()->assertSee('Lowongan Kreator Karya');
        $this->get(route('jobs.show', $lowongan->slug))->assertOk();

        $pesanNotif = 'Akun Anda telah diaktifkan kembali. Alasan: '.$alasanAktif.'.';
        $notif = $this->notifikasiDenganType($penyedia, 'akun_diaktifkan_kembali');
        $this->assertCount(1, $notif);
        $this->assertSame($pesanNotif, $notif->first()->data['pesan']);

        $this->actingAs($penyedia->fresh())
            ->get(route('dashboard.notifications'))
            ->assertOk()
            ->assertSee($pesanNotif, false);

        // Akun yang sudah aktif kembali bisa login normal.
        $this->post(route('logout'));
        $this->post(route('login.store'), [
            'email' => $penyedia->email,
            'password' => 'password',
        ])->assertSessionHasNoErrors();
        $this->assertAuthenticatedAs($penyedia->fresh());
    }

    public function test_akun_aktif_kembali_konten_yang_dimoderasi_terpisah_tetap_tidak_tampil(): void
    {
        $admin = $this->admin();
        $penyedia = User::factory()->create([
            'name' => 'Pemilik Konten Moderasi',
            'aktif' => false,
            'alasan_nonaktif' => 'Spam',
        ]);
        $profil = ProfilJasa::factory()->create([
            'user_id' => $penyedia->id,
            'nama_profil' => 'Jasa Tetap Ditahan Moderasi',
            'kategori' => ['temani'],
            'aktif' => true,
            'dinonaktifkan_admin' => true,
        ]);
        $lowongan = Lowongan::factory()->create([
            'user_id' => $penyedia->id,
            'judul' => 'Lowongan Tetap Ditahan Moderasi',
            'kategori' => 'Freelance',
            'status' => Lowongan::STATUS_AKTIF,
            'dinonaktifkan_admin' => true,
        ]);

        $this->aktifkanAkun($admin, $penyedia, 'Akun dibebaskan tetapi moderasi konten tetap berlaku')
            ->assertSessionHasNoErrors();

        $this->assertTrue($penyedia->fresh()->aktif);
        $this->get(route('services.index'))->assertOk()->assertDontSee('Jasa Tetap Ditahan Moderasi');
        $this->get(route('services.show', Str::slug($penyedia->name)))->assertNotFound();
        $this->get(route('jobs.freelance'))->assertOk()->assertDontSee('Lowongan Tetap Ditahan Moderasi');
        $this->get(route('jobs.show', $lowongan->slug))->assertNotFound();

        // Pemilik sendiri juga tidak bisa mengaktifkan konten yang dimoderasi terpisah.
        $this->actingAs($penyedia)->put(route('dashboard.profile.update'), [
            'name' => $penyedia->name,
            'email' => $penyedia->email,
            'domisili' => 'Sokaraja',
            'jasa_aktif' => 1,
            'nama_profil' => $profil->nama_profil,
            'tarif' => 25000,
            'kategori' => ['temani'],
            'tersedia' => 1,
        ])->assertSessionHasErrors('jasa_aktif');
        $this->actingAs($penyedia)->post(route('dashboard.posts.toggle', $lowongan))
            ->assertSessionHasErrors('lowongan');

        $this->assertTrue($profil->fresh()->dinonaktifkanOlehAdmin());
        $this->assertTrue($lowongan->fresh()->dinonaktifkanOlehAdmin());
    }

    public function test_pihak_lain_tetap_bisa_membatalkan_pesanan_dan_dapat_notifikasi_saat_akun_nonaktif(): void
    {
        $admin = $this->admin();
        $penyedia = User::factory()->create(['name' => 'Penyedia Sedang Aktif']);
        $pemesan1 = User::factory()->create();
        $pemesan2 = User::factory()->create();

        $menunggu = Pesanan::factory()->create([
            'penyedia_id' => $penyedia->id,
            'pelanggan_id' => $pemesan1->id,
            'status' => Pesanan::STATUS_MENUNGGU,
            'judul' => 'Pesanan Menunggu Bima',
        ]);
        $diproses = Pesanan::factory()->diproses()->create([
            'penyedia_id' => $penyedia->id,
            'pelanggan_id' => $pemesan2->id,
            'status' => Pesanan::STATUS_DIPROSES,
        ]);

        $this->nonaktifkanAkun($admin, $penyedia, 'Spam')->assertSessionHasNoErrors();

        // Status pesanan tidak diubah otomatis.
        $this->assertSame(Pesanan::STATUS_MENUNGGU, $menunggu->fresh()->status);
        $this->assertSame(Pesanan::STATUS_DIPROSES, $diproses->fresh()->status);

        // Pihak lain (pemesan) mendapat notifikasi bahwa akun terkait dinonaktifkan.
        $notif1 = $this->notifikasiDenganType($pemesan1, 'akun_terkait_dinonaktifkan');
        $this->assertCount(1, $notif1);
        $this->assertSame($menunggu->id, $notif1->first()->data['pesanan_id']);
        $this->assertStringContainsString('Penyedia Sedang Aktif', $notif1->first()->data['pesan']);

        $this->actingAs($pemesan1)
            ->get(route('dashboard.notifications'))
            ->assertOk()
            ->assertSee($notif1->first()->data['pesan'], false);

        $this->actingAs($pemesan1)
            ->get(route('dashboard.notifications.buka', $notif1->first()->id))
            ->assertRedirect(route('pesanan.show', $menunggu));

        // Pemesan tetap bisa membatalkan pesanan menunggu sesuai aturan yang ada.
        $this->actingAs($pemesan1)
            ->from(route('pesanan.show', $menunggu))
            ->post(route('pesanan.batalkan', $menunggu))
            ->assertRedirect(route('pesanan.show', $menunggu))
            ->assertSessionHas('sukses');
        $this->assertSame(Pesanan::STATUS_DIBATALKAN, $menunggu->fresh()->status);

        // Aturan pembatalan yang sudah ada tetap berlaku (diproses tidak bisa dibatalkan).
        $this->actingAs($pemesan2)
            ->from(route('pesanan.show', $diproses))
            ->post(route('pesanan.batalkan', $diproses))
            ->assertSessionHasErrors('status');
        $this->assertSame(Pesanan::STATUS_DIPROSES, $diproses->fresh()->status);
    }

    public function test_konten_saja_dinonaktifkan_pemilik_bisa_login_dapat_notifikasi_dan_tidak_bisa_aktifkan_sendiri(): void
    {
        $admin = $this->admin();
        $pemilik = User::factory()->create([
            'password' => 'password123',
            'aktif' => true,
            'domisili' => 'Sokaraja',
        ]);
        $profil = ProfilJasa::factory()->create([
            'user_id' => $pemilik->id,
            'nama_profil' => 'Jasa Bima Sejahtera',
            'aktif' => true,
        ]);
        $lowongan = Lowongan::factory()->create([
            'user_id' => $pemilik->id,
            'judul' => 'Desainer Grafis Andal',
            'status' => Lowongan::STATUS_AKTIF,
        ]);
        $alasan = 'Konten terbukti melanggar ketentuan layanan';

        $this->moderasiNonaktifkan($admin, $profil, $alasan)->assertSessionHasNoErrors();
        $this->moderasiNonaktifkan($admin, $lowongan, $alasan)->assertSessionHasNoErrors();

        // Pemilik tetap bisa login.
        $this->assertTrue($pemilik->fresh()->aktif);
        $this->post(route('logout'));
        $this->post(route('login.store'), [
            'email' => $pemilik->email,
            'password' => 'password123',
        ])->assertSessionHasNoErrors();
        $this->assertAuthenticatedAs($pemilik->fresh());

        $pesanProfil = 'Profil Jasa Jasa Bima Sejahtera Anda dinonaktifkan karena melanggar ketentuan: '.$alasan.'.';
        $pesanLowongan = 'Lowongan Desainer Grafis Andal Anda dinonaktifkan karena melanggar ketentuan: '.$alasan.'.';

        $notif = $this->notifikasiDenganType($pemilik, 'konten_dinonaktifkan');
        $this->assertCount(2, $notif);
        $pesanList = $notif->pluck('data.pesan')->all();
        $this->assertContains($pesanProfil, $pesanList);
        $this->assertContains($pesanLowongan, $pesanList);

        $this->actingAs($pemilik->fresh())
            ->get(route('dashboard.notifications'))
            ->assertOk()
            ->assertSee($pesanProfil, false)
            ->assertSee($pesanLowongan, false);

        // Pemilik tidak bisa mengaktifkan kembali profil jasa maupun lowongan sendiri.
        $this->actingAs($pemilik)->put(route('dashboard.profile.update'), [
            'name' => $pemilik->name,
            'email' => $pemilik->email,
            'domisili' => 'Sokaraja',
            'jasa_aktif' => 1,
            'nama_profil' => $profil->nama_profil,
            'tarif' => 30000,
            'kategori' => ['temani'],
            'tersedia' => 1,
        ])->assertSessionHasErrors('jasa_aktif');

        $this->actingAs($pemilik)->post(route('dashboard.posts.toggle', $lowongan), ['status' => Lowongan::STATUS_AKTIF])
            ->assertSessionHasErrors('lowongan');
        $this->actingAs($pemilik)->post(route('dashboard.posts.tutup', $lowongan))
            ->assertSessionHasErrors('lowongan');

        $this->assertTrue($profil->fresh()->dinonaktifkanOlehAdmin());
        $this->assertTrue($lowongan->fresh()->dinonaktifkanOlehAdmin());
        $this->assertSame(Lowongan::STATUS_AKTIF, $lowongan->fresh()->status);
    }

    public function test_konten_dinonaktifkan_pesanan_menunggu_dan_berjalan_mengikuti_aturan(): void
    {
        $admin = $this->admin();
        $penyedia = User::factory()->create(['aktif' => true]);
        $profil = ProfilJasa::factory()->create([
            'user_id' => $penyedia->id,
            'kategori' => ['temani'],
            'aktif' => true,
            'tersedia' => true,
        ]);
        $pelangganA = User::factory()->create();
        $pelangganB = User::factory()->create();
        $pelangganC = User::factory()->create();

        $p1 = Pesanan::factory()->create([
            'penyedia_id' => $penyedia->id,
            'pelanggan_id' => $pelangganA->id,
            'status' => Pesanan::STATUS_MENUNGGU,
        ]);
        $p2 = Pesanan::factory()->create([
            'penyedia_id' => $penyedia->id,
            'pelanggan_id' => $pelangganB->id,
            'status' => Pesanan::STATUS_MENUNGGU,
        ]);
        $p3 = Pesanan::factory()->diproses()->create([
            'penyedia_id' => $penyedia->id,
            'pelanggan_id' => $pelangganC->id,
            'status' => Pesanan::STATUS_DIPROSES,
        ]);

        $this->moderasiNonaktifkan($admin, $profil, 'Profil jasa melanggar ketentuan moderasi')
            ->assertSessionHasNoErrors();

        // Pesanan menunggu tidak bisa diterima.
        $this->actingAs($penyedia)
            ->get(route('pesanan.show', $p1))
            ->assertOk()
            ->assertDontSee(route('pesanan.terima', $p1), false)
            ->assertSee(route('pesanan.tolak', $p1), false);

        $this->actingAs($penyedia)
            ->from(route('pesanan.show', $p1))
            ->post(route('pesanan.terima', $p1))
            ->assertSessionHasErrors('jasa');
        $this->assertSame(Pesanan::STATUS_MENUNGGU, $p1->fresh()->status);

        // Pesanan menunggu bisa ditolak penyedia.
        $this->actingAs($penyedia)
            ->post(route('pesanan.tolak', $p1), ['alasan' => 'Jadwal sedang tidak memungkinkan'])
            ->assertSessionHasNoErrors();
        $this->assertSame(Pesanan::STATUS_DITOLAK, $p1->fresh()->status);

        // Pesanan menunggu bisa dibatalkan pemesan.
        $this->actingAs($pelangganB)
            ->post(route('pesanan.batalkan', $p2))
            ->assertSessionHasNoErrors();
        $this->assertSame(Pesanan::STATUS_DIBATALKAN, $p2->fresh()->status);

        // Pesanan yang sudah berjalan tetap bisa diselesaikan.
        $this->actingAs($penyedia)
            ->post(route('pesanan.selesaikan', $p3), ['catatan_penyelesaian' => 'Bantuan telah selesai.'])
            ->assertRedirect(route('dashboard.permintaan.riwayat'))
            ->assertSessionHasNoErrors();
        $this->assertSame(Pesanan::STATUS_SELESAI, $p3->fresh()->status);

        // Transaksi baru tetap ditolak.
        $this->actingAs($pelangganA)
            ->post(route('pesanan.store'), $this->payloadPesan($penyedia))
            ->assertNotFound();
    }

    public function test_konten_dinonaktifkan_lamaran_masuk_tersimpan_bisa_ditolak_dan_tidak_diproses_terima(): void
    {
        $admin = $this->admin();
        $pemilik = User::factory()->create(['aktif' => true]);
        $lowongan = Lowongan::factory()->create([
            'user_id' => $pemilik->id,
            'status' => Lowongan::STATUS_AKTIF,
            'batas_lamaran' => now()->addDays(7)->toDateString(),
        ]);
        $pelamar1 = User::factory()->create(['name' => 'Pelamar Lama Satu']);
        $pelamar2 = User::factory()->create(['name' => 'Pelamar Lama Dua']);
        $pelamarBaru = User::factory()->create();

        $l1 = Lamaran::factory()->create([
            'user_id' => $pelamar1->id,
            'lowongan_id' => $lowongan->id,
            'nama_pelamar' => $pelamar1->name,
            'status' => Lamaran::STATUS_MENUNGGU,
        ]);
        $l2 = Lamaran::factory()->create([
            'user_id' => $pelamar2->id,
            'lowongan_id' => $lowongan->id,
            'nama_pelamar' => $pelamar2->name,
            'status' => Lamaran::STATUS_DIPROSES,
        ]);

        $this->moderasiNonaktifkan($admin, $lowongan, 'Lowongan melanggar ketentuan moderasi')
            ->assertSessionHasNoErrors();

        // Lamaran lama tetap tersimpan dan tampil di Pelamar Masuk pemilik.
        $this->assertDatabaseHas('lamarans', ['id' => $l1->id, 'status' => Lamaran::STATUS_MENUNGGU]);
        $this->assertDatabaseHas('lamarans', ['id' => $l2->id, 'status' => Lamaran::STATUS_DIPROSES]);

        $this->actingAs($pemilik)
            ->get(route('dashboard.candidates'))
            ->assertOk()
            ->assertSee('Pelamar Lama Satu')
            ->assertSee('Pelamar Lama Dua')
            ->assertSee(route('lamaran.tolak', $l1), false)
            ->assertDontSee(route('lamaran.proses', $l1), false)
            ->assertDontSee(route('lamaran.terima', $l2), false);

        // Tidak bisa diproses / diterima.
        $this->actingAs($pemilik)
            ->post(route('lamaran.proses', $l1))
            ->assertSessionHasErrors('status');
        $this->assertSame(Lamaran::STATUS_MENUNGGU, $l1->fresh()->status);

        $this->actingAs($pemilik)
            ->post(route('lamaran.terima', $l2))
            ->assertSessionHasErrors('status');
        $this->assertSame(Lamaran::STATUS_DIPROSES, $l2->fresh()->status);

        // Bisa ditolak dan datanya tetap tersimpan.
        $this->actingAs($pemilik)
            ->post(route('lamaran.tolak', $l1))
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('lamarans', ['id' => $l1->id, 'status' => Lamaran::STATUS_DITOLAK]);

        // Tidak ada lamaran baru.
        $this->actingAs($pelamarBaru)->get(route('lamaran.create', $lowongan->slug))->assertNotFound();
        $this->actingAs($pelamarBaru)->post(route('lamaran.store', $lowongan->slug), [
            'cv' => $this->pdf(),
        ])->assertNotFound();
        $this->assertDatabaseCount('lamarans', 2);
    }
}
