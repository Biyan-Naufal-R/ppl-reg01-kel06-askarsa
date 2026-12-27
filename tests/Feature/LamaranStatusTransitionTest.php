<?php

namespace Tests\Feature;

use App\Models\Lamaran;
use App\Models\Lowongan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LamaranStatusTransitionTest extends TestCase
{
    use RefreshDatabase;

    private function lowongan(User $pemilik): Lowongan
    {
        return Lowongan::factory()->for($pemilik)->create([
            'status' => Lowongan::STATUS_AKTIF,
            'batas_lamaran' => now()->addDays(7)->toDateString(),
        ]);
    }

    private function lamaran(User $pelamar, Lowongan $lowongan, string $status): Lamaran
    {
        $path = 'cv/'.$pelamar->id.'-'.uniqid().'.pdf';
        Storage::disk('local')->put($path, "%PDF-1.4\n%CV");

        return Lamaran::factory()->create([
            'user_id' => $pelamar->id,
            'lowongan_id' => $lowongan->id,
            'nama_pelamar' => $pelamar->name,
            'email_pelamar' => $pelamar->email,
            'cv_path' => $path,
            'cv_nama' => 'cv.pdf',
            'status' => $status,
            'direspon_at' => in_array($status, [Lamaran::STATUS_DIPROSES, Lamaran::STATUS_DITERIMA, Lamaran::STATUS_DITOLAK], true) ? now() : null,
        ]);
    }

    public function test_pemilik_bisa_memproses_lamaran_menunggu(): void
    {
        Storage::fake('local');
        $pemilik = User::factory()->create();
        $pelamar = User::factory()->create();
        $lamaran = $this->lamaran($pelamar, $this->lowongan($pemilik), Lamaran::STATUS_MENUNGGU);

        $this->actingAs($pemilik)
            ->post(route('lamaran.proses', $lamaran))
            ->assertRedirect()
            ->assertSessionHas('sukses');

        $this->assertSame(Lamaran::STATUS_DIPROSES, $lamaran->fresh()->status);
        $this->assertSame(1, $pelamar->fresh()->notifications()->count());
    }

    public function test_pemilik_bisa_menolak_lamaran_menunggu(): void
    {
        Storage::fake('local');
        $pemilik = User::factory()->create();
        $pelamar = User::factory()->create();
        $lamaran = $this->lamaran($pelamar, $this->lowongan($pemilik), Lamaran::STATUS_MENUNGGU);

        $this->actingAs($pemilik)
            ->post(route('lamaran.tolak', $lamaran))
            ->assertRedirect()
            ->assertSessionHas('sukses');

        $this->assertSame(Lamaran::STATUS_DITOLAK, $lamaran->fresh()->status);
        $this->assertSame(1, $pelamar->fresh()->notifications()->count());
    }

    public function test_pemilik_bisa_menerima_lamaran_diproses(): void
    {
        Storage::fake('local');
        $pemilik = User::factory()->create();
        $pelamar = User::factory()->create();
        $lamaran = $this->lamaran($pelamar, $this->lowongan($pemilik), Lamaran::STATUS_DIPROSES);

        $this->actingAs($pemilik)
            ->post(route('lamaran.terima', $lamaran))
            ->assertRedirect()
            ->assertSessionHas('sukses');

        $this->assertSame(Lamaran::STATUS_DITERIMA, $lamaran->fresh()->status);
        $this->assertSame(1, $pelamar->fresh()->notifications()->count());
    }

    public function test_pemilik_bisa_menolak_lamaran_diproses(): void
    {
        Storage::fake('local');
        $pemilik = User::factory()->create();
        $pelamar = User::factory()->create();
        $lamaran = $this->lamaran($pelamar, $this->lowongan($pemilik), Lamaran::STATUS_DIPROSES);

        $this->actingAs($pemilik)
            ->post(route('lamaran.tolak', $lamaran))
            ->assertRedirect()
            ->assertSessionHas('sukses');

        $this->assertSame(Lamaran::STATUS_DITOLAK, $lamaran->fresh()->status);
        $this->assertSame(1, $pelamar->fresh()->notifications()->count());
    }

    public function test_lamaran_menunggu_tidak_bisa_langsung_diterima(): void
    {
        Storage::fake('local');
        $pemilik = User::factory()->create();
        $pelamar = User::factory()->create();
        $lamaran = $this->lamaran($pelamar, $this->lowongan($pemilik), Lamaran::STATUS_MENUNGGU);

        $this->actingAs($pemilik)
            ->post(route('lamaran.terima', $lamaran))
            ->assertRedirect()
            ->assertSessionHasErrors('status');

        $this->assertSame(Lamaran::STATUS_MENUNGGU, $lamaran->fresh()->status);
        $this->assertSame(0, $pelamar->fresh()->notifications()->count());
    }

    public function test_lamaran_diterima_tidak_bisa_diubah_ke_proses(): void
    {
        Storage::fake('local');
        $pemilik = User::factory()->create();
        $pelamar = User::factory()->create();
        $lamaran = $this->lamaran($pelamar, $this->lowongan($pemilik), Lamaran::STATUS_DITERIMA);

        $this->actingAs($pemilik)
            ->post(route('lamaran.proses', $lamaran))
            ->assertRedirect()
            ->assertSessionHasErrors('status');

        $this->assertSame(Lamaran::STATUS_DITERIMA, $lamaran->fresh()->status);
        $this->assertSame(0, $pelamar->fresh()->notifications()->count());
    }

    public function test_lamaran_diterima_tidak_bisa_ditolak(): void
    {
        Storage::fake('local');
        $pemilik = User::factory()->create();
        $pelamar = User::factory()->create();
        $lamaran = $this->lamaran($pelamar, $this->lowongan($pemilik), Lamaran::STATUS_DITERIMA);

        $this->actingAs($pemilik)
            ->post(route('lamaran.tolak', $lamaran))
            ->assertRedirect()
            ->assertSessionHasErrors('status');

        $this->assertSame(Lamaran::STATUS_DITERIMA, $lamaran->fresh()->status);
        $this->assertSame(0, $pelamar->fresh()->notifications()->count());
    }

    public function test_lamaran_ditolak_tidak_bisa_diproses_atau_diterima(): void
    {
        Storage::fake('local');
        $pemilik = User::factory()->create();
        $pelamar = User::factory()->create();
        $lamaran = $this->lamaran($pelamar, $this->lowongan($pemilik), Lamaran::STATUS_DITOLAK);

        $this->actingAs($pemilik)
            ->post(route('lamaran.proses', $lamaran))
            ->assertRedirect()
            ->assertSessionHasErrors('status');

        $this->assertSame(Lamaran::STATUS_DITOLAK, $lamaran->fresh()->status);

        $this->actingAs($pemilik)
            ->post(route('lamaran.terima', $lamaran))
            ->assertRedirect()
            ->assertSessionHasErrors('status');

        $this->assertSame(Lamaran::STATUS_DITOLAK, $lamaran->fresh()->status);
        $this->assertSame(0, $pelamar->fresh()->notifications()->count());
    }

    public function test_request_langsung_ke_status_yang_sama_tidak_mengubah_data(): void
    {
        Storage::fake('local');
        $pemilik = User::factory()->create();
        $pelamar = User::factory()->create();
        $lamaran = $this->lamaran($pelamar, $this->lowongan($pemilik), Lamaran::STATUS_DIPROSES);

        $this->actingAs($pemilik)
            ->post(route('lamaran.proses', $lamaran))
            ->assertRedirect()
            ->assertSessionHasErrors('status');

        $this->assertSame(Lamaran::STATUS_DIPROSES, $lamaran->fresh()->status);
        $this->assertSame(0, $pelamar->fresh()->notifications()->count());
    }

    public function test_user_bukan_pemilik_tidak_bisa_mengubah_status_lamaran(): void
    {
        Storage::fake('local');
        $pemilik = User::factory()->create();
        $pelamar = User::factory()->create();
        $orangLain = User::factory()->create();
        $lamaran = $this->lamaran($pelamar, $this->lowongan($pemilik), Lamaran::STATUS_MENUNGGU);

        $this->actingAs($orangLain)->post(route('lamaran.proses', $lamaran))->assertForbidden();
        $this->actingAs($orangLain)->post(route('lamaran.terima', $lamaran))->assertForbidden();
        $this->actingAs($orangLain)->post(route('lamaran.tolak', $lamaran))->assertForbidden();
        $this->actingAs($pelamar)->post(route('lamaran.proses', $lamaran))->assertForbidden();

        $this->assertSame(Lamaran::STATUS_MENUNGGU, $lamaran->fresh()->status);
        $this->assertSame(0, $pelamar->fresh()->notifications()->count());
    }

    public function test_halaman_pelamar_masuk_hanya_menampilkan_aksi_yang_sah(): void
    {
        Storage::fake('local');
        $pemilik = User::factory()->create();
        $pelamar = User::factory()->create();
        $lowongan = $this->lowongan($pemilik);

        $menunggu = $this->lamaran($pelamar, $lowongan, Lamaran::STATUS_MENUNGGU);
        $diproses = $this->lamaran(User::factory()->create(), $lowongan, Lamaran::STATUS_DIPROSES);
        $diterima = $this->lamaran(User::factory()->create(), $lowongan, Lamaran::STATUS_DITERIMA);
        $ditolak = $this->lamaran(User::factory()->create(), $lowongan, Lamaran::STATUS_DITOLAK);

        $response = $this->actingAs($pemilik)
            ->get(route('dashboard.candidates'))
            ->assertOk();

        $response->assertSee(route('lamaran.proses', $menunggu), false);
        $response->assertSee(route('lamaran.tolak', $menunggu), false);
        $response->assertDontSee(route('lamaran.terima', $menunggu), false);

        $response->assertSee(route('lamaran.terima', $diproses), false);
        $response->assertSee(route('lamaran.tolak', $diproses), false);
        $response->assertDontSee(route('lamaran.proses', $diproses), false);

        $response->assertDontSee(route('lamaran.proses', $diterima), false);
        $response->assertDontSee(route('lamaran.terima', $diterima), false);
        $response->assertDontSee(route('lamaran.tolak', $diterima), false);

        $response->assertDontSee(route('lamaran.proses', $ditolak), false);
        $response->assertDontSee(route('lamaran.terima', $ditolak), false);
        $response->assertDontSee(route('lamaran.tolak', $ditolak), false);

        $response->assertSee('Selesai');
        $response->assertSee("confirm('Terima lamaran ini? Status tidak dapat diubah lagi setelah diterima.');", false);
        $response->assertSee("confirm('Tolak lamaran ini? Status tidak dapat diubah lagi setelah ditolak.');", false);
    }
}
