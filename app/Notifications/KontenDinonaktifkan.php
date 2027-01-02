<?php

namespace App\Notifications;

use App\Models\Lowongan;
use App\Models\ProfilJasa;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class KontenDinonaktifkan extends Notification
{
    use Queueable;

    public function __construct(
        public ProfilJasa|Lowongan $objek,
        public string $alasan,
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
        $jenis = $this->objek instanceof ProfilJasa
            ? config('laporan.jenis_objek.profil_jasa', 'Profil Jasa')
            : config('laporan.jenis_objek.lowongan', 'Lowongan');

        $judulKonten = $this->objek instanceof ProfilJasa
            ? $this->objek->nama_profil
            : $this->objek->judul;

        $url = $this->objek instanceof ProfilJasa
            ? route('dashboard.profile')
            : route('dashboard.posts');

        return [
            'type' => 'konten_dinonaktifkan',
            'entity_type' => $this->objek->getMorphClass(),
            'entity_id' => $this->objek->getKey(),
            'judul' => 'Konten Dinonaktifkan',
            'pesan' => $jenis.' '.$judulKonten.' Anda dinonaktifkan karena melanggar ketentuan: '.$this->alasan.'.',
            'url' => $url,
        ];
    }
}
