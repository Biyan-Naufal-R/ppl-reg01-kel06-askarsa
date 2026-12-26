<?php

namespace App\Support;

use App\Models\MasterKategori;
use App\Models\MasterWilayah;
use Illuminate\Support\Facades\Schema;

/**
 * Sumber referensi kategori & wilayah yang dapat dikelola Admin.
 * Bila tabel master belum berisi data (mis. pada tes dengan RefreshDatabase),
 * nilai diambil dari config agar perilaku lama tetap terjaga.
 */
class MasterData
{
    public static function kategoriJasa(): array
    {
        return self::kategori(MasterKategori::GRUP_JASA, config('jasa.kategori', []));
    }

    public static function warnaKategoriJasa(): array
    {
        $warna = [];
        foreach (self::kategoriJasa() as $kode => $label) {
            $warna[$kode] = self::warna(MasterKategori::GRUP_JASA, $kode);
        }

        return $warna;
    }

    public static function jenisLowongan(): array
    {
        if (! self::tersedia('master_kategoris')) {
            return config('lowongan.jenis', []);
        }

        $baris = MasterKategori::query()
            ->where('grup', MasterKategori::GRUP_LOWONGAN_JENIS)
            ->where('aktif', true)
            ->orderBy('label')
            ->get();

        if ($baris->isEmpty()) {
            return config('lowongan.jenis', []);
        }

        return $baris->mapWithKeys(fn (MasterKategori $item) => [
            $item->kode => [
                'label' => $item->label,
                'warna' => $item->warna ?: (config('lowongan.jenis.'.$item->kode.'.warna')
                    ?: 'border-slate-200 bg-slate-50 text-slate-600'),
            ],
        ])->all();
    }

    public static function kecamatan(): array
    {
        if (! self::tersedia('master_wilayahs')) {
            return config('domisili.kecamatan', []);
        }

        $baris = MasterWilayah::query()
            ->where('aktif', true)
            ->orderBy('label')
            ->get();

        if ($baris->isEmpty()) {
            return config('domisili.kecamatan', []);
        }

        return $baris->pluck('kode')->values()->all();
    }

    public static function labelKategori(string $grup, string $kode): string
    {
        $peta = $grup === MasterKategori::GRUP_LOWONGAN_JENIS
            ? self::jenisLowongan()
            : self::kategori($grup, config('jasa.kategori', []));

        if ($grup === MasterKategori::GRUP_LOWONGAN_JENIS) {
            return $peta[$kode]['label'] ?? $kode;
        }

        return $peta[$kode] ?? $kode;
    }

    private static function kategori(string $grup, array $fallback): array
    {
        if (! self::tersedia('master_kategoris')) {
            return $fallback;
        }

        $baris = MasterKategori::query()
            ->where('grup', $grup)
            ->where('aktif', true)
            ->orderBy('label')
            ->get();

        return $baris->isEmpty()
            ? $fallback
            : $baris->pluck('label', 'kode')->all();
    }

    private static function warna(string $grup, string $kode): string
    {
        if (self::tersedia('master_kategoris')) {
            $warna = MasterKategori::query()
                ->where('grup', $grup)
                ->where('kode', $kode)
                ->value('warna');

            if ($warna) {
                return $warna;
            }
        }

        return $grup === MasterKategori::GRUP_JASA
            ? 'border-teal-200 bg-teal-50 text-teal-700'
            : 'border-slate-200 bg-slate-50 text-slate-600';
    }

    private static function tersedia(string $tabel): bool
    {
        try {
            return Schema::hasTable($tabel);
        } catch (\Throwable) {
            return false;
        }
    }
}
