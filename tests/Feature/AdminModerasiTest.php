<?php

namespace Tests\Feature;

use App\Models\Laporan;
use App\Models\Lamaran;
use App\Models\Lowongan;
use App\Models\ModerasiLog;
use App\Models\Pesanan;
use App\Models\ProfilJasa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdminModerasiTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    private function laporanSelesai(ProfilJasa|Lowongan $objek, User $pelapor): Laporan
    {
        return Laporan::factory()->create([
            'pelapor_id' => $pelapor->id,
            'objek_type' => $objek->getMorphClass(),
            'objek_id' => $objek->id,
            'status' => Laporan::STATUS_SELESAI,
        ]);
    }

    private function payloadModerasi(): array
    {
        return [
            'alasan' => 'Bukti menunjukkan pelanggaran ketentuan layanan.',
            'konfirmasi' => '1',
        ];
    }

    private function payloadPesan(User $penyedia): array
    {
        return [
            'penyedia_id' => $penyedia->id,
            'slug' => Str::slug($penyedia->name),
            'nama_pemesan' => 'Pemesan',
            'nomor_telepon' => '081234567890',
            'email_pemesan' => 'pemesan@example.com',
            'domisili_pemesan' => 'Sokaraja',
            'kategori' => $penyedia->profilJasa?->kategori ?? ['antar-jemput'],
            'titik_ambil' => 'Jl. Mawar No. 1',
            'titik_antar' => 'Jl. Melati No. 2',
            'tanggal_mulai' => now()->addDay()->toDateString(),
            'perkiraan_durasi' => '1-2 jam',
            'catatan_tambahan' => 'tolong bantu',
        ];
    }

    public function test_moderasi_hanya_bisa_setelah_laporan_selesai_dengan_konfirmasi_dan_alasan(): void
    {
        $admin = $this->admin();
        $pelapor = User::factory()->create();
        $profil = ProfilJasa::factory()->create();
        $menunggu = Laporan::factory()->create([
            'pelapor_id' => $pelapor->id,
            'objek_type' => $profil->getMorphClass(),
            'objek_id' => $profil->id,
            'status' => Laporan::STATUS_MENUNGGU,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.moderasi.nonaktifkan', $menunggu), $this->payloadModerasi())
            ->assertForbidden();

        $menunggu->update(['status' => Laporan::STATUS_SEDANG_DITINJAU]);
        $this->actingAs($admin)
            ->post(route('admin.moderasi.nonaktifkan', $menunggu), $this->payloadModerasi())
            ->assertForbidden();

        $menunggu->update(['status' => Laporan::STATUS_SELESAI]);
        $this->actingAs($admin)
            ->from(route('admin.report-detail', $menunggu))
            ->post(route('admin.moderasi.nonaktifkan', $menunggu), [
                'alasan' => 'pendek',
            ])->assertSessionHasErrors(['alasan', 'konfirmasi']);

        $this->assertFalse($profil->fresh()->dinonaktifkanOlehAdmin());
        $this->assertDatabaseCount('moderasi_logs', 0);
    }

    public function test_admin_menonaktifkan_profil_jasa_mencatat_audit_dan_menjaga_riwayat_pesanan(): void
    {
        $admin = $this->admin();
        $pemilik = User::factory()->create(['name' => 'Bima Saputra']);
        $pelanggan = User::factory()->create();
        $pelapor = User::factory()->create();
        $profil = ProfilJasa::factory()->create([
            'user_id' => $pemilik->id,
            'nama_profil' => 'Jasa Bima',
            'aktif' => true,
            'tersedia' => true,
        ]);
        $pesananLama = Pesanan::factory()->selesai()->create([
            'pelanggan_id' => $pelanggan->id,
            'penyedia_id' => $pemilik->id,
            'judul' => 'Pesanan Lama Bima',
        ]);
        $laporan = $this->laporanSelesai($profil, $pelapor);

        $this->actingAs($admin)
            ->post(route('admin.moderasi.nonaktifkan', $laporan), $this->payloadModerasi())
            ->assertRedirect();

        $this->assertTrue($profil->fresh()->dinonaktifkanOlehAdmin());
        $this->assertTrue($profil->fresh()->aktif, 'Status aktif milik pemilik tidak boleh ditimpa.');
        $this->assertDatabaseHas('moderasi_logs', [
            'objek_type' => 'profil_jasa',
            'objek_id' => $profil->id,
            'aksi' => ModerasiLog::AKSI_NONAKTIFKAN,
            'admin_id' => $admin->id,
            'laporan_id' => $laporan->id,
            'alasan' => $this->payloadModerasi()['alasan'],
        ]);

        // Hilang dari katalog, pencarian, detail publik, dan pemesanan backend.
        $this->get(route('services.index'))->assertOk()->assertDontSee('Jasa Bima');
        $this->get(route('services.index', ['keyword' => 'Jasa Bima']))->assertOk()->assertDontSee('Jasa Bima');
        $this->get(route('services.show', Str::slug($pemilik->name)))->assertNotFound();
        $this->actingAs($pelanggan)->get(route('pesanan.create', Str::slug($pemilik->name)))->assertNotFound();
        $this->actingAs($pelanggan)->post(route('pesanan.store'), $this->payloadPesan($pemilik))->assertNotFound();
        $this->assertDatabaseCount('pesanan', 1);
        $this->assertTrue($pesananLama->fresh()->exists);

        // Pemilik tidak bisa mengaktifkan kembali lewat edit profil.
        $this->actingAs($pemilik)
            ->from(route('dashboard.edit-profile'))
            ->put(route('dashboard.profile.update'), [
                'name' => $pemilik->name,
                'email' => $pemilik->email,
                'domisili' => 'Sokaraja',
                'jasa_aktif' => 1,
                'nama_profil' => 'Jasa Bima',
                'tarif' => 30000,
                'kategori' => ['temani'],
                'deskripsi' => 'Bantu temani',
                'tersedia' => 1,
            ])->assertSessionHasErrors('jasa_aktif');

        $this->assertTrue($profil->fresh()->dinonaktifkanOlehAdmin());
    }

    public function test_admin_menonaktifkan_lowongan_menghalangi_pelamaran_baru_dan_menyimpan_riwayat_lama(): void
    {
        Storage::fake('local');
        $admin = $this->admin();
        $pemilik = User::factory()->create();
        $pelamar = User::factory()->create();
        $pelapor = User::factory()->create();
        $lowongan = Lowongan::factory()->for($pemilik)->create([
            'judul' => 'Desainer Grafis Lepas',
            'status' => Lowongan::STATUS_AKTIF,
        ]);
        $lamaranLama = Lamaran::factory()->create([
            'user_id' => $pelamar->id,
            'lowongan_id' => $lowongan->id,
        ]);
        $laporan = $this->laporanSelesai($lowongan, $pelapor);

        $this->actingAs($admin)
            ->post(route('admin.moderasi.nonaktifkan', $laporan), $this->payloadModerasi())
            ->assertRedirect();

        $this->assertTrue($lowongan->fresh()->dinonaktifkanOlehAdmin());
        $this->assertSame(Lowongan::STATUS_AKTIF, $lowongan->fresh()->status);
        $this->assertDatabaseHas('moderasi_logs', [
            'objek_type' => 'lowongan',
            'objek_id' => $lowongan->id,
            'aksi' => ModerasiLog::AKSI_NONAKTIFKAN,
            'admin_id' => $admin->id,
        ]);

        $this->get(route('jobs.freelance'))->assertOk()->assertDontSee('Desainer Grafis Lepas');
        $this->get(route('jobs.show', $lowongan->slug))->assertNotFound();
        $this->actingAs($pelamar)->get(route('lamaran.create', $lowongan->slug))->assertNotFound();
        $this->actingAs($pelamar)->post(route('lamaran.store', $lowongan->slug), [
            'cv' => UploadedFile::fake()->createWithContent('cv.pdf', "%PDF-1.4\n%%EOF"),
            'pesan' => 'Saya tertarik.',
        ])->assertNotFound();

        $this->assertDatabaseCount('lamarans', 1);
        $this->assertTrue($lamaranLama->fresh()->exists);

        // Pemilik tidak bisa mengaktifkan kembali lewat toggle status.
        $this->actingAs($pemilik)
            ->post(route('dashboard.posts.toggle', $lowongan), ['status' => Lowongan::STATUS_AKTIF])
            ->assertSessionHasErrors('lowongan');

        $this->assertTrue($lowongan->fresh()->dinonaktifkanOlehAdmin());
    }

    public function test_admin_bisa_mengaktifkan_kembali_dengan_log_dan_user_biasa_ditolak(): void
    {
        $admin = $this->admin();
        $user = User::factory()->create();
        $pelapor = User::factory()->create();
        $profil = ProfilJasa::factory()->create(['nama_profil' => 'Jasa Pulih']);
        $laporan = $this->laporanSelesai($profil, $pelapor);

        $this->actingAs($user)
            ->post(route('admin.moderasi.nonaktifkan', $laporan), $this->payloadModerasi())
            ->assertForbidden();
        $this->actingAs($user)
            ->post(route('admin.moderasi.aktifkan-kembali', ['jenis' => 'profil-jasa', 'id' => $profil->id]), $this->payloadModerasi())
            ->assertForbidden();

        $this->actingAs($admin)
            ->post(route('admin.moderasi.nonaktifkan', $laporan), $this->payloadModerasi())
            ->assertRedirect();
        $this->actingAs($admin)
            ->get(route('admin.content'))
            ->assertOk()
            ->assertSee('Jasa Pulih')
            ->assertSee($this->payloadModerasi()['alasan']);

        $this->actingAs($admin)
            ->post(route('admin.moderasi.aktifkan-kembali', ['jenis' => 'profil-jasa', 'id' => $profil->id]), [
                'alasan' => 'Banding diterima setelah verifikasi ulang.',
                'konfirmasi' => '1',
            ])->assertRedirect();

        $this->assertFalse($profil->fresh()->dinonaktifkanOlehAdmin());
        $this->assertDatabaseHas('moderasi_logs', [
            'objek_type' => 'profil_jasa',
            'objek_id' => $profil->id,
            'aksi' => ModerasiLog::AKSI_AKTIFKAN_KEMBALI,
            'admin_id' => $admin->id,
        ]);
        $this->get(route('services.index'))->assertOk()->assertSee('Jasa Pulih');
    }
}
