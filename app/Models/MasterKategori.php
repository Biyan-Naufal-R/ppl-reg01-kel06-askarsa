<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MasterKategori extends Model
{
    use HasFactory;

    public const GRUP_JASA = 'jasa';
    public const GRUP_LOWONGAN_JENIS = 'lowongan_jenis';

    protected $fillable = ['grup', 'kode', 'label', 'warna', 'aktif'];

    protected function casts(): array
    {
        return ['aktif' => 'boolean'];
    }

    public static function grupList(): array
    {
        return [
            self::GRUP_JASA => 'Kategori Jasa',
            self::GRUP_LOWONGAN_JENIS => 'Jenis Lowongan',
        ];
    }
}
