<?php

namespace App\Notifications;

use App\Models\Lamaran;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class LamaranDirespon extends Notification
{
    use Queueable;

    public function __construct(
        public Lamaran $lamaran,
        public ?string $statusSebelumnya = null,
        public ?string $statusBaru = null,
    ) {
        $this->statusBaru ??= $this->lamaran->status;
    }

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        $statusBaru = $this->statusBaru ?? $this->lamaran->status;
        $judulLowongan = $this->lamaran->lowongan?->judul ?? 'Lowongan';

        $pesan = match ($statusBaru) {
            Lamaran::STATUS_DIPROSES => 'Lamaran Anda untuk lowongan '.$judulLowongan.' sedang diproses.',
            Lamaran::STATUS_DITERIMA => 'Selamat, lamaran Anda untuk lowongan '.$judulLowongan.' diterima!',
            Lamaran::STATUS_DITOLAK => 'Mohon maaf, lamaran Anda untuk lowongan '.$judulLowongan.' tidak diterima. Tetap semangat, ya!',
            default => 'Status lamaran Anda untuk lowongan '.$judulLowongan.' diperbarui.',
        };

        return [
            'type' => 'lamaran_status',
            'entity_type' => 'lamaran',
            'entity_id' => $this->lamaran->id,
            'lamaran_id' => $this->lamaran->id,
            'judul' => 'Status Lamaran Diperbarui',
            'pesan' => $pesan,
            'status_from' => $this->statusSebelumnya,
            'status_to' => $statusBaru,
            'status' => $statusBaru,
            'url' => route('lamaran.show', $this->lamaran),
        ];
    }
}
