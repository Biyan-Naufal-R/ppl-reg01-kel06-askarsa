<?php

namespace Tests\Feature;

use App\Models\Lamaran;
use App\Models\Lowongan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LowonganTerbukaTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function diWib(string $waktu): void
    {
        Carbon::setTestNow(Carbon::parse($waktu, Lowongan::ZONA_WAKTU));
    }

    /** @param array<string, mixed> $overrides */
    private function lowongan(User $pemilik, array $overrides = []): Lowongan
    {
        return Lowongan::factory()->for($pemilik)->create(array_merge([
            'kategori' => 'Full-Time',
            'pendidikan_minimum' => 'sma',
            'metode' => 'onsite',
            'kecamatan' => 'Purwokerto Utara',
            'status' => Lowongan::STATUS_AKTIF,
            'batas_lamaran' => Lowongan::hariIni()->addDays(7)->toDateString(),
        ], $overrides));
    }

    private function pdf(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('cv.pdf', "%PDF-1.4\n%%EOF");
    }

    /** @param array<string, mixed> $overrides */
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
            'pesan' => 'Saya tertarik melamar posisi ini.',
            'status' => Lamaran::STATUS_MENUNGGU,
        ], $overrides));
    }

    private function jumlahDitemukan(string $rute, string $satuan): int
    {
        $konten = $this->get($rute)->assertOk()->getContent();
        preg_match('/(\d+) '.$satuan.' ditemukan/', (string) $konten, $cocok);

        return (int) ($cocok[1] ?? -1);
    }

    public function test_lowongan_aktif_belum_lewat_batas_muncul_di_semua_katalog_dan_dihitung(): void
    {
        Storage::fake('local');
        $this->diWib('2026-12-27 10:00:00');
        $pemilik = User::factory()->create();
        $pelamar = User::factory()->create();

        $sebelumFullTime = $this->jumlahDitemukan(route('jobs.fulltime'), 'lowongan full-time');
        $sebelumBeranda = substr_count((string) $this->get(route('home'))->assertOk()->getContent(), 'class="card flex flex-col"');

        $lowongan = $this->lowongan($pemilik, [
            'judul' => 'Hiring Accounting Staff',
            'perusahaan' => 'CV Nusantara Sejahtera',
            'batas_lamaran' => '2026-12-30',
        ]);

        $this->get(route('jobs.fulltime'))
            ->assertOk()
            ->assertSee('Hiring Accounting Staff')
            ->assertSee(($sebelumFullTime + 1).' lowongan full-time ditemukan');
        $this->get(route('home'))->assertOk()->assertSee('Hiring Accounting Staff');
        $this->get(route('jobs.fulltime', ['q' => 'Hiring Accounting']))
            ->assertOk()->assertSee('Hiring Accounting Staff');
        $this->get(route('jobs.fulltime', ['kecamatan' => 'Purwokerto Utara', 'pendidikan' => 'sma']))
            ->assertOk()->assertSee('Hiring Accounting Staff');

        $this->assertGreaterThan($sebelumBeranda, substr_count((string) $this->get(route('home'))->assertOk()->getContent(), 'class="card flex flex-col"'));

        $this->get(route('jobs.show', $lowongan->slug))
            ->assertOk()
            ->assertSee('Aktif')
            ->assertSee('Lamar Sekarang');

        $this->actingAs($pelamar)->get(route('lamaran.create', $lowongan->slug))->assertOk();
        $this->actingAs($pelamar)->post(route('lamaran.store', $lowongan->slug), ['cv' => $this->pdf()])
            ->assertRedirect(route('dashboard.applications'));
        $this->assertDatabaseHas('lamarans', ['lowongan_id' => $lowongan->id, 'user_id' => $pelamar->id]);
    }

    public function test_lowongan_ditutup_sebelum_batas_tidak_muncul_di_katalog_namun_detail_tetap_terbuka(): void
    {
        $this->diWib('2026-12-27 10:00:00');
        $pemilik = User::factory()->create();
        $pelamar = User::factory()->create();

        $sebelumFullTime = $this->jumlahDitemukan(route('jobs.fulltime'), 'lowongan full-time');
        $sebelumFreelance = $this->jumlahDitemukan(route('jobs.freelance'), 'proyek freelance');

        $lowongan = $this->lowongan($pemilik, [
            'judul' => 'Hiring Secretary',
            'status' => Lowongan::STATUS_DITUTUP,
            'batas_lamaran' => '2027-01-05',
        ]);
        $lamaran = $this->lamaran($pelamar, $lowongan);

        foreach ([route('jobs.fulltime'), route('jobs.freelance'), route('home')] as $rute) {
            $this->get($rute)->assertOk()->assertDontSee('Hiring Secretary');
        }
        $this->assertSame($sebelumFullTime, $this->jumlahDitemukan(route('jobs.fulltime'), 'lowongan full-time'));
        $this->assertSame($sebelumFreelance, $this->jumlahDitemukan(route('jobs.freelance'), 'proyek freelance'));

        $this->get(route('jobs.fulltime', ['q' => 'Hiring Secretary']))
            ->assertOk()
            ->assertDontSee('>Hiring Secretary</h3>', false)
            ->assertSee('0 lowongan full-time ditemukan');
        $this->get(route('jobs.freelance', ['q' => 'Hiring Secretary']))
            ->assertOk()
            ->assertDontSee('>Hiring Secretary</h3>', false)
            ->assertSee('0 proyek freelance ditemukan');
        $this->get(route('jobs.fulltime', ['kecamatan' => 'Purwokerto Utara']))
            ->assertOk()->assertDontSee('Hiring Secretary');

        $this->get(route('jobs.show', $lowongan->slug))
            ->assertOk()
            ->assertSee('Hiring Secretary')
            ->assertSee('Ditutup')
            ->assertDontSee('Lamar Sekarang')
            ->assertSee('Lamaran Tidak Tersedia');

        $this->actingAs($pelamar)->get(route('jobs.show', $lowongan->slug))
            ->assertOk()->assertSee('Ditutup')->assertDontSee('Lamar Sekarang');
        $this->actingAs($pelamar)->get(route('dashboard.applications'))
            ->assertOk()->assertSee('Hiring Secretary');
        $this->actingAs($pelamar)->get(route('lamaran.show', $lamaran))
            ->assertOk()->assertSee('Hiring Secretary');
    }

    public function test_lowongan_aktif_lewat_batas_tidak_muncul_di_katalog_dan_detail_berlabel_ditutup(): void
    {
        $this->diWib('2026-12-27 10:00:00');
        $pemilik = User::factory()->create();

        $sebelumFullTime = $this->jumlahDitemukan(route('jobs.fulltime'), 'lowongan full-time');
        $lowongan = $this->lowongan($pemilik, [
            'judul' => 'Staf Lapangan Kadaluarsa',
            'batas_lamaran' => '2026-12-26',
        ]);

        foreach ([route('jobs.fulltime'), route('jobs.freelance'), route('home')] as $rute) {
            $this->get($rute)->assertOk()->assertDontSee('Staf Lapangan Kadaluarsa');
        }
        $this->assertSame($sebelumFullTime, $this->jumlahDitemukan(route('jobs.fulltime'), 'lowongan full-time'));

        $this->get(route('jobs.show', $lowongan->slug))
            ->assertOk()
            ->assertSee('Staf Lapangan Kadaluarsa')
            ->assertSee('Ditutup')
            ->assertDontSee('Lamar Sekarang')
            ->assertSee('Lamaran Tidak Tersedia');
    }

    public function test_tepat_di_hari_batas_asia_jakarta_masih_terbuka_sampai_akhir_hari(): void
    {
        Storage::fake('local');
        $this->diWib('2026-12-27 00:00:01'); // Di UTC masih 26 Desember.
        $pemilik = User::factory()->create();
        $pelamar = User::factory()->create();
        $sebelumFullTime = $this->jumlahDitemukan(route('jobs.fulltime'), 'lowongan full-time');

        $lowongan = $this->lowongan($pemilik, [
            'judul' => 'Batas Hari Ini WIB',
            'batas_lamaran' => '2026-12-27',
        ]);

        $this->diWib('2026-12-27 23:59:59');
        $this->assertTrue($lowongan->fresh()->bisaDilamar());
        $this->get(route('jobs.fulltime'))
            ->assertOk()
            ->assertSee('Batas Hari Ini WIB')
            ->assertSee(($sebelumFullTime + 1).' lowongan full-time ditemukan');
        $this->get(route('jobs.show', $lowongan->slug))
            ->assertOk()->assertSee('Aktif')->assertSee('Lamar Sekarang');
        $this->actingAs($pelamar)->post(route('lamaran.store', $lowongan->slug), ['cv' => $this->pdf()])
            ->assertRedirect(route('dashboard.applications'));
        $this->assertDatabaseCount('lamarans', 1);

        $this->diWib('2026-12-28 00:00:01');
        $this->assertFalse($lowongan->fresh()->bisaDilamar());
        $this->get(route('jobs.fulltime'))
            ->assertOk()
            ->assertDontSee('Batas Hari Ini WIB')
            ->assertSee($sebelumFullTime.' lowongan full-time ditemukan');
        $this->get(route('jobs.show', $lowongan->slug))
            ->assertOk()->assertSee('Ditutup')->assertDontSee('Lamar Sekarang');
    }

    public function test_melamar_ke_lowongan_tertutup_ditolak_lewat_request_langsung(): void
    {
        Storage::fake('local');
        $this->diWib('2026-12-27 10:00:00');
        $pemilik = User::factory()->create();
        $pelamar = User::factory()->create();

        $tertutupManual = $this->lowongan($pemilik, [
            'judul' => 'Hiring Secretary',
            'status' => Lowongan::STATUS_DITUTUP,
            'batas_lamaran' => '2027-01-05',
        ]);
        $lewatBatas = $this->lowongan($pemilik, [
            'judul' => 'Lowongan Lewat Batas',
            'batas_lamaran' => '2026-12-26',
        ]);

        foreach ([$tertutupManual, $lewatBatas] as $lowongan) {
            $this->actingAs($pelamar)
                ->from(route('jobs.show', $lowongan->slug))
                ->get(route('lamaran.create', $lowongan->slug))
                ->assertRedirect(route('jobs.show', $lowongan->slug))
                ->assertSessionHasErrors('lamaran');

            $this->actingAs($pelamar)
                ->from(route('jobs.show', $lowongan->slug))
                ->post(route('lamaran.store', $lowongan->slug), ['cv' => $this->pdf()])
                ->assertRedirect(route('jobs.show', $lowongan->slug))
                ->assertSessionHasErrors('lamaran');
        }

        $this->assertDatabaseCount('lamarans', 0);
        $this->assertSame([], Storage::disk('local')->allFiles('cv'));
    }

    public function test_pemilik_masih_bisa_membuka_pelamar_masuk_dan_mengubah_status_setelah_lowongan_ditutup(): void
    {
        Storage::fake('local');
        $this->diWib('2026-12-27 10:00:00');
        $pemilik = User::factory()->create();
        $pelamar = User::factory()->create();
        $orangLain = User::factory()->create();

        $lowongan = $this->lowongan($pemilik, ['batas_lamaran' => '2026-12-26']);
        $lamaran = $this->lamaran($pelamar, $lowongan);

        $this->actingAs($pemilik)
            ->get(route('dashboard.candidates'))
            ->assertOk()
            ->assertSee($pelamar->name)
            ->assertSee(route('lamaran.cv', $lamaran), false);

        $this->actingAs($pemilik)->post(route('lamaran.proses', $lamaran))->assertRedirect();
        $this->assertSame(Lamaran::STATUS_DIPROSES, $lamaran->fresh()->status);

        $this->actingAs($pemilik)->post(route('lamaran.terima', $lamaran))->assertRedirect();
        $this->assertSame(Lamaran::STATUS_DITERIMA, $lamaran->fresh()->status);

        $this->actingAs($pemilik)
            ->get(route('dashboard.candidates'))
            ->assertOk()->assertSee($pelamar->name)->assertSee('Diterima');
        $this->actingAs($pemilik)->get(route('lamaran.show', $lamaran))->assertOk()->assertSee('Diterima');
        $this->actingAs($pemilik)->get(route('lamaran.cv', $lamaran))->assertOk();
        $this->actingAs($pelamar)->get(route('dashboard.applications'))->assertOk()->assertSee('Diterima');

        $this->actingAs($orangLain)->get(route('dashboard.candidates'))->assertOk()->assertDontSee($pelamar->name);
        $this->actingAs($orangLain)->get(route('lamaran.cv', $lamaran))->assertForbidden();
        $this->post(route('logout'))->assertRedirect();
        $this->get(route('lamaran.cv', $lamaran))->assertRedirect(route('login'));
    }

    public function test_validasi_batas_lamaran_asia_jakarta_untuk_buat_edit_dan_aktifkan_kembali(): void
    {
        $this->diWib('2026-12-27 00:30:00'); // Di UTC masih 26 Desember.
        $pemilik = User::factory()->create();
        $admin = User::factory()->create(['role' => 'admin']);

        $payload = [
            'judul' => 'Lowongan Batas WIB',
            'perusahaan' => 'CV WIB Jaya',
            'kategori' => 'Full-Time',
            'metode' => 'onsite',
            'kecamatan' => 'Purwokerto Utara',
            'deskripsi' => 'Menyelesaikan pekerjaan administrasi harian di kantor cabang.',
            'persyaratan' => 'Teliti, rapi, dan mampu menggunakan komputer.',
            'pendidikan_minimum' => 'sma',
            'bayaran' => '3.000.000',
        ];

        // Batas hari ini WIB diterima walaupun tanggal UTC masih kemarin.
        $this->actingAs($pemilik)->post(route('dashboard.create-job.store'), $payload + ['batas_lamaran' => '2026-12-27'])
            ->assertRedirect(route('dashboard.posts'));
        $lowongan = Lowongan::where('judul', 'Lowongan Batas WIB')->firstOrFail();

        $this->actingAs($pemilik)
            ->from(route('dashboard.create-job.edit', $lowongan))
            ->put(route('dashboard.create-job.update', $lowongan), $payload + ['batas_lamaran' => '2026-12-26'])
            ->assertRedirect(route('dashboard.create-job.edit', $lowongan))
            ->assertSessionHasErrors('batas_lamaran');
        $this->actingAs($pemilik)
            ->put(route('dashboard.create-job.update', $lowongan), $payload + ['batas_lamaran' => '2026-12-27'])
            ->assertRedirect(route('dashboard.posts'));

        // Tutup lalu buka kembali saat batas masih berlaku: diizinkan.
        $this->actingAs($pemilik)->post(route('dashboard.posts.tutup', $lowongan))->assertRedirect();
        $this->assertSame(Lowongan::STATUS_DITUTUP, $lowongan->fresh()->status);
        $this->actingAs($pemilik)->post(route('dashboard.posts.tutup', $lowongan))->assertRedirect();
        $this->assertSame(Lowongan::STATUS_AKTIF, $lowongan->fresh()->status);

        // Setelah batas lewat (besok WIB), aktivasi kembali oleh pemilik ditolak.
        $this->diWib('2026-12-28 00:30:00');
        $lowongan->forceFill(['batas_lamaran' => '2026-12-27', 'status' => Lowongan::STATUS_DITUTUP])->save();
        $this->actingAs($pemilik)
            ->from(route('dashboard.posts'))
            ->post(route('dashboard.posts.tutup', $lowongan))
            ->assertSessionHasErrors('batas_lamaran');
        $this->assertSame(Lowongan::STATUS_DITUTUP, $lowongan->fresh()->status);

        $lowongan->forceFill(['status' => Lowongan::STATUS_NONAKTIF])->save();
        $this->actingAs($pemilik)
            ->from(route('dashboard.posts'))
            ->post(route('dashboard.posts.toggle', $lowongan))
            ->assertSessionHasErrors('batas_lamaran');
        $this->assertSame(Lowongan::STATUS_NONAKTIF, $lowongan->fresh()->status);

        // Admin tetap dapat mencabut moderasi walau batas lewat, tetapi lowongan tetap tertutup di publik.
        $lowongan->forceFill(['status' => Lowongan::STATUS_AKTIF, 'dinonaktifkan_admin' => true])->save();
        $sebelumFullTime = $this->jumlahDitemukan(route('jobs.fulltime'), 'lowongan full-time');
        $this->actingAs($admin)
            ->from(route('admin.content'))
            ->post(route('admin.moderasi.aktifkan-kembali', ['jenis' => 'lowongan', 'id' => $lowongan->id]), [
                'alasan' => 'Sudah ditinjau ulang dan diperbaiki.',
                'konfirmasi' => 'on',
            ])
            ->assertRedirect(route('admin.content'))
            ->assertSessionHas('status');
        $this->assertFalse($lowongan->fresh()->dinonaktifkanOlehAdmin());
        $this->assertDatabaseHas('moderasi_logs', [
            'objek_type' => $lowongan->getMorphClass(),
            'objek_id' => $lowongan->id,
            'aksi' => \App\Models\ModerasiLog::AKSI_AKTIFKAN_KEMBALI,
        ]);
        $this->assertSame($sebelumFullTime, $this->jumlahDitemukan(route('jobs.fulltime'), 'lowongan full-time'));
        $this->get(route('jobs.show', $lowongan->slug))
            ->assertOk()->assertSee('Ditutup')->assertDontSee('Lamar Sekarang');
        $this->assertFalse($lowongan->fresh()->bisaDilamar());
        $this->assertFalse($lowongan->fresh()->bukaRekrutmen());
    }

    public function test_postingan_saya_menghitung_lowongan_terbuka_dan_menandai_batas_lewat_tanpa_mengubah_status(): void
    {
        $this->diWib('2026-12-27 10:00:00');
        $pemilik = User::factory()->create();

        $this->lowongan($pemilik, ['judul' => 'Aktif Masih Berlaku', 'batas_lamaran' => '2027-01-10']);
        $lewat = $this->lowongan($pemilik, ['judul' => 'Aktif Batas Lewat', 'batas_lamaran' => '2026-12-26']);
        $this->lowongan($pemilik, [
            'judul' => 'Ditutup Masih Berlaku',
            'status' => Lowongan::STATUS_DITUTUP,
            'batas_lamaran' => '2027-01-10',
        ]);

        $this->actingAs($pemilik)
            ->get(route('dashboard.posts'))
            ->assertOk()
            ->assertSee('3 lowongan • 1 masih menerima lamaran')
            ->assertSee('Aktif Batas Lewat')
            ->assertSee('>Batas lewat<', false);

        $this->assertSame(Lowongan::STATUS_AKTIF, $lewat->fresh()->status);
        $this->assertDatabaseHas('lowongans', ['id' => $lewat->id, 'status' => Lowongan::STATUS_AKTIF]);

        $this->actingAs($pemilik)
            ->get(route('dashboard.posts', ['status' => Lowongan::STATUS_AKTIF]))
            ->assertOk()
            ->assertSee('Aktif Masih Berlaku')
            ->assertSee('Aktif Batas Lewat')
            ->assertSee('>Batas lewat<', false)
            ->assertSee('3 lowongan • 1 masih menerima lamaran');
    }

    public function test_pemilik_bisa_memperpanjang_batas_lowongan_aktif_yang_lewat_hingga_tampil_lagi_di_katalog(): void
    {
        Storage::fake('local');
        $this->diWib('2026-12-27 10:00:00');
        $pemilik = User::factory()->create();
        $pelamar = User::factory()->create();
        $sebelumFullTime = $this->jumlahDitemukan(route('jobs.fulltime'), 'lowongan full-time');

        $lowongan = $this->lowongan($pemilik, [
            'judul' => 'Perpanjang Batas Aktif',
            'batas_lamaran' => '2026-12-26',
        ]);

        $this->get(route('jobs.fulltime'))
            ->assertOk()->assertDontSee('Perpanjang Batas Aktif')
            ->assertSee($sebelumFullTime.' lowongan full-time ditemukan');
        $this->actingAs($pelamar)
            ->from(route('jobs.show', $lowongan->slug))
            ->post(route('lamaran.store', $lowongan->slug), ['cv' => $this->pdf()])
            ->assertSessionHasErrors('lamaran');
        $this->assertDatabaseCount('lamarans', 0);

        $payload = [
            'judul' => 'Perpanjang Batas Aktif',
            'perusahaan' => $lowongan->perusahaan,
            'kategori' => 'Full-Time',
            'metode' => 'onsite',
            'kecamatan' => 'Purwokerto Utara',
            'deskripsi' => 'Menyelesaikan pekerjaan administrasi harian di kantor cabang.',
            'persyaratan' => 'Teliti, rapi, dan mampu menggunakan komputer.',
            'pendidikan_minimum' => 'sma',
            'batas_lamaran' => '2027-01-10',
            'bayaran' => '3.000.000',
        ];

        $this->actingAs($pemilik)
            ->put(route('dashboard.create-job.update', $lowongan), $payload)
            ->assertRedirect(route('dashboard.posts'));
        $this->assertSame('2027-01-10', $lowongan->fresh()->batas_lamaran->toDateString());

        $this->actingAs($pemilik)
            ->get(route('dashboard.posts'))
            ->assertOk()
            ->assertSee('1 lowongan • 1 masih menerima lamaran')
            ->assertDontSee('Batas lewat');

        $this->get(route('jobs.fulltime'))
            ->assertOk()
            ->assertSee('Perpanjang Batas Aktif')
            ->assertSee(($sebelumFullTime + 1).' lowongan full-time ditemukan');
        $this->actingAs($pelamar)->get(route('jobs.show', $lowongan->slug))
            ->assertOk()->assertSee('Aktif')->assertSee('Lamar Sekarang');
        $this->actingAs($pelamar)->post(route('lamaran.store', $lowongan->slug), ['cv' => $this->pdf()])
            ->assertRedirect(route('dashboard.applications'));
        $this->assertDatabaseCount('lamarans', 1);
    }

    public function test_lowongan_ditutup_dan_batas_lewat_bisa_diperpanjang_lalu_dibuka_kembali(): void
    {
        Storage::fake('local');
        $this->diWib('2026-12-27 10:00:00');
        $pemilik = User::factory()->create();
        $pelamar = User::factory()->create();
        $sebelumFullTime = $this->jumlahDitemukan(route('jobs.fulltime'), 'lowongan full-time');

        $lowongan = $this->lowongan($pemilik, [
            'judul' => 'Ditutup Batas Lewat',
            'status' => Lowongan::STATUS_DITUTUP,
            'batas_lamaran' => '2026-12-26',
        ]);

        $this->get(route('jobs.fulltime'))
            ->assertOk()->assertDontSee('Ditutup Batas Lewat')
            ->assertSee($sebelumFullTime.' lowongan full-time ditemukan');

        // Buka ditolak selama batas masih lewat.
        $this->actingAs($pemilik)
            ->from(route('dashboard.posts'))
            ->post(route('dashboard.posts.tutup', $lowongan))
            ->assertSessionHasErrors('batas_lamaran');
        $this->assertSame(Lowongan::STATUS_DITUTUP, $lowongan->fresh()->status);

        $payload = [
            'judul' => 'Ditutup Batas Lewat',
            'perusahaan' => $lowongan->perusahaan,
            'kategori' => 'Full-Time',
            'metode' => 'onsite',
            'kecamatan' => 'Purwokerto Utara',
            'deskripsi' => 'Menyelesaikan pekerjaan administrasi harian di kantor cabang.',
            'persyaratan' => 'Teliti, rapi, dan mampu menggunakan komputer.',
            'pendidikan_minimum' => 'sma',
            'batas_lamaran' => '2027-01-10',
            'bayaran' => '3.000.000',
        ];

        $this->actingAs($pemilik)
            ->put(route('dashboard.create-job.update', $lowongan), $payload)
            ->assertRedirect(route('dashboard.posts'));
        $this->assertSame(Lowongan::STATUS_DITUTUP, $lowongan->fresh()->status);
        $this->assertSame('2027-01-10', $lowongan->fresh()->batas_lamaran->toDateString());
        $this->get(route('jobs.fulltime'))->assertOk()->assertDontSee('Ditutup Batas Lewat');
        $this->actingAs($pemilik)
            ->get(route('dashboard.posts'))
            ->assertOk()
            ->assertSee('1 lowongan • 0 masih menerima lamaran')
            ->assertDontSee('Batas lewat');

        $this->actingAs($pemilik)
            ->post(route('dashboard.posts.tutup', $lowongan))
            ->assertRedirect()
            ->assertSessionHas('sukses');
        $this->assertSame(Lowongan::STATUS_AKTIF, $lowongan->fresh()->status);

        $this->get(route('jobs.fulltime'))
            ->assertOk()
            ->assertSee('Ditutup Batas Lewat')
            ->assertSee(($sebelumFullTime + 1).' lowongan full-time ditemukan');
        $this->actingAs($pelamar)->get(route('jobs.show', $lowongan->slug))
            ->assertOk()->assertSee('Aktif')->assertSee('Lamar Sekarang');
        $this->actingAs($pelamar)->post(route('lamaran.store', $lowongan->slug), ['cv' => $this->pdf()])
            ->assertRedirect(route('dashboard.applications'));
        $this->assertDatabaseCount('lamarans', 1);
    }

    public function test_data_dummy_tetap_tampil_dan_terhitung_tanpa_batas_lamaran(): void
    {
        $this->diWib('2026-12-27 10:00:00');

        $this->get(route('jobs.fulltime'))
            ->assertOk()
            ->assertSee('Staf Administrasi')
            ->assertSee('Barista')
            ->assertSee('lowongan full-time ditemukan');
        $this->assertGreaterThan(0, $this->jumlahDitemukan(route('jobs.fulltime'), 'lowongan full-time'));
        $this->assertGreaterThan(0, $this->jumlahDitemukan(route('jobs.freelance'), 'proyek freelance'));
    }
}
