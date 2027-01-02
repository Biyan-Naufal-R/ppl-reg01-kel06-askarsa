<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class Lowongan extends Model
{
    /** @use HasFactory<\Database\Factories\LowonganFactory> */
    use HasFactory;

    public const STATUS_AKTIF = 'aktif';
    public const STATUS_DITUTUP = 'ditutup';
    public const STATUS_NONAKTIF = 'nonaktif';

    public const ZONA_WAKTU = 'Asia/Jakarta';
    public const PESAN_BATAS_LAMARAN = 'Batas lamaran tidak boleh sebelum hari ini.';

    protected $fillable = [
        'user_id',
        'judul',
        'perusahaan',
        'slug',
        'kategori',
        'jenis',
        'metode',
        'kecamatan',
        'deskripsi',
        'persyaratan',
        'pendidikan_minimum',
        'jurusan',
        'durasi',
        'batas_lamaran',
        'gaji_min',
        'gaji_max',
        'status',
        'dinonaktifkan_admin',
    ];

    protected function casts(): array
    {
        return [
            'batas_lamaran' => 'date',
            'gaji_min' => 'integer',
            'gaji_max' => 'integer',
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

    public function lamarans(): HasMany
    {
        return $this->hasMany(Lamaran::class);
    }

    /** Hari ini menurut zona waktu Asia/Jakarta: satu sumber batas akhir hari. */
    public static function hariIni(): Carbon
    {
        return Carbon::today(self::ZONA_WAKTU);
    }

    /** Aturan tunggal batas lamaran, dipakai saat membuat, mengedit, dan membuka kembali lowongan. */
    public static function aturanBatasLamaran(): array
    {
        return ['required', 'date', 'after_or_equal:'.self::hariIni()->toDateString()];
    }

    public function batasLamaranMasihBerlaku(): bool
    {
        return $this->batas_lamaran->toDateString() >= self::hariIni()->toDateString();
    }

    /** Satu sumber aturan "terbuka": aktif, tidak dinonaktifkan admin, dan batas belum lewat (WIB). */
    public function scopeTerbuka(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_AKTIF)
            ->where('dinonaktifkan_admin', false)
            ->whereDate('batas_lamaran', '>=', self::hariIni()->toDateString())
            ->whereHas('user', fn (Builder $user) => $user->where('aktif', true));
    }

    /** Alias kompatibilitas untuk katalog publik. */
    public function scopeTampilDiKatalog(Builder $query): Builder
    {
        return $query->terbuka();
    }

    public function bisaDilamar(): bool
    {
        return $this->status === self::STATUS_AKTIF
            && ! $this->dinonaktifkanOlehAdmin()
            && $this->batasLamaranMasihBerlaku();
    }

    /** Status tampilan publik: segala kondisi tidak terbuka ditampilkan sebagai "Ditutup". */
    public function statusTampilan(): string
    {
        return $this->bisaDilamar() ? self::STATUS_AKTIF : self::STATUS_DITUTUP;
    }

    /** Tutup rekrutmen (PBI-028 & PBI-040): satu sumber penulisan status ditutup. */
    public function tutupRekrutmen(): void
    {
        $this->forceFill(['status' => self::STATUS_DITUTUP])->save();
    }

    /** Buka kembali rekrutmen hanya bila batas lamaran masih berlaku (Asia/Jakarta). */
    public function bukaRekrutmen(): bool
    {
        if (! $this->batasLamaranMasihBerlaku()) {
            return false;
        }

        $this->forceFill(['status' => self::STATUS_AKTIF])->save();

        return true;
    }

    public static function buatSlug(string $judul): string
    {
        $dasar = Str::slug($judul) ?: 'lowongan';

        return $dasar.'-'.Str::lower(Str::random(6));
    }

    /** Ubah model menjadi format array yang dipakai kartu dan halaman detail. */
    public function dataKartu(): array
    {
        $rentang = number_format($this->gaji_min, 0, ',', '.');
        if ((int) $this->gaji_max !== (int) $this->gaji_min) {
            $rentang .= '–'.number_format($this->gaji_max, 0, ',', '.');
        }
        $satuanGaji = $this->kategori === 'Full-Time' ? ' / bulan' : ' / proyek';

        return [
            'lowongan_id' => $this->id,
            'slug' => $this->slug,
            'company' => $this->perusahaan,
            'title' => $this->judul,
            'type' => $this->kategori,
            'mode' => config('lowongan.metode.'.$this->metode, $this->metode),
            'location' => $this->kecamatan.', Banyumas',
            'salary' => 'Rp'.$rentang.$satuanGaji,
            'kecamatan' => $this->kecamatan,
            'jenis' => $this->jenis,
            'metode' => $this->metode,
            'gaji_min' => (int) $this->gaji_min,
            'gaji_max' => (int) $this->gaji_max,
            'deskripsi' => $this->deskripsi,
            'persyaratan' => $this->persyaratan,
            'pendidikan_minimum' => $this->pendidikan_minimum,
            'pendidikan_label' => $this->pendidikan_minimum
                ? config('lowongan.pendidikan.'.$this->pendidikan_minimum, $this->pendidikan_minimum)
                : null,
            'jurusan' => $this->jurusan,
            'durasi' => $this->durasi,
            'batas_lamaran' => $this->batas_lamaran?->toDateString(),
            'status' => $this->status,
            'status_tampilan' => $this->statusTampilan(),
            'bisa_dilamar' => $this->bisaDilamar(),
            'created_at' => $this->created_at?->format('d F Y'),
        ];
    }
}
