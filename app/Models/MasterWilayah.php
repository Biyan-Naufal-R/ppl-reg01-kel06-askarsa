<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MasterWilayah extends Model
{
    use HasFactory;

    protected $fillable = ['kode', 'label', 'aktif'];

    protected function casts(): array
    {
        return ['aktif' => 'boolean'];
    }
}
