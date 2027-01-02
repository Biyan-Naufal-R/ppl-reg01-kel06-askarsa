<?php

namespace App\Notifications;

use App\Models\Pesanan;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class AkunTerkaitDinonaktifkan extends Notification
{
    use Queueable;

    public function __construct(
        public Pesanan $pesanan,
        public string $pesan,
    ) {
    }

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'akun_terkait_dinonaktifkan',
            'entity_type' => 'pesanan',
            'entity_id' => $this->pesanan->id,
            'pesanan_id' => $this->pesanan->id,
            'judul' => 'Akun Terkait Dinonaktifkan',
            'pesan' => $this->pesan,
            'url' => route('pesanan.show', $this->pesanan),
        ];
    }
}
