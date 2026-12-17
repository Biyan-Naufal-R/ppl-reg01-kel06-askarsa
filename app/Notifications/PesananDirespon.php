<?php

namespace App\Notifications;

use App\Models\Pesanan;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class PesananDirespon extends Notification
{
    use Queueable;

    public function __construct(
        public Pesanan $pesanan,
        public string $status,
        public ?string $statusSebelumnya = null,
    ) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        $label = match ($this->status) {
            Pesanan::STATUS_DIPROSES => 'Diproses',
            Pesanan::STATUS_DITOLAK => 'Ditolak',
            Pesanan::STATUS_SELESAI => 'Selesai',
            Pesanan::STATUS_DIBATALKAN => 'Dibatalkan',
            default => ucfirst($this->status),
        };

        return [
            'type' => 'pesanan_status',
            'entity_type' => 'pesanan',
            'entity_id' => $this->pesanan->id,
            'pesanan_id' => $this->pesanan->id,
            'judul' => 'Status Pesanan Diperbarui',
            'pesan' => 'Pesanan jasa "'.$this->pesanan->judul.'" Anda telah berubah menjadi '.$label.'.',
            'status_from' => $this->statusSebelumnya,
            'status_to' => $this->status,
            'status' => $this->status,
            'url' => route('pesanan.show', $this->pesanan),
        ];
    }
}
