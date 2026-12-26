<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class ModerasiLog extends Model
{
    public const AKSI_NONAKTIFKAN = 'nonaktifkan';
    public const AKSI_AKTIFKAN_KEMBALI = 'aktifkan_kembali';

    protected $fillable = [
        'objek_type',
        'objek_id',
        'aksi',
        'alasan',
        'admin_id',
        'laporan_id',
    ];

    public function objek(): MorphTo
    {
        return $this->morphTo();
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_id');
    }

    public function laporan(): BelongsTo
    {
        return $this->belongsTo(Laporan::class);
    }
}
