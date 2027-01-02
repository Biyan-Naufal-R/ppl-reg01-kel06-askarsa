<?php

namespace Tests\Feature;

use App\Models\Laporan;
use App\Models\Lowongan;
use App\Models\ProfilJasa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AdminModeMonitoringTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Storage::fake('private');
    }

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin', 'aktif' => true]);
    }

    /** @return array<string, mixed> */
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
            'catatan_tambahan' => 'Mohon bantuannya.',
        ];
    }

    private function bagian(string $html, string $mulaiPenanda, string $akhirPenanda): string
    {
        $mulai = strpos($html, $mulaiPenanda);
        $this->assertNotFalse($mulai, 'Penanda awal tidak ditemukan: '.$mulaiPenanda);

        $selesai = strpos($html, $akhirPenanda, $mulai);
        $this->assertNotFalse($selesai, 'Penanda akhir tidak ditemukan: '.$akhirPenanda);

        return substr($html, $mulai, $selesai - $mulai);
    }

    private function assertNavbarSorotAktif(string $html, string $labelAktif, string $urlAktif): void
    {
        $desktop = $this->bagian($html, 'aria-label="Navigasi utama"', '</nav>');
        $mobile = $this->bagian($html, 'id="mobile-menu"', '</nav>');

        foreach (['desktop' => $desktop, 'mobile' => $mobile] as $jenis => $nav) {
            $this->assertSame(
                1,
                substr_count($nav, 'aria-current="page"'),
                "Harus ada tepat satu menu aktif pada navbar {$jenis}."
            );

            $pattern = '/<a\b[^>]*href="'.preg_quote($urlAktif, '/').'"[^>]*>\s*'.preg_quote($labelAktif, '/').'\s*<\/a>/';
            $this->assertSame(
                1,
                preg_match($pattern, $nav, $m),
                "Menu {$labelAktif} tidak ditemukan di navbar {$jenis}."
            );
            $this->assertStringContainsString('aria-current="page"', $m[0]);
            $this->assertStringContainsString('font-semibold text-askarsa', $m[0]);
        }
    }

    /** @return array<string, array{0: string, 1: string}> */
    public static function providerMenuNavbar(): array
    {
        return [
            'Beranda' => ['home', 'Beranda'],
            'Jasa Minta Tolong (daftar)' => ['services.index', 'Jasa Minta Tolong'],
            'Freelance' => ['jobs.freelance', 'Freelance'],
            'Full-Time' => ['jobs.fulltime', 'Full-Time'],
        ];
    }

    #[DataProvider('providerMenuNavbar')]
    public function test_navbar_admin_sorot_menu_aktif_desktop_dan_mobile(string $routeAktif, string $label): void
    {
        $admin = $this->admin();
        $url = route($routeAktif);

        $html = $this->actingAs($admin)->get($url)->assertOk()->getContent();
        $this->assertNavbarSorotAktif($html, $label, $url);
    }

    public function test_navbar_admin_sorot_jasa_untuk_halaman_detail_dan_tidak_ada_label_dashboard_di_samping_logo(): void
    {
        $admin = $this->admin();
        $penyedia = User::factory()->create(['name' => 'Penyedia Detail Navbar']);
        ProfilJasa::factory()->create([
            'user_id' => $penyedia->id,
            'nama_profil' => 'Profil Detail Navbar',
            'kategori' => ['temani'],
            'aktif' => true,
            'tersedia' => true,
        ]);

        $urlJasa = route('services.index');
        $htmlDetail = $this->actingAs($admin)
            ->get(route('services.show', Str::slug($penyedia->name)))
            ->assertOk()
            ->getContent();
        $this->assertNavbarSorotAktif($htmlDetail, 'Jasa Minta Tolong', $urlJasa);

        $htmlDashboard = $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()->getContent();
        $header = $this->bagian($htmlDashboard, '<header', '</header>');
        $this->assertStringNotContainsString('>Dashboard Admin</a>', $header);
        $this->assertDoesNotMatchRegularExpression('/<a[^>]*>Dashboard Admin<\/a>/', $header);
        $this->assertStringNotContainsString('aria-current="page"', $header);

        // Sidebar admin tetap utuh dengan labelnya (tidak diubah).
        $sidebar = $this->bagian($htmlDashboard, 'id="activity-sidebar"', '</aside>');
        $this->assertStringContainsString('Dashboard Admin', $sidebar);
    }

    public function test_admin_mode_monitoring_bisa_buka_daftar_dan_detail_tanpa_tombol_aksi_dan_sidebar_tetap_tampil(): void
    {
        $admin = $this->admin();
        $penyedia = User::factory()->create(['name' => 'Penyedia Monitoring']);
        $profil = ProfilJasa::factory()->create([
            'user_id' => $penyedia->id,
            'nama_profil' => 'Jasa Monitoring Bersih',
            'kategori' => ['temani'],
            'aktif' => true,
            'tersedia' => true,
        ]);
        $lowonganFreelance = Lowongan::factory()->create([
            'user_id' => $penyedia->id,
            'judul' => 'Lowongan Monitoring Freelance',
            'kategori' => 'Freelance',
            'status' => Lowongan::STATUS_AKTIF,
            'batas_lamaran' => now()->addDays(7)->toDateString(),
        ]);
        $lowonganFulltime = Lowongan::factory()->create([
            'user_id' => $penyedia->id,
            'judul' => 'Lowongan Monitoring Fulltime',
            'kategori' => 'Full-Time',
            'status' => Lowongan::STATUS_AKTIF,
            'batas_lamaran' => now()->addDays(7)->toDateString(),
        ]);

        $slugPenyedia = Str::slug($penyedia->name);

        // Beranda: tidak ada ajakan daftar, tidak ada buat profil jasa / pasang lowongan.
        $beranda = $this->actingAs($admin)->get(route('home'))
            ->assertOk()
            ->assertSee('Jasa Monitoring Bersih')
            ->assertSee('Lowongan Monitoring Freelance')
            ->assertDontSee('Mulai dengan Daftar')
            ->assertDontSee('Daftar gratis')
            ->assertDontSee('Buat profil jasa')
            ->assertDontSee('Pasang lowongan')
            ->assertDontSee('Pesan Jasa')
            ->assertDontSee('Laporkan')
            ->assertDontSee(route('register'), false)
            ->assertDontSee(route('dashboard.create-job'), false)
            ->getContent();
        $this->assertSidebarAdminTetapTampil($beranda);

        // Katalog jasa & detail jasa.
        $this->actingAs($admin)->get(route('services.index'))
            ->assertOk()
            ->assertSee('Jasa Monitoring Bersih')
            ->assertDontSee('Pesan Jasa')
            ->assertDontSee('Laporkan Profil')
            ->assertDontSee('Buat profil jasa')
            ->assertDontSee('Buat Jasa');

        $detailJasa = $this->actingAs($admin)->get(route('services.show', $slugPenyedia))
            ->assertOk()
            ->assertSee('Jasa Monitoring Bersih')
            ->assertDontSee('Pesan Jasa')
            ->assertDontSee('Laporkan Profil')
            ->assertDontSee('Laporkan')
            ->assertDontSee(route('pesanan.create', $slugPenyedia), false)
            ->assertDontSee(route('laporan.create.profil-jasa', $profil), false)
            ->assertDontSee(route('laporan.store'), false)
            ->getContent();
        $this->assertSidebarAdminTetapTampil($detailJasa);

        // Katalog freelance & full-time.
        $this->actingAs($admin)->get(route('jobs.freelance'))
            ->assertOk()
            ->assertSee('Lowongan Monitoring Freelance')
            ->assertDontSee('Pasang lowongan')
            ->assertDontSee('Lamar Sekarang')
            ->assertDontSee(route('dashboard.create-job'), false);

        $this->actingAs($admin)->get(route('jobs.fulltime'))
            ->assertOk()
            ->assertSee('Lowongan Monitoring Fulltime')
            ->assertDontSee('Pasang lowongan')
            ->assertDontSee('Lamar Sekarang')
            ->assertDontSee(route('dashboard.create-job'), false);

        // Detail lowongan freelance & full-time.
        foreach ([$lowonganFreelance, $lowonganFulltime] as $lowongan) {
            $detailLowongan = $this->actingAs($admin)->get(route('jobs.show', $lowongan->slug))
                ->assertOk()
                ->assertSee($lowongan->judul)
                ->assertDontSee('Lamar Sekarang')
                ->assertDontSee('Lamaran Tidak Tersedia')
                ->assertDontSee('Laporkan Lowongan')
                ->assertDontSee('Laporkan')
                ->assertDontSee(route('lamaran.create', $lowongan->slug), false)
                ->assertDontSee(route('laporan.create.lowongan', $lowongan), false)
                ->getContent();
            $this->assertSidebarAdminTetapTampil($detailLowongan);
        }

        // Halaman profil & edit profil admin tetap tanpa CTA buat/kelola profil jasa.
        $this->actingAs($admin)->get(route('dashboard.profile'))
            ->assertOk()
            ->assertDontSee('Buat profil jasa')
            ->assertDontSee('Kelola profil jasa');
    }

    private function assertSidebarAdminTetapTampil(string $html): void
    {
        $sidebar = $this->bagian($html, 'id="activity-sidebar"', '</aside>');

        foreach ([
            'Dashboard Admin' => 'admin.dashboard',
            'Laporan & Moderasi' => 'admin.reports',
            'Konten Dinonaktifkan' => 'admin.content',
            'Kelola Akun' => 'admin.users',
            'Master Data' => 'admin.master',
        ] as $label => $routeName) {
            $this->assertStringContainsString(e($label), $sidebar);
            $this->assertStringContainsString(route($routeName), $sidebar);
        }
    }

    public function test_semua_aksi_user_ditolak_403_untuk_admin_walau_url_langsung(): void
    {
        $admin = $this->admin();
        $penyedia = User::factory()->create(['aktif' => true]);
        $profil = ProfilJasa::factory()->create([
            'user_id' => $penyedia->id,
            'kategori' => ['temani'],
            'aktif' => true,
            'tersedia' => true,
        ]);
        $lowongan = Lowongan::factory()->create([
            'user_id' => $penyedia->id,
            'status' => Lowongan::STATUS_AKTIF,
            'batas_lamaran' => now()->addDays(7)->toDateString(),
        ]);
        $slugPenyedia = Str::slug($penyedia->name);

        $payloadPesan = $this->payloadPesan($penyedia);
        $payloadLamar = [
            'cv' => UploadedFile::fake()->createWithContent('cv.pdf', "%PDF-1.4\n%%EOF"),
            'pesan' => 'Saya ingin melamar pekerjaan ini.',
        ];
        $payloadJasa = [
            'name' => $admin->name,
            'email' => $admin->email,
            'domisili' => 'Sokaraja',
            'jasa_aktif' => 1,
            'nama_profil' => 'Profil Jasa Admin Baru',
            'tarif' => 50000,
            'kategori' => ['temani'],
            'deskripsi' => 'Deskripsi profil jasa milik admin.',
            'tersedia' => 1,
        ];
        $payloadLaporan = [
            'jenis_objek' => 'profil_jasa',
            'objek_id' => $profil->id,
            'kategori' => 'penipuan',
            'penjelasan' => 'Penjelasan laporan admin yang tidak boleh diproses.',
        ];

        $this->actingAs($admin);

        $this->get(route('pesanan.create', $slugPenyedia))->assertForbidden();
        $this->post(route('pesanan.store'), $payloadPesan)->assertForbidden();

        $this->get(route('lamaran.create', $lowongan->slug))->assertForbidden();
        $this->post(route('lamaran.store', $lowongan->slug), $payloadLamar)->assertForbidden();

        $this->get(route('dashboard.create-job'))->assertForbidden();
        $this->post(route('dashboard.create-job.store'), [
            'judul' => 'Lowongan Buatan Admin',
        ])->assertForbidden();

        $this->get(route('dashboard.service-form'))->assertForbidden();
        $this->put(route('dashboard.profile.update'), $payloadJasa)->assertForbidden();

        // Semua route pembuatan laporan ditolak 403.
        $this->get(route('laporan.create.profil-jasa', $profil))->assertForbidden();
        $this->get(route('laporan.create.lowongan', $lowongan))->assertForbidden();

        // Dikirim berulang melebihi batas throttle (5/menit) pun admin tetap harus 403, bukan 429.
        for ($i = 0; $i < 7; $i++) {
            $this->post(route('laporan.store'), $payloadLaporan)->assertForbidden();
        }

        $this->assertDatabaseCount('pesanan', 0);
        $this->assertDatabaseCount('lamarans', 0);
        $this->assertDatabaseCount('laporans', 0);
        $this->assertDatabaseMissing('profil_jasa', ['user_id' => $admin->id]);
        $this->assertDatabaseMissing('lowongans', ['judul' => 'Lowongan Buatan Admin']);
    }

    public function test_admin_tetap_bisa_melihat_bukti_dan_mengubah_status_laporan(): void
    {
        $admin = $this->admin();
        $pelapor = User::factory()->create();
        $profil = ProfilJasa::factory()->create();

        Storage::disk('private')->put('bukti-laporan/bukti-penting.pdf', "%PDF-1.4\nisi bukti laporan");
        $laporan = Laporan::factory()->create([
            'pelapor_id' => $pelapor->id,
            'objek_type' => $profil->getMorphClass(),
            'objek_id' => $profil->id,
            'bukti_path' => 'bukti-laporan/bukti-penting.pdf',
            'bukti_nama' => 'bukti-penting.pdf',
            'status' => Laporan::STATUS_MENUNGGU,
        ]);

        // Melihat daftar & detail laporan di panel admin.
        $this->actingAs($admin)->get(route('admin.reports'))->assertOk();
        $this->actingAs($admin)->get(route('admin.report-detail', $laporan))
            ->assertOk()
            ->assertSee(route('laporan.bukti', $laporan), false);

        // Membuka / mengunduh bukti melalui route /laporan/{laporan}/bukti tetap diizinkan.
        $this->actingAs($admin)->get(route('laporan.bukti', $laporan))->assertOk();
        $this->actingAs($admin)->get(route('laporan.show', $laporan))->assertOk();

        // Mengubah status laporan lewat route admin maupun route /laporan/{laporan}/status.
        $this->actingAs($admin)
            ->post(route('admin.laporan.status', $laporan), ['status' => Laporan::STATUS_SEDANG_DITINJAU])
            ->assertRedirect()
            ->assertSessionHasNoErrors();
        $this->assertSame(Laporan::STATUS_SEDANG_DITINJAU, $laporan->fresh()->status);

        $this->actingAs($admin)
            ->post(route('laporan.status', $laporan), ['status' => Laporan::STATUS_SELESAI])
            ->assertRedirect()
            ->assertSessionHasNoErrors();
        $this->assertSame(Laporan::STATUS_SELESAI, $laporan->fresh()->status);
    }

    public function test_user_biasa_dan_tamu_tidak_terdampak_pembatasan_monitoring_admin(): void
    {
        $user = User::factory()->create(['aktif' => true]);
        $penyedia = User::factory()->create(['name' => 'Penyedia Biasa']);
        $profil = ProfilJasa::factory()->create([
            'user_id' => $penyedia->id,
            'kategori' => ['temani'],
            'aktif' => true,
            'tersedia' => true,
        ]);
        $lowongan = Lowongan::factory()->create([
            'user_id' => $penyedia->id,
            'status' => Lowongan::STATUS_AKTIF,
            'batas_lamaran' => now()->addDays(7)->toDateString(),
        ]);
        $slugPenyedia = Str::slug($penyedia->name);

        // Tamu tetap melihat ajakan daftar di Beranda.
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Mulai dengan Daftar')
            ->assertSee(route('register'), false);

        // User biasa tetap melihat tombol aksi dan bisa membuka/mengirim laporan.
        $this->actingAs($user)->get(route('services.show', $slugPenyedia))
            ->assertOk()
            ->assertSee('Pesan Jasa')
            ->assertSee('Laporkan Profil')
            ->assertSee(route('pesanan.create', $slugPenyedia), false)
            ->assertSee(route('laporan.create.profil-jasa', $profil), false);

        $this->actingAs($user)->get(route('jobs.show', $lowongan->slug))
            ->assertOk()
            ->assertSee('Lamar Sekarang')
            ->assertSee('Laporkan Lowongan');

        $this->actingAs($user)->get(route('jobs.freelance'))
            ->assertOk()
            ->assertSee('Pasang lowongan freelance');

        $this->actingAs($user)->get(route('laporan.create.profil-jasa', $profil))->assertOk();
        $this->actingAs($user)->post(route('laporan.store'), [
            'jenis_objek' => 'profil_jasa',
            'objek_id' => $profil->id,
            'kategori' => 'penipuan',
            'penjelasan' => 'Laporan user biasa tetap bisa dikirim dengan normal.',
        ])->assertRedirect(route('dashboard.reports'))->assertSessionHasNoErrors();
        $this->assertDatabaseCount('laporans', 1);
    }
}
