<?php

namespace Database\Seeders;

use App\Models\MasterKategori;
use App\Models\MasterWilayah;
use Illuminate\Database\Seeder;

class MasterDataSeeder extends Seeder
{
    public function run(): void
    {
        foreach (config('jasa.kategori', []) as $kode => $label) {
            MasterKategori::firstOrCreate(
                ['grup' => MasterKategori::GRUP_JASA, 'kode' => $kode],
                ['label' => $label, 'aktif' => true]
            );
        }

        foreach (config('lowongan.jenis', []) as $kode => $info) {
            MasterKategori::firstOrCreate(
                ['grup' => MasterKategori::GRUP_LOWONGAN_JENIS, 'kode' => $kode],
                ['label' => $info['label'] ?? $kode, 'warna' => $info['warna'] ?? null, 'aktif' => true]
            );
        }

        foreach (config('domisili.kecamatan', []) as $kecamatan) {
            MasterWilayah::firstOrCreate(
                ['kode' => $kecamatan],
                ['label' => $kecamatan, 'aktif' => true]
            );
        }
    }
}
