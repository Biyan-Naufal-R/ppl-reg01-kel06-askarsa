<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class ProfilJasa extends Model
{
    /** @use HasFactory<\Database\Factories\ProfilJasaFactory> */
    use HasFactory;

    protected $table = 'profil_jasa';

    protected $fillable = [
        'user_id',
        'nama_profil',
        'tarif',
        'kategori',
        'deskripsi',
        'aktif',
        'tersedia',
        'ditahan_pesanan',
        'dinonaktifkan_admin',
    ];

    protected function casts(): array
    {
        return [
            'tarif' => 'integer',
            'kategori' => 'array',
            'aktif' => 'boolean',
            'tersedia' => 'boolean',
            'ditahan_pesanan' => 'boolean',
            'dinonaktifkan_admin' => 'boolean',
        ];
    }

    public function dinonaktifkanOlehAdmin(): bool
    {
        return (bool) $this->dinonaktifkan_admin;
    }

    public function moderasiLogs(): MorphMany
    {
        return $this->morphMany(ModerasiLog::class, 'objek');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Hanya profil jasa yang sedang diaktifkan pemiliknya. */
    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('aktif', true);
    }

    /**
     * Profil yang boleh tampil di katalog publik: yang aktif.
     * Profil yang sedang tidak tersedia tetap tampil dengan label "Tidak tersedia";
     * hanya profil nonaktif yang benar-benar disembunyikan.
     */
    public function scopeTampilDiKatalog(Builder $query): Builder
    {
        return $query->where('aktif', true)
            ->where('dinonaktifkan_admin', false)
            ->whereHas('user', fn (Builder $user) => $user->where('aktif', true));
    }

    /** Profil yang sedang menerima pesanan (dipakai pada sorotan beranda). */
    public function scopeTersedia(Builder $query): Builder
    {
        return $query->where('tersedia', true);
    }
}
