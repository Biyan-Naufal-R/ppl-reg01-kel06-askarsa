<?php

namespace Tests\Feature;

use App\Models\Lamaran;
use App\Models\Lowongan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PelamarMasukSeleksiTest extends TestCase
{
    use RefreshDatabase;

    private function pdfFile(string $name = 'cv.pdf'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent(
            $name,
            "%PDF-1.4\n1 0 obj\n<<>>\nendobj\n%%EOF",
        );
    }

    private function lowongan(User $pemilik, string $status = Lowongan::STATUS_AKTIF): Lowongan
    {
        return Lowongan::factory()->for($pemilik)->create([
            'status' => $status,
            'batas_lamaran' => now()->addDays(7)->toDateString(),
        ]);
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
            'cv_nama' => 'cv-pelamar.pdf',
            'pesan' => 'Saya memiliki pengalaman relevan.',
            'status' => Lamaran::STATUS_MENUNGGU,
        ], $overrides));
    }

    public function test_pbi037_ac1_daftar_pelamar_masuk_hanya_mencakup_lowongan_milik_pemilik(): void
    {
        Storage::fake('local');
        $pemilik = User::factory()->create();
        $orangLain = User::factory()->create();
        $kandidatSaya = User::factory()->create(['name' => 'Kandidat Milik Sendiri']);
        $kandidatOrangLain = User::factory()->create(['name' => 'Kandidat Rahasia Orang Lain']);

        $lowonganSaya = $this->lowongan($pemilik);
        $lowonganOrangLain = $this->lowongan($orangLain);

        $this->lamaran($kandidatSaya, $lowonganSaya);
        $this->lamaran($kandidatOrangLain, $lowonganOrangLain);

        $this->actingAs($pemilik)
            ->get(route('dashboard.candidates'))
            ->assertOk()
            ->assertSee('Kandidat Milik Sendiri')
            ->assertSee($lowonganSaya->judul)
            ->assertDontSee('Kandidat Rahasia Orang Lain')
            ->assertDontSee($lowonganOrangLain->judul);

        $this->actingAs($pemilik)
            ->get(route('dashboard.candidates', ['q' => 'Kandidat Rahasia']))
            ->assertOk()
            ->assertDontSee('Kandidat Rahasia Orang Lain');
    }

    public function test_pbi037_ac2_nama_tanggal_pesan_dan_status_tampil_serta_pesan_di_escape(): void
    {
        Storage::fake('local');
        $pemilik = User::factory()->create();
        $pelamar = User::factory()->create(['name' => 'Budi Santoso']);
        $pesan = '<script>alert("xss")</script> Saya siap bergabung.';
        $lamaran = $this->lamaran($pelamar, $this->lowongan($pemilik), [
            'pesan' => $pesan,
            'status' => Lamaran::STATUS_DIPROSES,
            'created_at' => now()->subDays(2),
        ]);

        $response = $this->actingAs($pemilik)
            ->get(route('dashboard.candidates'))
            ->assertOk()
            ->assertSee('Budi Santoso')
            ->assertSee($lamaran->created_at->format('d M Y'))
            ->assertSee(e($pesan), false)
            ->assertSee('Diproses')
            ->assertSee('name="_token"', false);

        $response->assertDontSee('<script>alert("xss")</script>', false);
    }

    public function test_pbi038_cv_hanya_dapat_dibuka_oleh_pemilik_lowongan_dan_pelamar_terkait(): void
    {
        Storage::fake('local');
        $pemilik = User::factory()->create();
        $pelamar = User::factory()->create();
        $orangLain = User::factory()->create();
        $admin = User::factory()->create(['role' => 'admin']);
        $lamaran = $this->lamaran($pelamar, $this->lowongan($pemilik));

        $this->get(route('lamaran.cv', $lamaran))->assertRedirect(route('login'));
        $this->actingAs($orangLain)->get(route('lamaran.cv', $lamaran))->assertForbidden();
        $this->actingAs($admin)->get(route('lamaran.cv', $lamaran))->assertForbidden();

        $this->actingAs($pemilik)->get(route('lamaran.cv', $lamaran))->assertOk();
        $this->actingAs($pelamar)->get(route('lamaran.cv', $lamaran))->assertOk();

        // Disk privat tidak memiliki URL publik yang bisa ditebak tanpa signature.
        $this->actingAs($pemilik)
            ->get('/storage/'.$lamaran->cv_path)
            ->assertForbidden();
    }

    public function test_pbi038_berkas_hilang_menampilkan_tampilan_aman_dan_menghasilkan_404(): void
    {
        Storage::fake('local');
        $pemilik = User::factory()->create();
        $pelamar = User::factory()->create();
        $lamaran = $this->lamaran($pelamar, $this->lowongan($pemilik), [
            'cv_path' => 'cv/berkas-yang-hilang.pdf',
        ]);

        $this->actingAs($pemilik)
            ->get(route('dashboard.candidates'))
            ->assertOk()
            ->assertSee('Berkas tidak tersedia')
            ->assertDontSee('Lihat CV');

        $this->actingAs($pelamar)
            ->get(route('lamaran.show', $lamaran))
            ->assertOk()
            ->assertSee('Berkas tidak tersedia.')
            ->assertDontSee('Lihat / Unduh CV');

        $this->actingAs($pemilik)
            ->get(route('lamaran.cv', $lamaran))
            ->assertNotFound()
            ->assertDontSee('storage/app');
    }

    public function test_pbi039_ac1_status_awal_transisi_dan_otorisasi_divalidasi_di_backend(): void
    {
        Storage::fake('local');
        $pemilik = User::factory()->create();
        $pelamar = User::factory()->create();
        $orangLain = User::factory()->create();
        $admin = User::factory()->create(['role' => 'admin']);
        $lowongan = $this->lowongan($pemilik);

        $this->actingAs($pelamar)
            ->from(route('lamaran.create', $lowongan->slug))
            ->post(route('lamaran.store', $lowongan->slug), [
                'cv' => $this->pdfFile(),
                'status' => Lamaran::STATUS_DITERIMA,
            ])
            ->assertSessionHasErrors(['status']);
        $this->assertDatabaseCount('lamarans', 0);

        $this->actingAs($pelamar)->post(route('lamaran.store', $lowongan->slug), [
            'cv' => $this->pdfFile(),
        ])->assertRedirect(route('dashboard.applications'));

        $this->assertDatabaseHas('lamarans', [
            'user_id' => $pelamar->id,
            'lowongan_id' => $lowongan->id,
            'status' => Lamaran::STATUS_MENUNGGU,
        ]);

        $lamaran = Lamaran::firstOrFail();

        $this->post(route('logout'))->assertRedirect();
        $this->post(route('lamaran.proses', $lamaran))->assertRedirect(route('login'));
        foreach ([$orangLain, $admin, $pelamar] as $pembuatKacau) {
            $this->actingAs($pembuatKacau)->post(route('lamaran.proses', $lamaran))->assertForbidden();
            $this->actingAs($pembuatKacau)->post(route('lamaran.terima', $lamaran))->assertForbidden();
            $this->actingAs($pembuatKacau)->post(route('lamaran.tolak', $lamaran))->assertForbidden();
        }
        $this->assertSame(Lamaran::STATUS_MENUNGGU, $lamaran->fresh()->status);

        $this->actingAs($pemilik)
            ->post(route('lamaran.terima', $lamaran))
            ->assertRedirect()
            ->assertSessionHasErrors('status');
        $this->assertSame(Lamaran::STATUS_MENUNGGU, $lamaran->fresh()->status);

        // Payload status tambahan diabaikan; hanya transisi yang sah yang berlaku.
        $this->actingAs($pemilik)
            ->post(route('lamaran.proses', $lamaran), ['status' => Lamaran::STATUS_DITERIMA])
            ->assertRedirect()
            ->assertSessionHas('sukses');
        $this->assertSame(Lamaran::STATUS_DIPROSES, $lamaran->fresh()->status);

        $this->actingAs($pemilik)
            ->post(route('lamaran.terima', $lamaran))
            ->assertRedirect()
            ->assertSessionHas('sukses');
        $this->assertSame(Lamaran::STATUS_DITERIMA, $lamaran->fresh()->status);

        $this->actingAs($pemilik)
            ->post(route('lamaran.tolak', $lamaran))
            ->assertRedirect()
            ->assertSessionHasErrors('status');
        $this->assertSame(Lamaran::STATUS_DITERIMA, $lamaran->fresh()->status);
    }

    public function test_pbi039_ac2_perubahan_status_tersimpan_tampil_di_lamaran_saya_dan_notifikasi_tetap_jalan(): void
    {
        Storage::fake('local');
        $pemilik = User::factory()->create();
        $pelamar = User::factory()->create();
        $lamaran = $this->lamaran($pelamar, $this->lowongan($pemilik));

        $this->actingAs($pemilik)->post(route('lamaran.proses', $lamaran))->assertRedirect();

        $this->actingAs($pelamar)
            ->get(route('dashboard.applications'))
            ->assertOk()
            ->assertSee('Diproses');
        $this->actingAs($pelamar)
            ->get(route('lamaran.show', $lamaran))
            ->assertOk()
            ->assertSee('Diproses');
        $this->actingAs($pemilik)
            ->get(route('dashboard.candidates'))
            ->assertOk()
            ->assertSee('Diproses');

        $notifikasi = $pelamar->fresh()->notifications()->firstOrFail();
        $this->assertSame('lamaran_status', $notifikasi->data['type']);
        $this->assertSame(Lamaran::STATUS_MENUNGGU, $notifikasi->data['status_from']);
        $this->assertSame(Lamaran::STATUS_DIPROSES, $notifikasi->data['status_to']);
        $this->assertSame(route('lamaran.show', $lamaran), $notifikasi->data['url']);

        $this->actingAs($pemilik)->post(route('lamaran.terima', $lamaran))->assertRedirect();
        $this->assertSame(Lamaran::STATUS_DITERIMA, $lamaran->fresh()->status);

        $this->actingAs($pelamar)
            ->get(route('dashboard.applications'))
            ->assertOk()
            ->assertSee('Diterima');
        $this->assertSame(2, $pelamar->fresh()->notifications()->count());
    }

    public function test_pbi040_ac1_menerima_kandidat_menutup_lowongan_otomatis_dan_menolak_lamaran_baru(): void
    {
        Storage::fake('local');
        $pemilik = User::factory()->create();
        $pelamarPertama = User::factory()->create();
        $pelamarBaru = User::factory()->create();
        $lowongan = $this->lowongan($pemilik);
        $lamaran = $this->lamaran($pelamarPertama, $lowongan);

        $this->actingAs($pemilik)->post(route('lamaran.proses', $lamaran))->assertRedirect();
        $this->assertSame(Lowongan::STATUS_AKTIF, $lowongan->fresh()->status);

        $this->actingAs($pemilik)
            ->post(route('lamaran.terima', $lamaran))
            ->assertRedirect()
            ->assertSessionHas('sukses', 'Lamaran telah diterima. Rekrutmen lowongan ditutup.');

        $this->assertSame(Lowongan::STATUS_DITUTUP, $lowongan->fresh()->status);

        $this->actingAs($pelamarBaru)
            ->get(route('lamaran.create', $lowongan->slug))
            ->assertRedirect(route('jobs.show', $lowongan->slug))
            ->assertSessionHasErrors('lamaran');

        $this->actingAs($pelamarBaru)
            ->from(route('jobs.show', $lowongan->slug))
            ->post(route('lamaran.store', $lowongan->slug), ['cv' => $this->pdfFile('cv-baru.pdf')])
            ->assertRedirect(route('jobs.show', $lowongan->slug))
            ->assertSessionHasErrors('lamaran');

        $this->assertDatabaseCount('lamarans', 1);
        $this->assertSame([], Storage::disk('local')->allFiles('cv/'.$pelamarBaru->id));
    }

    public function test_pbi040_ac1_lowongan_yang_sudah_ditutup_tidak_terbuka_saat_menerima_kandidat_lain_dan_bisa_dibuka_kembali(): void
    {
        Storage::fake('local');
        $pemilik = User::factory()->create();
        $pelamarSatu = User::factory()->create();
        $pelamarDua = User::factory()->create();
        $pelamarTiga = User::factory()->create();
        $lowongan = $this->lowongan($pemilik);

        $satu = $this->lamaran($pelamarSatu, $lowongan, ['status' => Lamaran::STATUS_DIPROSES]);
        $dua = $this->lamaran($pelamarDua, $lowongan, ['status' => Lamaran::STATUS_DIPROSES]);

        $this->actingAs($pemilik)
            ->post(route('dashboard.posts.tutup', $lowongan))
            ->assertRedirect()
            ->assertSessionHas('sukses');
        $this->assertSame(Lowongan::STATUS_DITUTUP, $lowongan->fresh()->status);

        $this->actingAs($pemilik)->post(route('lamaran.terima', $satu))->assertRedirect();
        $this->assertSame(Lowongan::STATUS_DITUTUP, $lowongan->fresh()->status);

        $this->actingAs($pemilik)->post(route('lamaran.terima', $dua))->assertRedirect();
        $this->assertSame(Lowongan::STATUS_DITUTUP, $lowongan->fresh()->status);

        $this->actingAs($pemilik)
            ->post(route('dashboard.posts.tutup', $lowongan))
            ->assertRedirect()
            ->assertSessionHas('sukses');
        $this->assertSame(Lowongan::STATUS_AKTIF, $lowongan->fresh()->status);

        $this->actingAs($pelamarTiga)
            ->post(route('lamaran.store', $lowongan->slug), ['cv' => $this->pdfFile()])
            ->assertRedirect(route('dashboard.applications'));
        $this->assertSame(Lamaran::STATUS_MENUNGGU, Lamaran::where('user_id', $pelamarTiga->id)->firstOrFail()->status);
    }

    public function test_pbi040_ac2_dokumen_dan_keputusan_pelamar_lama_tetap_dapat_dilihat_setelah_lowongan_ditutup(): void
    {
        Storage::fake('local');
        $pemilik = User::factory()->create();
        $pelamar = User::factory()->create();
        $orangLain = User::factory()->create();
        $lowongan = $this->lowongan($pemilik);
        $lamaran = $this->lamaran($pelamar, $lowongan, ['status' => Lamaran::STATUS_DIPROSES]);

        $this->actingAs($pemilik)->post(route('lamaran.terima', $lamaran))->assertRedirect();
        $this->assertSame(Lowongan::STATUS_DITUTUP, $lowongan->fresh()->status);

        $this->actingAs($pemilik)
            ->get(route('dashboard.candidates'))
            ->assertOk()
            ->assertSee($pelamar->name)
            ->assertSee($lowongan->judul)
            ->assertSee('Diterima')
            ->assertSee(route('lamaran.cv', $lamaran), false);
        $this->actingAs($pemilik)->get(route('lamaran.show', $lamaran))->assertOk()->assertSee('Diterima');
        $this->actingAs($pemilik)->get(route('lamaran.cv', $lamaran))->assertOk();

        $this->actingAs($pelamar)
            ->get(route('dashboard.applications'))
            ->assertOk()
            ->assertSee($lowongan->judul)
            ->assertSee('Diterima');
        $this->actingAs($pelamar)->get(route('lamaran.show', $lamaran))->assertOk()->assertSee('Diterima');
        $this->actingAs($pelamar)->get(route('lamaran.cv', $lamaran))->assertOk();

        $this->post(route('logout'))->assertRedirect();
        $this->get(route('lamaran.show', $lamaran))->assertRedirect(route('login'));
        $this->get(route('lamaran.cv', $lamaran))->assertRedirect(route('login'));
        $this->actingAs($orangLain)->get(route('lamaran.show', $lamaran))->assertForbidden();
        $this->actingAs($orangLain)->get(route('lamaran.cv', $lamaran))->assertForbidden();
        $this->actingAs($orangLain)->post(route('dashboard.posts.tutup', $lowongan))->assertForbidden();
    }

    public function test_cv_wajib_dan_berkas_non_pdf_ditolak_pada_request_langsung(): void
    {
        Storage::fake('local');
        $pemilik = User::factory()->create();
        $pelamar = User::factory()->create();
        $lowongan = $this->lowongan($pemilik);

        $this->actingAs($pelamar)
            ->from(route('lamaran.create', $lowongan->slug))
            ->post(route('lamaran.store', $lowongan->slug), ['pesan' => 'Tanpa CV'])
            ->assertRedirect(route('lamaran.create', $lowongan->slug))
            ->assertSessionHasErrors('cv');

        $this->actingAs($pelamar)
            ->from(route('lamaran.create', $lowongan->slug))
            ->post(route('lamaran.store', $lowongan->slug), [
                'cv' => UploadedFile::fake()->createWithContent('palsu.pdf', 'bukan-pdf'),
            ])
            ->assertRedirect(route('lamaran.create', $lowongan->slug))
            ->assertSessionHasErrors('cv');

        $this->assertDatabaseCount('lamarans', 0);
        $this->assertSame([], Storage::disk('local')->allFiles('cv'));
    }

    public function test_tampilan_empty_state_pesan_sukses_dan_pesan_error_status(): void
    {
        Storage::fake('local');
        $pemilik = User::factory()->create();
        $pelamar = User::factory()->create();

        $this->actingAs($pemilik)
            ->get(route('dashboard.candidates'))
            ->assertOk()
            ->assertSee('Belum ada pelamar masuk.');

        $lamaran = $this->lamaran($pelamar, $this->lowongan($pemilik));

        $this->actingAs($pemilik)
            ->post(route('lamaran.proses', $lamaran))
            ->assertRedirect();
        $this->actingAs($pemilik)
            ->get(route('dashboard.candidates'))
            ->assertOk()
            ->assertSee('Lamaran ditandai sedang diproses.');

        $this->actingAs($pemilik)
            ->from(route('dashboard.candidates'))
            ->post(route('lamaran.proses', $lamaran))
            ->assertRedirect(route('dashboard.candidates'))
            ->assertSessionHasErrors('status');
        $this->actingAs($pemilik)
            ->get(route('dashboard.candidates'))
            ->assertOk()
            ->assertSee('Status lamaran sudah diperbarui.');
    }
}
