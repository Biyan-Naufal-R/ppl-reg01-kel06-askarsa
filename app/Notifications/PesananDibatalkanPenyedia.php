<?php

namespace App\Notifications;

use App\Models\Pesanan;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class PesananDibatalkanPenyedia extends Notification
{
    use Queueable;

    public function __construct(public Pesanan $pesanan) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        $namaPemesan = $this->pesanan->nama_pemesan ?: ($this->pesanan->pelanggan?->name ?? 'Pemesan');
        $judul = $this->pesanan->judul;

        return [
            'type' => 'pesanan_dibatalkan',
            'entity_type' => 'pesanan',
            'entity_id' => $this->pesanan->id,
            'pesanan_id' => $this->pesanan->id,
            'judul' => 'Pesanan Dibatalkan Pemesan',
            'pesan' => $namaPemesan.' membatalkan pesanan jasa '.$judul.'.',
            'status' => $this->pesanan->status,
            'url' => route('dashboard.permintaan.proses'),
        ];
    }
}
