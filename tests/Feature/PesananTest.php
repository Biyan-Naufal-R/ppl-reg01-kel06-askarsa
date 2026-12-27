<?php

namespace Tests\Feature;

use App\Models\Pesanan;
use App\Models\ProfilJasa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PesananTest extends TestCase
{
    use RefreshDatabase;

    private function payloadPesan(User $penyedia, array $override = []): array
    {
        $slug = \Illuminate\Support\Str::slug($penyedia->name);
        return array_merge([
            'penyedia_id' => $penyedia->id,
            'slug' => $slug,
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
        ], $override);
    }

    public function test_riwayat_lama_redirect_ke_pesanan_jasa_riwayat(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('pesanan.riwayat'))
            ->assertRedirect(route('dashboard.pesanan.riwayat'));
    }

    public function test_pbi_020_riwayat_pemesan_hanya_selesai_dan_ditolak(): void
    {
        $user = User::factory()->create();

        Pesanan::factory()->selesai()->create(['pelanggan_id' => $user->id, 'judul' => 'Servis AC']);
        Pesanan::factory()->ditolak()->create(['pelanggan_id' => $user->id, 'judul' => 'Cat Dinding']);
        Pesanan::factory()->dibatalkan()->create(['pelanggan_id' => $user->id, 'judul' => 'Pesanan Batal']);
        Pesanan::factory()->diproses()->create(['pelanggan_id' => $user->id, 'judul' => 'Masih Jalan']);
        Pesanan::factory()->selesai()->create(['penyedia_id' => $user->id, 'judul' => 'Sebagai Penyedia']);
        Pesanan::factory()->selesai()->create(['judul' => 'Milik Orang Lain']);

        $this->actingAs($user)
            ->get(route('dashboard.pesanan.riwayat'))
            ->assertOk()
            ->assertSee('Servis AC')
            ->assertSee('Cat Dinding')
            ->assertSee('Ditolak')
            ->assertDontSee('Pesanan Batal')
            ->assertDontSee('Masih Jalan')
            ->assertDontSee('Sebagai Penyedia')
            ->assertDontSee('Milik Orang Lain');
    }

    public function test_pbi_020_riwayat_penyedia_hanya_selesai_dan_ditolak(): void
    {
        $penyedia = User::factory()->create();

        Pesanan::factory()->selesai()->create(['penyedia_id' => $penyedia->id, 'judul' => 'Selesai Penyedia']);
        Pesanan::factory()->ditolak()->create(['penyedia_id' => $penyedia->id, 'judul' => 'Ditolak Penyedia']);
        Pesanan::factory()->dibatalkan()->create(['penyedia_id' => $penyedia->id, 'judul' => 'Batal Penyedia']);
        Pesanan::factory()->diproses()->create(['penyedia_id' => $penyedia->id, 'judul' => 'Proses Penyedia']);
        Pesanan::factory()->selesai()->create(['judul' => 'Milik Penyedia Lain']);

        $this->actingAs($penyedia)
            ->get(route('dashboard.permintaan.riwayat'))
            ->assertOk()
            ->assertSee('Selesai Penyedia')
            ->assertSee('Ditolak Penyedia')
            ->assertSee('Ditolak')
            ->assertDontSee('Batal Penyedia')
            ->assertDontSee('Proses Penyedia')
            ->assertDontSee('Milik Penyedia Lain');
    }

    public function test_penyedia_bisa_menyelesaikan_pesanan_diproses(): void
    {
        $pesanan = Pesanan::factory()->diproses()->create();

        $this->actingAs($pesanan->penyedia)
            ->post(route('pesanan.selesaikan', $pesanan), ['catatan_penyelesaian' => 'Sudah beres'])
            ->assertRedirect(route('dashboard.permintaan.riwayat'));

        $pesanan->refresh();
        $this->assertSame(Pesanan::STATUS_SELESAI, $pesanan->status);
        $this->assertSame('Sudah beres', $pesanan->catatan_penyelesaian);
        $this->assertNotNull($pesanan->selesai_pada);
    }

    public function test_pelanggan_tidak_bisa_menyelesaikan_pesanan(): void
    {
        $pesanan = Pesanan::factory()->diproses()->create();

        $this->actingAs($pesanan->pelanggan)
            ->post(route('pesanan.selesaikan', $pesanan))
            ->assertForbidden();

        $this->assertSame(Pesanan::STATUS_DIPROSES, $pesanan->fresh()->status);
    }

    public function test_pesanan_yang_belum_diproses_tidak_bisa_diselesaikan(): void
    {
        $pesanan = Pesanan::factory()->create(); // status menunggu

        $this->actingAs($pesanan->penyedia)
            ->post(route('pesanan.selesaikan', $pesanan))
            ->assertSessionHasErrors('status');

        $this->assertSame(Pesanan::STATUS_MENUNGGU, $pesanan->fresh()->status);
    }

    public function test_user_lain_tidak_bisa_melihat_detail_pesanan(): void
    {
        $pesanan = Pesanan::factory()->selesai()->create();
        $orangLain = User::factory()->create();

        $this->actingAs($orangLain)
            ->get(route('pesanan.show', $pesanan))
            ->assertForbidden();
    }

    public function test_pelanggan_bisa_melihat_detail_pesanannya(): void
    {
        $pesanan = Pesanan::factory()->selesai()->create(['judul' => 'Servis AC']);

        $this->actingAs($pesanan->pelanggan)
            ->get(route('pesanan.show', $pesanan))
            ->assertOk()
            ->assertSee('Servis AC');
    }

    public function test_pbi_017_detail_pesanan_hanya_untuk_pihak_terkait(): void
    {
        $pesanan = Pesanan::factory()->selesai()->create(['judul' => 'Pesanan Privat']);

        $this->actingAs($pesanan->pelanggan)
            ->get(route('pesanan.show', $pesanan))
            ->assertOk()
            ->assertSee('Pesanan Privat');

        $this->actingAs($pesanan->penyedia)
            ->get(route('pesanan.show', $pesanan))
            ->assertOk()
            ->assertSee('Pesanan Privat');

        $this->actingAs(User::factory()->create())
            ->get(route('pesanan.show', $pesanan))
            ->assertForbidden();
    }

    public function test_user_dengan_jasa_aktif_tidak_bisa_memesan_jasa_orang_lain(): void
    {
        $pemesan = User::factory()->create();
        ProfilJasa::factory()->create(['user_id' => $pemesan->id]);

        $penyedia = User::factory()->create(['name' => 'Bima Saputra']);
        ProfilJasa::factory()->create(['user_id' => $penyedia->id, 'tarif' => 50000]);

        $this->actingAs($pemesan)
            ->from(route('services.show', 'bima-saputra'))
            ->post(route('pesanan.store'), $this->payloadPesan($penyedia))
            ->assertRedirect(route('services.show', 'bima-saputra'))
            ->assertSessionHasErrors('jasa');

        $this->assertDatabaseCount('pesanan', 0);
    }

    public function test_user_bisa_memesan_setelah_jasanya_dinonaktifkan(): void
    {
        $pemesan = User::factory()->create();
        ProfilJasa::factory()->nonaktif()->create(['user_id' => $pemesan->id]);

        $penyedia = User::factory()->create(['name' => 'Bima Saputra']);
        ProfilJasa::factory()->create([
            'user_id' => $penyedia->id,
            'nama_profil' => 'Jasa Bima',
            'tarif' => 50000,
            'kategori' => ['antar-jemput', 'titip-beli'],
        ]);

        $this->actingAs($pemesan)
            ->post(route('pesanan.store'), $this->payloadPesan($penyedia, [
                'catatan_tambahan' => 'Tolong antar dokumen',
            ]))
            ->assertRedirect(route('pesanan.show', Pesanan::first()));

        $pesanan = Pesanan::first();
        $this->assertSame($pemesan->id, $pesanan->pelanggan_id);
        $this->assertSame($penyedia->id, $pesanan->penyedia_id);
        $this->assertSame('Pesan jasa: Jasa Bima', $pesanan->judul);
        $this->assertSame(50000, $pesanan->harga);
        $this->assertSame(Pesanan::STATUS_MENUNGGU, $pesanan->status);
        $this->assertSame('081234567890', $pesanan->nomor_telepon);
        $this->assertSame(['antar-jemput', 'titip-beli'], $pesanan->jenis_bantuan);
        $this->assertSame('Tolong antar dokumen', $pesanan->catatan_tambahan);
        $this->assertSame('Jl. Mawar No. 1', $pesanan->titik_ambil);
        $this->assertSame('Jl. Melati No. 2', $pesanan->titik_antar);
    }

    public function test_tidak_bisa_memesan_jasa_milik_sendiri(): void
    {
        $user = User::factory()->create();
        ProfilJasa::factory()->create(['user_id' => $user->id]);

        $this->actingAs($user)
            ->post(route('pesanan.store'), $this->payloadPesan($user))
            ->assertSessionHasErrors('jasa');

        $this->assertDatabaseCount('pesanan', 0);
    }

    public function test_tidak_bisa_memesan_penyedia_yang_profil_jasanya_nonaktif(): void
    {
        $penyedia = User::factory()->create(['name' => 'Bima Saputra']);
        ProfilJasa::factory()->nonaktif()->create(['user_id' => $penyedia->id]);

        $this->actingAs(User::factory()->create())
            ->post(route('pesanan.store'), $this->payloadPesan($penyedia))
            ->assertNotFound();

        $this->assertDatabaseCount('pesanan', 0);
    }

    public function test_tidak_bisa_memesan_penyedia_yang_tidak_tersedia(): void
    {
        $penyedia = User::factory()->create(['name' => 'Bima Saputra']);
        ProfilJasa::factory()->tidakTersedia()->create(['user_id' => $penyedia->id]);

        $this->actingAs(User::factory()->create())
            ->post(route('pesanan.store'), $this->payloadPesan($penyedia))
            ->assertNotFound();

        $this->assertDatabaseCount('pesanan', 0);
    }

    public function test_form_pesan_jasa_bisa_dibuka_dengan_pilihan_jenis_bantuan_dari_kategori_penyedia(): void
    {
        $penyedia = User::factory()->create(['name' => 'Bima Saputra']);
        ProfilJasa::factory()->create(['user_id' => $penyedia->id, 'kategori' => ['antar-jemput', 'titip-beli']]);

        $pemesan = User::factory()->create(['name' => 'Pemesan', 'email' => 'pemesan@example.com', 'domisili' => 'Sokaraja']);

        $this->actingAs($pemesan)
            ->get(route('pesanan.create', 'bima-saputra'))
            ->assertOk()
            ->assertSee('Nomor Telepon')
            ->assertSee('Jenis Bantuan')
            ->assertSee('name="kategori[]"', false)
            ->assertSee('value="antar-jemput"', false)
            ->assertSee('value="titip-beli"', false)
            ->assertDontSee('value="perbaikan"', false)
            ->assertDontSee('Otomatis dari profil jasa penyedia.')
            ->assertSee('value="Pemesan"', false)
            ->assertSee('value="pemesan@example.com"', false);
    }

    public function test_jenis_bantuan_hanya_mengikuti_pilihan_pemesan_bukan_input_bebas(): void
    {
        $penyedia = User::factory()->create(['name' => 'Bima Saputra']);
        ProfilJasa::factory()->create(['user_id' => $penyedia->id, 'kategori' => ['temani']]);
        $pemesan = User::factory()->create();

        $this->actingAs($pemesan)
            ->post(route('pesanan.store'), $this->payloadPesan($penyedia, [
                'jenis_bantuan' => ['perbaikan'],
            ]))
            ->assertRedirect();

        $pesanan = Pesanan::first();
        $this->assertSame(['temani'], $pesanan->jenis_bantuan);
        $this->assertNull($pesanan->titik_antar, 'Temani sudah 1 titik sehingga titik antar dikosongkan.');
    }

    public function test_nomor_telepon_wajib_dan_format_divalidasi(): void
    {
        $penyedia = User::factory()->create(['name' => 'Bima Saputra']);
        ProfilJasa::factory()->create(['user_id' => $penyedia->id]);
        $pemesan = User::factory()->create();

        $this->actingAs($pemesan)
            ->post(route('pesanan.store'), $this->payloadPesan($penyedia, ['nomor_telepon' => 'abc']))
            ->assertSessionHasErrors('nomor_telepon');

        $this->assertDatabaseCount('pesanan', 0);
    }

    #[DataProvider('kategoriDuaTitik')]
    public function test_titik_antar_wajib_untuk_kategori_dua_titik(string $kategori): void
    {
        $penyedia = User::factory()->create(['name' => 'Bima Saputra']);
        ProfilJasa::factory()->create(['user_id' => $penyedia->id, 'kategori' => [$kategori]]);
        $pemesan = User::factory()->create();

        $this->actingAs($pemesan)
            ->post(route('pesanan.store'), $this->payloadPesan($penyedia, [
                'kategori' => [$kategori],
                'titik_antar' => '',
            ]))
            ->assertSessionHasErrors('titik_antar');

        $this->assertDatabaseCount('pesanan', 0);
    }

    public static function kategoriDuaTitik(): array
    {
        return [
            'Antar Jemput' => ['antar-jemput'],
            'Titip Beli' => ['titip-beli'],
            'Antar Barang' => ['antar-barang'],
        ];
    }

    #[DataProvider('kategoriSatuTitik')]
    public function test_titik_antar_dikosongkan_untuk_kategori_satu_titik(string $kategori): void
    {
        $penyedia = User::factory()->create(['name' => 'Bima Saputra']);
        ProfilJasa::factory()->create(['user_id' => $penyedia->id, 'kategori' => [$kategori]]);
        $pemesan = User::factory()->create();

        $this->actingAs($pemesan)
            ->post(route('pesanan.store'), $this->payloadPesan($penyedia, [
                'kategori' => [$kategori],
                'titik_antar' => 'Jl. Melati No. 2',
            ]))
            ->assertRedirect();

        $pesanan = Pesanan::first();
        $this->assertSame([$kategori], $pesanan->jenis_bantuan);
        $this->assertNull($pesanan->titik_antar);
        $this->assertSame('Jl. Mawar No. 1', $pesanan->titik_ambil);
    }

    public static function kategoriSatuTitik(): array
    {
        return [
            'Temani' => ['temani'],
            'Bantuan Rumah' => ['bantuan-rumah'],
            'Perbaikan' => ['perbaikan'],
        ];
    }

    public function test_terima_pesanan_membuat_diproses_dan_profil_tidak_tersedia(): void
    {
        $pesanan = Pesanan::factory()->create(['status' => Pesanan::STATUS_MENUNGGU]);
        ProfilJasa::factory()->create(['user_id' => $pesanan->penyedia_id, 'tersedia' => true]);

        $this->actingAs($pesanan->penyedia)
            ->post(route('pesanan.terima', $pesanan))
            ->assertRedirect();

        $this->assertSame(Pesanan::STATUS_DIPROSES, $pesanan->fresh()->status);
        $this->assertFalse($pesanan->penyedia->fresh()->profilJasa->tersedia);
        $this->assertTrue($pesanan->penyedia->fresh()->profilJasa->ditahan_pesanan);
        $this->assertNotNull($pesanan->fresh()->direspon_pada);
        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $pesanan->pelanggan_id,
            'notifiable_type' => \App\Models\User::class,
        ]);
    }

    public function test_pbi_019_ketersediaan_pulih_jika_ditahan_pesanan(): void
    {
        $pesanan = Pesanan::factory()->diproses()->create();
        ProfilJasa::factory()->ditahanPesanan()->create([
            'user_id' => $pesanan->penyedia_id,
        ]);

        $this->actingAs($pesanan->penyedia)
            ->post(route('pesanan.selesaikan', $pesanan), ['catatan_penyelesaian' => 'done'])
            ->assertRedirect(route('dashboard.permintaan.riwayat'));

        $profil = $pesanan->penyedia->fresh()->profilJasa;
        $this->assertSame(Pesanan::STATUS_SELESAI, $pesanan->fresh()->status);
        $this->assertTrue($profil->tersedia);
        $this->assertFalse($profil->ditahan_pesanan);
    }

    public function test_pbi_019_ketersediaan_tidak_pulih_jika_profil_nonaktif(): void
    {
        $pesanan = Pesanan::factory()->diproses()->create();
        ProfilJasa::factory()->nonaktif()->ditahanPesanan()->create([
            'user_id' => $pesanan->penyedia_id,
        ]);

        $this->actingAs($pesanan->penyedia)
            ->post(route('pesanan.selesaikan', $pesanan), ['catatan_penyelesaian' => 'done'])
            ->assertRedirect(route('dashboard.permintaan.riwayat'));

        $this->assertSame(Pesanan::STATUS_SELESAI, $pesanan->fresh()->status);
        $this->assertFalse($pesanan->penyedia->fresh()->profilJasa->tersedia);
    }

    public function test_pbi_019_ketersediaan_tidak_pulih_jika_dimatikan_manual(): void
    {
        $pesanan = Pesanan::factory()->diproses()->create();
        $penyedia = $pesanan->penyedia;

        ProfilJasa::factory()->create([
            'user_id' => $penyedia->id,
            'tersedia' => true,
        ]);

        $this->actingAs($penyedia)
            ->put(route('dashboard.profile.update'), [
                'name' => $penyedia->name,
                'email' => $penyedia->email,
                'domisili' => 'Sokaraja',
                'jasa_aktif' => 1,
                'nama_profil' => 'Jasa Manual',
                'tarif' => 30000,
                'kategori' => ['temani'],
                'tersedia' => 0,
            ])
            ->assertRedirect(route('dashboard.profile'));

        $profil = $penyedia->fresh()->profilJasa;
        $this->assertFalse($profil->tersedia);
        $this->assertFalse($profil->ditahan_pesanan);

        $this->actingAs($penyedia)
            ->post(route('pesanan.selesaikan', $pesanan), ['catatan_penyelesaian' => 'done'])
            ->assertRedirect(route('dashboard.permintaan.riwayat'));

        $this->assertSame(Pesanan::STATUS_SELESAI, $pesanan->fresh()->status);
        $this->assertFalse($penyedia->fresh()->profilJasa->tersedia);
    }

    public function test_pbi_019_simpan_profil_tanpa_ubah_ketersediaan_tetap_ditahan_pesanan(): void
    {
        $pesanan = Pesanan::factory()->diproses()->create();
        $penyedia = $pesanan->penyedia;

        ProfilJasa::factory()->ditahanPesanan()->create([
            'user_id' => $penyedia->id,
            'nama_profil' => 'Jasa Sedang Diproses',
        ]);

        $this->actingAs($penyedia)
            ->put(route('dashboard.profile.update'), [
                'name' => $penyedia->name,
                'email' => $penyedia->email,
                'domisili' => 'Sokaraja',
                'jasa_aktif' => 1,
                'nama_profil' => 'Jasa Sedang Diproses',
                'tarif' => 30000,
                'kategori' => ['temani'],
                'tersedia' => 0,
            ])
            ->assertRedirect(route('dashboard.profile'));

        $profil = $penyedia->fresh()->profilJasa;
        $this->assertFalse($profil->tersedia);
        $this->assertTrue($profil->ditahan_pesanan);

        $this->actingAs($penyedia)
            ->post(route('pesanan.selesaikan', $pesanan), ['catatan_penyelesaian' => 'done'])
            ->assertRedirect(route('dashboard.permintaan.riwayat'));

        $profil = $penyedia->fresh()->profilJasa;
        $this->assertSame(Pesanan::STATUS_SELESAI, $pesanan->fresh()->status);
        $this->assertTrue($profil->tersedia);
        $this->assertFalse($profil->ditahan_pesanan);
    }

    public function test_pbi_019_mengubah_ketersediaan_saat_ditahan_pesanan_dianggap_pengaturan_manual(): void
    {
        $pesanan = Pesanan::factory()->diproses()->create();
        $penyedia = $pesanan->penyedia;

        ProfilJasa::factory()->ditahanPesanan()->create([
            'user_id' => $penyedia->id,
        ]);

        $this->actingAs($penyedia)
            ->put(route('dashboard.profile.update'), [
                'name' => $penyedia->name,
                'email' => $penyedia->email,
                'domisili' => 'Sokaraja',
                'jasa_aktif' => 1,
                'nama_profil' => 'Jasa Tersedia Manual',
                'tarif' => 30000,
                'kategori' => ['temani'],
                'tersedia' => 1,
            ])
            ->assertRedirect(route('dashboard.profile'));

        $profil = $penyedia->fresh()->profilJasa;
        $this->assertTrue($profil->tersedia);
        $this->assertFalse($profil->ditahan_pesanan);
    }

    public function test_pbi_019_pihak_ketiga_tidak_bisa_menyelesaikan_pesanan(): void
    {
        $pesanan = Pesanan::factory()->diproses()->create();

        $this->actingAs(User::factory()->create())
            ->post(route('pesanan.selesaikan', $pesanan))
            ->assertForbidden();

        $this->assertSame(Pesanan::STATUS_DIPROSES, $pesanan->fresh()->status);
    }

    public function test_pelanggan_bisa_batalkan_hanya_saat_menunggu(): void
    {
        $pesanan = Pesanan::factory()->create(['status' => Pesanan::STATUS_MENUNGGU]);
        $this->actingAs($pesanan->pelanggan)
            ->post(route('pesanan.batalkan', $pesanan))
            ->assertRedirect();
        $this->assertSame(Pesanan::STATUS_DIBATALKAN, $pesanan->fresh()->status);

        $diproses = Pesanan::factory()->diproses()->create();
        $this->actingAs($diproses->pelanggan)
            ->post(route('pesanan.batalkan', $diproses))
            ->assertSessionHasErrors('status');
        $this->assertSame(Pesanan::STATUS_DIPROSES, $diproses->fresh()->status);
    }

    public function test_penyedia_bisa_tolak_dan_tidak_bisa_batalkan(): void
    {
        $pesanan = Pesanan::factory()->create(['status' => Pesanan::STATUS_MENUNGGU]);
        $this->actingAs($pesanan->penyedia)
            ->post(route('pesanan.tolak', $pesanan), [
                'alasan' => 'Jadwal yang diminta tidak tersedia.',
            ])
            ->assertRedirect();
        $this->assertSame(Pesanan::STATUS_DITOLAK, $pesanan->fresh()->status);
        $this->assertSame('Jadwal yang diminta tidak tersedia.', $pesanan->fresh()->alasan_penolakan);
        $this->assertNotNull($pesanan->fresh()->direspon_pada);
        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $pesanan->pelanggan_id,
            'notifiable_type' => \App\Models\User::class,
        ]);

        $lain = Pesanan::factory()->create(['status' => Pesanan::STATUS_MENUNGGU]);
        $this->actingAs($lain->penyedia)
            ->post(route('pesanan.batalkan', $lain))
            ->assertForbidden();
    }

    public function test_detail_jasa_menampilkan_form_pesan_hanya_untuk_pelanggan_yang_boleh(): void
    {
        $penyedia = User::factory()->create([
            'name' => 'Bima Saputra',
            'email' => 'bima.saputra@askarsa.test',
        ]);
        ProfilJasa::factory()->create(['user_id' => $penyedia->id]);

        $pelanggan = User::factory()->create();
        $this->actingAs($pelanggan)
            ->get(route('services.show', 'bima-saputra'))
            ->assertOk()
            ->assertSee(route('pesanan.create', 'bima-saputra'), false)
            ->assertSee('Pesan Jasa');

        $pemilikJasa = User::factory()->create();
        ProfilJasa::factory()->create(['user_id' => $pemilikJasa->id]);
        $this->actingAs($pemilikJasa)
            ->get(route('services.show', 'bima-saputra'))
            ->assertOk()
            ->assertSee('Untuk memesan jasa orang lain, nonaktifkan terlebih dahulu profil jasa Anda melalui halaman Edit Profil / Akun.')
            ->assertDontSee(route('pesanan.create', 'bima-saputra'), false);

        $this->actingAs($penyedia)
            ->get(route('services.show', 'bima-saputra'))
            ->assertOk()
            ->assertSee('Ini jasa milik Anda sendiri.')
            ->assertDontSee('name="penyedia_id"', false);
    }

    public function test_form_pesan_jasa_tidak_bisa_dibuka_pada_penyedia_yang_tidak_tersedia(): void
    {
        $penyedia = User::factory()->create(['name' => 'Bima Saputra']);
        ProfilJasa::factory()->tidakTersedia()->create(['user_id' => $penyedia->id]);

        $this->actingAs(User::factory()->create())
            ->get(route('pesanan.create', 'bima-saputra'))
            ->assertNotFound();
    }

    public function test_tolak_wajib_menyertakan_alasan(): void
    {
        $pesanan = Pesanan::factory()->create(['status' => Pesanan::STATUS_MENUNGGU]);

        $this->actingAs($pesanan->penyedia)
            ->from(route('pesanan.show', $pesanan))
            ->post(route('pesanan.tolak', $pesanan), ['alasan' => ''])
            ->assertRedirect(route('pesanan.show', $pesanan))
            ->assertSessionHasErrors('alasan');

        $this->assertSame(Pesanan::STATUS_MENUNGGU, $pesanan->fresh()->status);
    }

    public function test_dashboard_penyedia_menampilkan_error_alasan_penolakan(): void
    {
        $pesanan = Pesanan::factory()->create(['status' => Pesanan::STATUS_MENUNGGU]);

        $this->actingAs($pesanan->penyedia)
            ->from(route('dashboard.permintaan.proses'))
            ->post(route('pesanan.tolak', $pesanan), ['alasan' => 'pendek'])
            ->assertRedirect(route('dashboard.permintaan.proses'));

        $this->get(route('dashboard.permintaan.proses'))
            ->assertOk()
            ->assertSee('Alasan penolakan minimal 10 karakter.');

        $this->assertSame(Pesanan::STATUS_MENUNGGU, $pesanan->fresh()->status);
    }

    public function test_penyedia_tidak_bisa_menerima_pesanan_ketika_sudah_ada_yang_diproses(): void
    {
        $penyedia = User::factory()->create();
        ProfilJasa::factory()->create(['user_id' => $penyedia->id, 'tersedia' => true]);

        Pesanan::factory()->diproses()->create(['penyedia_id' => $penyedia->id]);
        $menunggu = Pesanan::factory()->create([
            'penyedia_id' => $penyedia->id,
            'status' => Pesanan::STATUS_MENUNGGU,
        ]);

        $this->actingAs($penyedia)
            ->post(route('pesanan.terima', $menunggu))
            ->assertSessionHasErrors('status');

        $this->assertSame(Pesanan::STATUS_MENUNGGU, $menunggu->fresh()->status);
        $this->assertTrue($penyedia->fresh()->profilJasa->tersedia);
    }

    public function test_penyedia_tanpa_profil_aktif_tidak_bisa_menerima(): void
    {
        $pesanan = Pesanan::factory()->create(['status' => Pesanan::STATUS_MENUNGGU]);

        $this->actingAs($pesanan->penyedia)
            ->post(route('pesanan.terima', $pesanan))
            ->assertSessionHasErrors('jasa');

        $this->assertSame(Pesanan::STATUS_MENUNGGU, $pesanan->fresh()->status);
    }

    public function test_pihak_ketiga_tidak_bisa_menerima_atau_menolak(): void
    {
        $menunggu = Pesanan::factory()->create(['status' => Pesanan::STATUS_MENUNGGU]);
        $orangLain = User::factory()->create();

        $this->actingAs($orangLain)
            ->post(route('pesanan.terima', $menunggu))
            ->assertForbidden();

        $this->actingAs($orangLain)
            ->post(route('pesanan.tolak', $menunggu), ['alasan' => 'Alasan yang cukup panjang.'])
            ->assertForbidden();

        $this->assertSame(Pesanan::STATUS_MENUNGGU, $menunggu->fresh()->status);
    }

    public function test_pbi_018_pemesan_dan_pihak_ketiga_tidak_bisa_menerima_atau_menolak(): void
    {
        $menunggu = Pesanan::factory()->create(['status' => Pesanan::STATUS_MENUNGGU]);
        $orangLain = User::factory()->create();

        foreach ([$menunggu->pelanggan, $orangLain] as $bukanPenyedia) {
            $this->actingAs($bukanPenyedia)
                ->post(route('pesanan.terima', $menunggu))
                ->assertForbidden();

            $this->actingAs($bukanPenyedia)
                ->post(route('pesanan.tolak', $menunggu), ['alasan' => 'Alasan yang cukup panjang.'])
                ->assertForbidden();
        }

        $this->assertSame(Pesanan::STATUS_MENUNGGU, $menunggu->fresh()->status);
    }

    public function test_pihak_ketiga_tidak_bisa_menolak_walaupun_alasan_tidak_valid(): void
    {
        $menunggu = Pesanan::factory()->create(['status' => Pesanan::STATUS_MENUNGGU]);

        // Otorisasi FormRequest berjalan sebelum validasi: harus 403, bukan 422.
        $this->actingAs(User::factory()->create())
            ->post(route('pesanan.tolak', $menunggu), ['alasan' => ''])
            ->assertForbidden();

        $this->assertSame(Pesanan::STATUS_MENUNGGU, $menunggu->fresh()->status);
    }

    public function test_detail_menampilkan_alasan_penolakan(): void
    {
        $pesanan = Pesanan::factory()->ditolak()->create([
            'judul' => 'Servis AC',
            'alasan_penolakan' => 'Teknisi sedang tidak tersedia.',
        ]);

        $this->actingAs($pesanan->pelanggan)
            ->get(route('pesanan.show', $pesanan))
            ->assertOk()
            ->assertSee('Ditolak')
            ->assertSee('Teknisi sedang tidak tersedia.');
    }

    public function test_pesanan_ditolak_masuk_riwayat_kedua_pihak(): void
    {
        $pesanan = Pesanan::factory()->ditolak()->create(['judul' => 'Cat Dinding']);

        $this->actingAs($pesanan->pelanggan)
            ->get(route('dashboard.pesanan.riwayat'))
            ->assertOk()
            ->assertSee('Cat Dinding')
            ->assertSee('Ditolak');

        $this->actingAs($pesanan->penyedia)
            ->get(route('dashboard.permintaan.riwayat'))
            ->assertOk()
            ->assertSee('Cat Dinding')
            ->assertSee('Ditolak');
    }

    public function test_pesanan_ditolak_tidak_bisa_diterima_ulang(): void
    {
        $pesanan = Pesanan::factory()->ditolak()->create();

        $this->actingAs($pesanan->penyedia)
            ->post(route('pesanan.terima', $pesanan))
            ->assertSessionHasErrors('status');

        $this->assertSame(Pesanan::STATUS_DITOLAK, $pesanan->fresh()->status);
    }

    public function test_membuka_detail_menandai_notifikasi_terkait_sudah_dibaca(): void
    {
        $pesanan = Pesanan::factory()->create(['status' => Pesanan::STATUS_MENUNGGU]);
        ProfilJasa::factory()->create(['user_id' => $pesanan->penyedia_id, 'tersedia' => true]);

        $this->actingAs($pesanan->penyedia)
            ->post(route('pesanan.terima', $pesanan));

        $pelanggan = $pesanan->pelanggan;
        $this->assertSame(1, $pelanggan->unreadNotifications()->count());

        $this->actingAs($pelanggan)
            ->get(route('pesanan.show', $pesanan))
            ->assertOk();

        $this->assertSame(0, $pelanggan->fresh()->unreadNotifications()->count());
    }

    public function test_form_pill_hanya_menampilkan_kategori_penyedia_dan_kategori_tunggal_langsung_terpilih(): void
    {
        $penyedia = User::factory()->create(['name' => 'Bima Saputra']);
        ProfilJasa::factory()->create(['user_id' => $penyedia->id, 'kategori' => ['antar-jemput', 'temani']]);
        $pemesan = User::factory()->create();

        $this->actingAs($pemesan)
            ->get(route('pesanan.create', 'bima-saputra'))
            ->assertOk()
            ->assertSee('value="antar-jemput"', false)
            ->assertSee('value="temani"', false)
            ->assertDontSee('value="perbaikan"', false)
            ->assertDontSee('value="bantuan-rumah"', false)
            ->assertDontSee('data-dua-titik="1" checked', false)
            ->assertDontSee('data-dua-titik="0" checked', false);

        $tunggal = User::factory()->create(['name' => 'Tunggal Jasa']);
        ProfilJasa::factory()->create(['user_id' => $tunggal->id, 'kategori' => ['bantuan-rumah']]);

        $this->actingAs($pemesan)
            ->get(route('pesanan.create', 'tunggal-jasa'))
            ->assertOk()
            ->assertSee('value="bantuan-rumah" data-dua-titik="0" checked', false)
            ->assertSee('Alamat Layanan')
            ->assertSee('id="titik-antar-wrap" class="hidden"', false)
            ->assertDontSee('name="titik_antar" rows="3" placeholder="Tuliskan titik antar/tujuan" required', false);
    }

    public function test_jenis_bantuan_wajib_minimal_satu(): void
    {
        $penyedia = User::factory()->create(['name' => 'Bima Saputra']);
        ProfilJasa::factory()->create(['user_id' => $penyedia->id, 'kategori' => ['antar-jemput', 'temani']]);

        $this->actingAs(User::factory()->create())
            ->post(route('pesanan.store'), $this->payloadPesan($penyedia, ['kategori' => []]))
            ->assertSessionHasErrors('kategori');

        $this->assertDatabaseCount('pesanan', 0);
    }

    public function test_kategori_yang_tidak_dimiliki_penyedia_ditolak(): void
    {
        $penyedia = User::factory()->create(['name' => 'Bima Saputra']);
        ProfilJasa::factory()->create(['user_id' => $penyedia->id, 'kategori' => ['antar-jemput']]);
        $pemesan = User::factory()->create();

        $this->actingAs($pemesan)
            ->post(route('pesanan.store'), $this->payloadPesan($penyedia, ['kategori' => ['perbaikan']]))
            ->assertSessionHasErrors('kategori.*');

        $this->actingAs($pemesan)
            ->post(route('pesanan.store'), $this->payloadPesan($penyedia, ['kategori' => ['antar-jemput', 'perbaikan']]))
            ->assertSessionHasErrors('kategori.*');

        $this->assertDatabaseCount('pesanan', 0);
    }

    public function test_pesanan_menyimpan_pilihan_pemesan_dan_menampilkannya_di_detail_serta_riwayat(): void
    {
        $penyedia = User::factory()->create(['name' => 'Bima Saputra']);
        ProfilJasa::factory()->create([
            'user_id' => $penyedia->id,
            'kategori' => ['antar-jemput', 'titip-beli', 'temani', 'perbaikan'],
        ]);
        $pemesan = User::factory()->create();

        $this->actingAs($pemesan)
            ->post(route('pesanan.store'), $this->payloadPesan($penyedia, [
                'kategori' => ['titip-beli', 'temani', 'titip-beli'],
                'titik_ambil' => 'Jl. Mawar No. 1',
                'titik_antar' => 'Jl. Melati No. 2',
            ]))
            ->assertRedirect();

        $pesanan = Pesanan::first();
        $this->assertSame(['titip-beli', 'temani'], $pesanan->jenis_bantuan);
        $this->assertSame('Jl. Mawar No. 1', $pesanan->titik_ambil);
        $this->assertSame('Jl. Melati No. 2', $pesanan->titik_antar, 'Ada kategori 2 titik sehingga titik antar tetap disimpan.');

        $this->actingAs($pemesan)
            ->get(route('pesanan.show', $pesanan))
            ->assertOk()
            ->assertSee('Titip Beli, Temani')
            ->assertSee('Titik Ambil')
            ->assertSee('Titik Antar');

        $pesanan->update(['status' => Pesanan::STATUS_SELESAI, 'selesai_pada' => now()]);

        $this->actingAs($pemesan)
            ->get(route('dashboard.pesanan.riwayat'))
            ->assertOk()
            ->assertSee('Jenis Bantuan: Titip Beli, Temani');

        $this->actingAs($penyedia)
            ->get(route('dashboard.permintaan.riwayat'))
            ->assertOk()
            ->assertSee('Jenis Bantuan: Titip Beli, Temani');
    }

    public function test_kategori_satu_titik_menampilkan_alamat_layanan_di_detail(): void
    {
        $penyedia = User::factory()->create(['name' => 'Bima Saputra']);
        ProfilJasa::factory()->create(['user_id' => $penyedia->id, 'kategori' => ['temani']]);
        $pemesan = User::factory()->create();

        $this->actingAs($pemesan)
            ->post(route('pesanan.store'), $this->payloadPesan($penyedia, [
                'kategori' => ['temani'],
                'titik_ambil' => 'Rumah Pemesan No. 7',
                'titik_antar' => 'Jl. Melati No. 2',
            ]))
            ->assertRedirect();

        $pesanan = Pesanan::first();
        $this->assertNull($pesanan->titik_antar);

        $this->actingAs($pemesan)
            ->get(route('pesanan.show', $pesanan))
            ->assertOk()
            ->assertSee('Temani')
            ->assertSee('Alamat Layanan')
            ->assertSee('Rumah Pemesan No. 7')
            ->assertDontSee('Titik Antar');
    }

    public function test_isian_form_dipertahankan_saat_validasi_gagal(): void
    {
        $penyedia = User::factory()->create(['name' => 'Bima Saputra']);
        ProfilJasa::factory()->create(['user_id' => $penyedia->id, 'kategori' => ['antar-jemput', 'perbaikan']]);
        $pemesan = User::factory()->create();

        $this->actingAs($pemesan)
            ->from(route('pesanan.create', 'bima-saputra'))
            ->post(route('pesanan.store'), $this->payloadPesan($penyedia, [
                'kategori' => ['perbaikan'],
                'nomor_telepon' => 'abc',
                'titik_ambil' => 'Jl. Kenanga No. 3',
            ]))
            ->assertRedirect(route('pesanan.create', 'bima-saputra'))
            ->assertSessionHasErrors('nomor_telepon')
            ->assertSessionHasInput('kategori', ['perbaikan'])
            ->assertSessionHasInput('titik_ambil', 'Jl. Kenanga No. 3');

        $this->get(route('pesanan.create', 'bima-saputra'))
            ->assertOk()
            ->assertSee('value="perbaikan" data-dua-titik="0" checked', false)
            ->assertSee('Jl. Kenanga No. 3');
    }

    public function test_pesanan_lama_tanpa_jenis_bantuan_tetap_bisa_ditampilkan(): void
    {
        $pesanan = Pesanan::factory()->selesai()->create([
            'judul' => 'Pesanan Lama',
            'jenis_bantuan' => null,
            'titik_ambil' => 'Alamat Lama',
            'titik_antar' => 'Tujuan Lama',
        ]);

        $this->actingAs($pesanan->pelanggan)
            ->get(route('pesanan.show', $pesanan))
            ->assertOk()
            ->assertSee('Pesanan Lama')
            ->assertSee('Alamat Layanan')
            ->assertSee('Alamat Lama')
            ->assertSee('Titik Antar')
            ->assertSee('Tujuan Lama');

        $this->get(route('dashboard.pesanan.riwayat'))
            ->assertOk()
            ->assertSee('Pesanan Lama')
            ->assertSee('Jenis Bantuan: -');

        $this->actingAs($pesanan->penyedia)
            ->get(route('dashboard.permintaan.riwayat'))
            ->assertOk()
            ->assertSee('Pesanan Lama')
            ->assertSee('Jenis Bantuan: -');
    }
}