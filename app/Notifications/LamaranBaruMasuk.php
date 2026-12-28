<?php

namespace App\Notifications;

use App\Models\Lamaran;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class LamaranBaruMasuk extends Notification
{
    use Queueable;

    public function __construct(public Lamaran $lamaran) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        $namaPelamar = $this->lamaran->nama_pelamar ?: ($this->lamaran->user?->name ?? 'Pelamar');
        $judulLowongan = $this->lamaran->lowongan?->judul ?? 'Lowongan';

        return [
            'type' => 'lamaran_baru',
            'entity_type' => 'lamaran',
            'entity_id' => $this->lamaran->id,
            'lamaran_id' => $this->lamaran->id,
            'judul' => 'Lamaran Baru Masuk',
            'pesan' => $namaPelamar.' melamar lowongan '.$judulLowongan.'.',
            'status' => $this->lamaran->status,
            'url' => route('dashboard.candidates'),
        ];
    }
}
