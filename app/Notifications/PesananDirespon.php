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
        $judul = $this->pesanan->judul;

        $pesan = match ($this->status) {
            Pesanan::STATUS_DIPROSES => 'Pesanan jasa '.$judul.' Anda sedang dikerjakan.',
            Pesanan::STATUS_DITOLAK => 'Mohon maaf, pesanan jasa '.$judul.' Anda ditolak penyedia.',
            Pesanan::STATUS_SELESAI => 'Pesanan jasa '.$judul.' Anda telah selesai.',
            Pesanan::STATUS_DIBATALKAN => 'Pesanan jasa '.$judul.' Anda telah dibatalkan.',
            default => 'Status pesanan jasa '.$judul.' Anda diperbarui.',
        };

        return [
            'type' => 'pesanan_status',
            'entity_type' => 'pesanan',
            'entity_id' => $this->pesanan->id,
            'pesanan_id' => $this->pesanan->id,
            'judul' => 'Status Pesanan Diperbarui',
            'pesan' => $pesan,
            'status_from' => $this->statusSebelumnya,
            'status_to' => $this->status,
            'status' => $this->status,
            'url' => route('pesanan.show', $this->pesanan),
        ];
    }
}
