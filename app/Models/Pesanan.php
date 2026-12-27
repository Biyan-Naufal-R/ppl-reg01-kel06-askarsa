<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Pesanan extends Model
{
    use HasFactory;

    protected $table = 'pesanan';

    public const STATUS_MENUNGGU = 'menunggu';
    public const STATUS_DIPROSES = 'diproses';
    public const STATUS_SELESAI = 'selesai';
    public const STATUS_DITOLAK = 'ditolak';
    public const STATUS_DIBATALKAN = 'dibatalkan';

    /** Kategori yang membutuhkan titik ambil + titik antar. */
    public const KATEGORI_DUA_TITIK = ['antar-jemput', 'titip-beli', 'antar-barang'];

    /** Kategori yang hanya membutuhkan satu alamat layanan. */
    public const KATEGORI_SATU_TITIK = ['temani', 'bantuan-rumah', 'perbaikan'];

    protected $fillable = [
        'pelanggan_id',
        'penyedia_id',
        'nama_pemesan',
        'email_pemesan',
        'nomor_telepon',
        'domisili_pemesan',
        'alamat_lengkap',
        'titik_ambil',
        'titik_antar',
        'tanggal_mulai',
        'perkiraan_durasi',
        'jenis_bantuan',
        'catatan_tambahan',
        'judul',
        'deskripsi',
        'harga',
        'status',
        'catatan_penyelesaian',
        'alasan_penolakan',
        'direspon_pada',
        'selesai_pada',
    ];

    protected function casts(): array
    {
        return [
            'harga' => 'integer',
            'direspon_pada' => 'datetime',
            'selesai_pada' => 'datetime',
            'tanggal_mulai' => 'date',
            'jenis_bantuan' => 'array',
        ];
    }

    public function pelanggan(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pelanggan_id');
    }

    public function penyedia(): BelongsTo
    {
        return $this->belongsTo(User::class, 'penyedia_id');
    }

    /** Pesanan yang melibatkan user, baik sebagai pelanggan maupun penyedia. */
    public function scopeMilik(Builder $query, User $user): Builder
    {
        return $query->where(function (Builder $q) use ($user) {
            $q->where('pelanggan_id', $user->id)
                ->orWhere('penyedia_id', $user->id);
        });
    }

    /** Pesanan yang masuk riwayat: hanya selesai dan ditolak. */
    public function scopeRiwayat(Builder $query): Builder
    {
        return $query->whereIn('status', [
            self::STATUS_SELESAI,
            self::STATUS_DITOLAK,
        ]);
    }

    /** Apakah salah satu kategori pilihan memerlukan titik antar? */
    public static function butuhTitikAntar(array $kategori): bool
    {
        return count(array_intersect($kategori, self::KATEGORI_DUA_TITIK)) > 0;
    }

    public function bisaDiterima(): bool
    {
        return $this->status === self::STATUS_MENUNGGU;
    }

    public function bisaDitolak(): bool
    {
        return $this->status === self::STATUS_MENUNGGU;
    }

    public function bisaDibatalkan(): bool
    {
        return $this->status === self::STATUS_MENUNGGU;
    }

    public function bisaDiselesaikan(): bool
    {
        return $this->status === self::STATUS_DIPROSES;
    }

    public function dimilikiOleh(User $user): bool
    {
        return (int) $this->pelanggan_id === $user->id
            || (int) $this->penyedia_id === $user->id;
    }
}