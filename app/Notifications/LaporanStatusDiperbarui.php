<?php

namespace App\Notifications;

use App\Models\Laporan;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class LaporanStatusDiperbarui extends Notification
{
    use Queueable;

    public function __construct(
        public Laporan $laporan,
        public ?string $statusSebelumnya = null,
        public ?string $statusBaru = null,
    ) {
        $this->statusBaru ??= $this->laporan->status;
    }

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        $statusBaru = $this->statusBaru ?? $this->laporan->status;

        $pesan = match ($statusBaru) {
            Laporan::STATUS_SEDANG_DITINJAU => 'Laporan Anda sedang ditinjau.',
            Laporan::STATUS_SELESAI => 'Laporan Anda telah selesai ditinjau.',
            default => 'Status laporan Anda diperbarui.',
        };

        return [
            'type' => 'laporan_status',
            'entity_type' => 'laporan',
            'entity_id' => $this->laporan->id,
            'judul' => 'Status Laporan Diperbarui',
            'pesan' => $pesan,
            'status_from' => $this->statusSebelumnya,
            'status_to' => $statusBaru,
            'status' => $statusBaru,
            'url' => route('laporan.show', $this->laporan),
        ];
    }
}
