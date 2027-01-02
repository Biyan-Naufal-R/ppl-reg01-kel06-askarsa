<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'role',
        'aktif',
        'alasan_nonaktif',
        'domisili',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'aktif' => 'boolean',
        ];
    }

    public function isAdmin(): bool
    {
        return (string) ($this->role ?? '') === 'admin';
    }

    /** Riwayat tindakan moderasi yang dilakukan akun ini. */
    public function moderasiLogs(): HasMany
    {
        return $this->hasMany(ModerasiLog::class, 'admin_id');
    }

    public function profilJasa(): HasOne
    {
        return $this->hasOne(ProfilJasa::class);
    }

    public function lowongans(): HasMany
    {
        return $this->hasMany(Lowongan::class);
    }

    public function lamarans(): HasMany
    {
        return $this->hasMany(Lamaran::class);
    }

    public function laporans(): HasMany
    {
        return $this->hasMany(Laporan::class, 'pelapor_id');
    }

    /** Apakah akun ini sedang berstatus sebagai penyedia jasa aktif? */
    public function punyaJasaAktif(): bool
    {
        return (bool) $this->profilJasa?->aktif;
    }

    /** Foto profil hanya dianggap ada bila path terisi dan berkasnya masih tersedia di disk publik. */
    public function punyaFotoProfil(): bool
    {
        return filled($this->profile_photo_path)
            && Storage::disk('public')->exists($this->profile_photo_path);
    }

    public function urlFotoProfil(): ?string
    {
        if (! $this->punyaFotoProfil()) {
            return null;
        }

        return route('dashboard.profile.photo').'?v='.($this->updated_at?->timestamp ?? 0);
    }
}
