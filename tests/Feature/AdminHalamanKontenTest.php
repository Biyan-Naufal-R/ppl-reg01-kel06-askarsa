<?php

namespace Tests\Feature;

use App\Models\Laporan;
use App\Models\ProfilJasa;
use App\Models\User;
use Database\Seeders\MasterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminHalamanKontenTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, array{0: string, 1: string, 2: list<string>}> */
    private function halamanAdmin(): array
    {
        return [
            'admin.dashboard' => [
                'Admin / Ringkasan',
                'Dashboard Admin',
                ['Jumlah Akun', 'Profil Jasa', 'Lowongan', 'Laporan per Status', 'Laporan Terbaru', 'Tindakan Moderasi Terbaru'],
            ],
            'admin.reports' => [
                'Admin / Laporan & Moderasi',
                'Antrean Laporan',
                ['Semua', 'Objek & Pelapor', 'Periksa Detail'],
            ],
            'admin.report-detail' => [
                'Admin / Laporan & Moderasi / Detail',
                'Detail Laporan',
                ['Kategori', 'Pelapor', 'Bukti', 'Ubah Status Pemeriksaan', 'Moderasi Konten'],
            ],
            'admin.content' => [
                'Admin / Konten',
                'Konten Dinonaktifkan',
                ['Profil Jasa', 'Lowongan', 'Log Moderasi', 'Aktifkan Kembali'],
            ],
            'admin.users' => [
                'Admin / Akun',
                'Kelola Akun',
                ['Nama & Email', 'Role', 'Status', 'Tindakan', 'Cari nama atau email...'],
            ],
            'admin.master' => [
                'Admin / Referensi',
                'Master Data',
                ['Tambah Kategori / Jenis', 'Tambah Wilayah (Kecamatan)', 'Simpan'],
            ],
        ];
    }

    public function test_judul_dan_isi_tiap_halaman_admin_benar_benar_tampil(): void
    {
        $this->seed(MasterDataSeeder::class);
        $admin = User::factory()->create(['role' => 'admin', 'aktif' => true]);
        $laporan = Laporan::factory()->create();
        ProfilJasa::factory()->create(['dinonaktifkan_admin' => true]);
        User::factory()->create(['aktif' => false, 'alasan_nonaktif' => 'Spam']);

        foreach ($this->halamanAdmin() as $namaRoute => [$breadcrumb, $judul, $isi]) {
            $url = $namaRoute === 'admin.report-detail'
                ? route($namaRoute, $laporan)
                : route($namaRoute);

            $html = $this->actingAs($admin)->get($url)->assertOk()->getContent();
            $mulai = strpos($html, '<main>');
            $selesai = strpos($html, '</main>', $mulai);
            $this->assertNotFalse($mulai, "$namaRoute tidak memiliki <main>");
            $this->assertNotFalse($selesai, "$namaRoute tidak memiliki </main>");
            $main = substr($html, $mulai, $selesai - $mulai);

            $this->assertStringContainsString($breadcrumb, $main, "$namaRoute breadcrumb tidak tampil");
            $this->assertMatchesRegularExpression('/<h1[^>]*>'.preg_quote($judul, '/').'<\/h1>/', $main, "$namaRoute judul tidak tampil");

            foreach ($isi as $bagian) {
                $this->assertStringContainsString($bagian, $main, "$namaRoute tidak menampilkan '$bagian'");
            }

            // Regresi revisi sebelumnya: </div> berlebih memutus struktur layout admin.
            $this->assertSame(substr_count($main, '<div'), substr_count($main, '</div>'), "$namaRoute punya tag div tidak seimbang di <main>");
            $this->assertSame(substr_count($html, '<div'), substr_count($html, '</div>'), "$namaRoute punya tag div tidak seimbang di halaman");
            $this->assertLessThan(strpos($html, '<footer'), $selesai, "$namaRoute footer tidak berada setelah </main>");
            $this->assertStringNotContainsString('lg:grid-cols-[230px_minmax(0,1fr)]', $html);
        }
    }
}
