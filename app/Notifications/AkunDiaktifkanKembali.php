<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class AkunDiaktifkanKembali extends Notification
{
    use Queueable;

    public function __construct(public string $alasan)
    {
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
            'type' => 'akun_diaktifkan_kembali',
            'judul' => 'Akun Diaktifkan Kembali',
            'pesan' => 'Akun Anda telah diaktifkan kembali. Alasan: '.$this->alasan.'.',
            'url' => route('dashboard.profile'),
        ];
    }
}
