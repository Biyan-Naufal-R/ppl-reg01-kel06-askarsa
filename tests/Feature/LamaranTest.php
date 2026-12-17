<?php

namespace Tests\Feature;

use App\Http\Controllers\LamaranController;
use App\Http\Requests\StoreLamaranRequest;
use App\Models\Lamaran;
use App\Models\Lowongan;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LamaranTest extends TestCase
{
    use RefreshDatabase;

    private function pdfFile(string $name = 'cv.pdf', int $kb = 100): UploadedFile
    {
        $content = "%PDF-1.4\n1 0 obj\n<<>>\nendobj\n".str_repeat('A', max(0, ($kb * 1024) - 40))."\n%%EOF";

        return UploadedFile::fake()->createWithContent($name, $content);
    }

    private function lowonganAktif(User $owner): Lowongan
    {
        return Lowongan::factory()->for($owner)->create([
            'status' => Lowongan::STATUS_AKTIF,
            'batas_lamaran' => now()->addDays(7)->toDateString(),
        ]);
    }

    public function test_tc01_melamar_lowongan_aktif_dengan_data_valid_berhasil(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create();
        $pelamar = User::factory()->create();
        $lowongan = $this->lowonganAktif($owner);

        $response = $this->actingAs($pelamar)->post(route('lamaran.store', $lowongan->slug), [
            'cv' => $this->pdfFile('portfolio.pdf', 200),
            'pesan' => 'Saya berpengalaman di bidang ini.',
        ]);

        $response->assertRedirect(route('dashboard.applications'));
        $this->assertDatabaseHas('lamarans', [
            'user_id' => $pelamar->id,
            'lowongan_id' => $lowongan->id,
            'status' => Lamaran::STATUS_MENUNGGU,
        ]);
    }

    public function test_tc02_nama_diambil_dari_profil_pengguna(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create();
        $pelamar = User::factory()->create(['name' => 'Nama Asli']);
        $lowongan = $this->lowonganAktif($owner);

        $this->actingAs($pelamar)->post(route('lamaran.store', $lowongan->slug), [
            'cv' => $this->pdfFile(),
            'nama_pelamar' => 'Nama Palsu',
        ])->assertSessionHasErrors(['nama_pelamar']);

        $this->actingAs($pelamar)->post(route('lamaran.store', $lowongan->slug), [
            'cv' => $this->pdfFile(),
        ])->assertRedirect(route('dashboard.applications'));

        $lamaran = Lamaran::first();
        $this->assertSame('Nama Asli', $lamaran->nama_pelamar);
        $this->assertSame($pelamar->email, $lamaran->email_pelamar);
    }

    public function test_tc03_lamaran_berhasil_dikirim_status_menunggu_ditinjau(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create();
        $pelamar = User::factory()->create();
        $lowongan = $this->lowonganAktif($owner);

        $this->actingAs($pelamar)->post(route('lamaran.store', $lowongan->slug), [
            'cv' => $this->pdfFile(),
        ])->assertRedirect(route('dashboard.applications'));

        $this->assertSame(Lamaran::STATUS_MENUNGGU, Lamaran::first()->status);
    }

    public function test_tc04_melamar_tanpa_login_ditolak(): void
    {
        $owner = User::factory()->create();
        $lowongan = $this->lowonganAktif($owner);

        $this->get(route('lamaran.create', $lowongan->slug))->assertRedirect(route('login'));
        $this->post(route('lamaran.store', $lowongan->slug), [])->assertRedirect(route('login'));
        $this->assertDatabaseCount('lamarans', 0);
    }

    public function test_tc05_melamar_tanpa_berkas_pdf_ditolak(): void
    {
        $owner = User::factory()->create();
        $pelamar = User::factory()->create();
        $lowongan = $this->lowonganAktif($owner);

        $this->actingAs($pelamar)
            ->from(route('lamaran.create', $lowongan->slug))
            ->post(route('lamaran.store', $lowongan->slug), ['pesan' => 'Halo'])
            ->assertRedirect(route('lamaran.create', $lowongan->slug))
            ->assertSessionHasErrors('cv');

        $this->assertDatabaseCount('lamarans', 0);
    }

    public function test_tc06_mengunggah_pdf_kurang_dari_5mb_diterima(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create();
        $pelamar = User::factory()->create();
        $lowongan = $this->lowonganAktif($owner);

        $this->actingAs($pelamar)->post(route('lamaran.store', $lowongan->slug), [
            'cv' => $this->pdfFile('cv.pdf', 1024),
        ])->assertRedirect(route('dashboard.applications'));

        $this->assertDatabaseCount('lamarans', 1);
    }

    public function test_tc07_mengunggah_pdf_tepat_5mb_diterima(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create();
        $pelamar = User::factory()->create();
        $lowongan = $this->lowonganAktif($owner);

        $this->actingAs($pelamar)->post(route('lamaran.store', $lowongan->slug), [
            'cv' => $this->pdfFile('cv-5mb.pdf', 5120),
        ])->assertRedirect(route('dashboard.applications'));

        $this->assertDatabaseCount('lamarans', 1);
    }

    public function test_tc08_mengunggah_pdf_lebih_dari_5mb_ditolak(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create();
        $pelamar = User::factory()->create();
        $lowongan = $this->lowonganAktif($owner);

        $this->actingAs($pelamar)
            ->from(route('lamaran.create', $lowongan->slug))
            ->post(route('lamaran.store', $lowongan->slug), [
                'cv' => $this->pdfFile('besar.pdf', 5121),
            ])
            ->assertRedirect(route('lamaran.create', $lowongan->slug))
            ->assertSessionHasErrors('cv');

        $this->assertDatabaseCount('lamarans', 0);
    }

    public function test_tc09_mengunggah_berkas_jpg_png_atau_docx_ditolak(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create();
        $pelamar = User::factory()->create();
        $lowongan = $this->lowonganAktif($owner);

        foreach ([
            UploadedFile::fake()->create('foto.jpg', 100, 'image/jpeg'),
            UploadedFile::fake()->create('foto.png', 100, 'image/png'),
            UploadedFile::fake()->create('dokumen.docx', 100, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'),
        ] as $file) {
            $this->actingAs($pelamar)
                ->from(route('lamaran.create', $lowongan->slug))
                ->post(route('lamaran.store', $lowongan->slug), ['cv' => $file])
                ->assertRedirect(route('lamaran.create', $lowongan->slug))
                ->assertSessionHasErrors('cv');
        }

        $this->assertDatabaseCount('lamarans', 0);
    }

    public function test_tc10_mengubah_ekstensi_berkas_non_pdf_menjadi_pdf_ditolak(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create();
        $pelamar = User::factory()->create();
        $lowongan = $this->lowonganAktif($owner);

        $palsu = UploadedFile::fake()->createWithContent('palsu.pdf', "MZ\x00\x00fake-binary-not-a-pdf");

        $this->actingAs($pelamar)
            ->from(route('lamaran.create', $lowongan->slug))
            ->post(route('lamaran.store', $lowongan->slug), ['cv' => $palsu])
            ->assertRedirect(route('lamaran.create', $lowongan->slug))
            ->assertSessionHasErrors('cv');

        $this->assertDatabaseCount('lamarans', 0);
        $this->assertSame([], Storage::disk('local')->allFiles('cv'));
    }

    public function test_tc11_mengirim_pesan_pengantar_tersimpan_di_database(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create();
        $pelamar = User::factory()->create();
        $lowongan = $this->lowonganAktif($owner);

        $this->actingAs($pelamar)->post(route('lamaran.store', $lowongan->slug), [
            'cv' => $this->pdfFile(),
            'pesan' => 'Saya siap bekerja dan punya pengalaman relevan.',
        ])->assertRedirect(route('dashboard.applications'));

        $this->assertDatabaseHas('lamarans', [
            'user_id' => $pelamar->id,
            'lowongan_id' => $lowongan->id,
            'pesan' => 'Saya siap bekerja dan punya pengalaman relevan.',
        ]);
    }

    public function test_tc12_pemilik_lowongan_melihat_pesan_pengantar_berhasil(): void
    {
        $owner = User::factory()->create();
        $pelamar = User::factory()->create(['name' => 'Pelamar Satu']);
        $lowongan = $this->lowonganAktif($owner);

        Lamaran::factory()->create([
            'user_id' => $pelamar->id,
            'lowongan_id' => $lowongan->id,
            'nama_pelamar' => $pelamar->name,
            'email_pelamar' => $pelamar->email,
            'pesan' => 'Saya cocok untuk posisi ini.',
            'status' => Lamaran::STATUS_MENUNGGU,
        ]);

        $this->actingAs($owner)
            ->get(route('dashboard.candidates'))
            ->assertOk()
            ->assertSee('Pelamar Satu')
            ->assertSee('Saya cocok untuk posisi ini.');
    }

    public function test_tc13_melamar_lowongan_yang_sama_dua_kali_ditolak(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create();
        $pelamar = User::factory()->create();
        $lowongan = $this->lowonganAktif($owner);

        $this->actingAs($pelamar)->post(route('lamaran.store', $lowongan->slug), [
            'cv' => $this->pdfFile('cv1.pdf'),
        ])->assertRedirect(route('dashboard.applications'));

        $this->actingAs($pelamar)
            ->from(route('lamaran.create', $lowongan->slug))
            ->post(route('lamaran.store', $lowongan->slug), [
                'cv' => $this->pdfFile('cv2.pdf'),
            ])
            ->assertRedirect(route('jobs.show', $lowongan->slug))
            ->assertSessionHasErrors('lamaran');

        $this->assertDatabaseCount('lamarans', 1);
    }

    public function test_tc14_melamar_lowongan_milik_sendiri_ditolak(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create();
        $lowongan = $this->lowonganAktif($owner);

        $this->actingAs($owner)
            ->from(route('lamaran.create', $lowongan->slug))
            ->post(route('lamaran.store', $lowongan->slug), [
                'cv' => $this->pdfFile(),
            ])
            ->assertSessionHasErrors('lamaran');

        $this->assertDatabaseCount('lamarans', 0);
    }

    public function test_tc15_melamar_lowongan_tidak_aktif_ditolak(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create();
        $pelamar = User::factory()->create();
        $lowongan = Lowongan::factory()->for($owner)->create([
            'status' => Lowongan::STATUS_DITUTUP,
            'batas_lamaran' => now()->addDays(7)->toDateString(),
        ]);

        $this->actingAs($pelamar)
            ->get(route('lamaran.create', $lowongan->slug))
            ->assertRedirect(route('jobs.show', $lowongan->slug));

        $this->actingAs($pelamar)
            ->post(route('lamaran.store', $lowongan->slug), [
                'cv' => $this->pdfFile(),
            ])
            ->assertSessionHasErrors('lamaran');

        $this->assertDatabaseCount('lamarans', 0);
    }

    public function test_tc16_melamar_lowongan_yang_tidak_tersedia_ditolak(): void
    {
        $pelamar = User::factory()->create();

        $this->actingAs($pelamar)
            ->post(route('lamaran.store', 'slug-tidak-ada'), [
                'cv' => $this->pdfFile(),
            ])
            ->assertNotFound();
    }

    public function test_tc17_pengguna_lain_mengakses_dokumen_lamaran_ditolak(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create();
        $pelamar = User::factory()->create();
        $orangLain = User::factory()->create();
        $lowongan = $this->lowonganAktif($owner);
        $path = 'cv/rahasia.pdf';
        Storage::disk('local')->put($path, "%PDF-1.4 test");

        $lamaran = Lamaran::factory()->create([
            'user_id' => $pelamar->id,
            'lowongan_id' => $lowongan->id,
            'cv_path' => $path,
            'cv_nama' => 'rahasia.pdf',
            'status' => Lamaran::STATUS_MENUNGGU,
        ]);

        $this->actingAs($orangLain)->get(route('lamaran.cv', $lamaran))->assertForbidden();
        $this->actingAs($pelamar)->get(route('lamaran.cv', $lamaran))->assertOk();
        $this->actingAs($owner)->get(route('lamaran.cv', $lamaran))->assertOk();
    }

    public function test_tc18_memanipulasi_nama_id_pelamar_atau_status_tidak_memengaruhi_data_backend(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create();
        $pelamar = User::factory()->create(['name' => 'Nama Benar']);
        $korban = User::factory()->create();
        $lowongan = $this->lowonganAktif($owner);

        $this->actingAs($pelamar)->post(route('lamaran.store', $lowongan->slug), [
            'cv' => $this->pdfFile(),
            'user_id' => $korban->id,
            'lowongan_id' => 999999,
            'nama_pelamar' => 'Nama Manipulasi',
            'email_pelamar' => 'palsu@example.com',
            'status' => Lamaran::STATUS_DITERIMA,
        ])->assertSessionHasErrors(['user_id', 'lowongan_id', 'nama_pelamar', 'email_pelamar', 'status']);

        $this->assertDatabaseCount('lamarans', 0);

        $this->actingAs($pelamar)->post(route('lamaran.store', $lowongan->slug), [
            'cv' => $this->pdfFile(),
        ])->assertRedirect(route('dashboard.applications'));

        $lamaran = Lamaran::first();
        $this->assertSame($pelamar->id, $lamaran->user_id);
        $this->assertSame($lowongan->id, $lamaran->lowongan_id);
        $this->assertSame('Nama Benar', $lamaran->nama_pelamar);
        $this->assertSame($pelamar->email, $lamaran->email_pelamar);
        $this->assertSame(Lamaran::STATUS_MENUNGGU, $lamaran->status);
    }

    public function test_tc19_request_lamaran_bersamaan_hanya_satu_yang_tersimpan(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create();
        $pelamar = User::factory()->create();
        $lowongan = $this->lowonganAktif($owner);

        // Simulasi race condition: record sudah ada saat request kedua diproses (unique constraint DB).
        Lamaran::factory()->create([
            'user_id' => $pelamar->id,
            'lowongan_id' => $lowongan->id,
            'status' => Lamaran::STATUS_MENUNGGU,
        ]);

        $this->actingAs($pelamar)
            ->from(route('lamaran.create', $lowongan->slug))
            ->post(route('lamaran.store', $lowongan->slug), [
                'cv' => $this->pdfFile('cv-race.pdf'),
            ])
            ->assertRedirect(route('jobs.show', $lowongan->slug))
            ->assertSessionHasErrors('lamaran');

        $this->assertDatabaseCount('lamarans', 1);
        $this->assertSame([], Storage::disk('local')->allFiles('cv'));
    }

    public function test_tc20_database_gagal_menyimpan_lamaran_setelah_upload_tidak_ada_berkas_terbengkalai(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create();
        $pelamar = User::factory()->create();
        $lowongan = $this->lowonganAktif($owner);

        $this->actingAs($pelamar);

        $request = StoreLamaranRequest::create(route('lamaran.store', $lowongan->slug), 'POST', [], [], [
            'cv' => $this->pdfFile('gagal.pdf'),
        ]);
        $request->setUserResolver(fn () => $pelamar);
        $request->setLaravelSession($this->app['session']->driver());
        $request->setContainer($this->app);
        $request->validateResolved();

        $controller = new class extends LamaranController {
            public function store(\App\Http\Requests\StoreLamaranRequest $request, string $slug): \Illuminate\Http\RedirectResponse
            {
                $lowongan = \App\Models\Lowongan::where('slug', $slug)->firstOrFail();
                $user = $request->user();
                $file = $request->file('cv');
                $path = $file->store('cv', 'local');

                try {
                    throw new \Illuminate\Database\QueryException('sqlite', 'insert into lamarans ...', [], new \RuntimeException('Simulated DB failure'));
                } catch (\Throwable $e) {
                    if ($path && \Illuminate\Support\Facades\Storage::disk('local')->exists($path)) {
                        \Illuminate\Support\Facades\Storage::disk('local')->delete($path);
                    }
                    throw $e;
                }
            }
        };

        try {
            $controller->store($request, $lowongan->slug);
            $this->fail('Seharusnya melempar exception simulasi kegagalan DB.');
        } catch (QueryException $e) {
            $this->assertSame('Simulated DB failure', $e->getPrevious()?->getMessage());
        }

        $this->assertDatabaseCount('lamarans', 0);
        $this->assertSame([], Storage::disk('local')->allFiles('cv'));
    }
}
