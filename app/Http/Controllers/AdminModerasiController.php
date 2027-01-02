<?php

namespace App\Http\Controllers;

use App\Http\Requests\ModerasiRequest;
use App\Models\Laporan;
use App\Models\Lowongan;
use App\Models\ModerasiLog;
use App\Models\ProfilJasa;
use App\Notifications\KontenDinonaktifkan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

class AdminModerasiController extends Controller
{
    /** PBI-047: nonaktifkan konten setelah laporan ditinjau (status selesai). */
    public function nonaktifkan(ModerasiRequest $request, Laporan $laporan): RedirectResponse
    {
        $this->authorize('nonaktifkan', $laporan);

        $objek = $laporan->objek;
        abort_unless($objek instanceof ProfilJasa || $objek instanceof Lowongan, 404);

        if ($objek->dinonaktifkanOlehAdmin()) {
            return back()->withErrors(['objek' => 'Konten ini sudah dinonaktifkan oleh administrator.']);
        }

        $data = $request->validated();

        DB::transaction(function () use ($objek, $laporan, $data, $request): void {
            // Status aktif/nonaktif milik pemilik sengaja tidak diubah agar
            // riwayat pesanan/lamaran tetap utuh dan pemilik tidak bisa mengaktifkan kembali.
            $objek->forceFill(['dinonaktifkan_admin' => true])->save();

            ModerasiLog::create([
                'objek_type' => $objek->getMorphClass(),
                'objek_id' => $objek->getKey(),
                'aksi' => ModerasiLog::AKSI_NONAKTIFKAN,
                'alasan' => $data['alasan'],
                'admin_id' => $request->user()->id,
                'laporan_id' => $laporan->id,
            ]);
        });

        $objek->user?->notify(new KontenDinonaktifkan($objek, $data['alasan']));

        return back()->with('status', 'Konten berhasil dinonaktifkan dan tindakan telah dicatat.');
    }

    /** PBI-047: pemulihan oleh Admin juga tercatat dalam audit trail. */
    public function aktifkanKembali(ModerasiRequest $request, string $jenis, int $id): RedirectResponse
    {
        $objek = match ($jenis) {
            'profil-jasa' => ProfilJasa::findOrFail($id),
            'lowongan' => Lowongan::findOrFail($id),
            default => abort(404),
        };

        if (! $objek->dinonaktifkanOlehAdmin()) {
            return back()->withErrors(['objek' => 'Konten ini tidak sedang dinonaktifkan oleh administrator.']);
        }

        $data = $request->validated();

        DB::transaction(function () use ($objek, $data, $request): void {
            $objek->forceFill(['dinonaktifkan_admin' => false])->save();

            ModerasiLog::create([
                'objek_type' => $objek->getMorphClass(),
                'objek_id' => $objek->getKey(),
                'aksi' => ModerasiLog::AKSI_AKTIFKAN_KEMBALI,
                'alasan' => $data['alasan'],
                'admin_id' => $request->user()->id,
                'laporan_id' => null,
            ]);
        });

        return back()->with('status', 'Konten berhasil diaktifkan kembali dan tindakan telah dicatat.');
    }
}
