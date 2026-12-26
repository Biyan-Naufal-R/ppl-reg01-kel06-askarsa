<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreMasterKategoriRequest;
use App\Http\Requests\StoreMasterWilayahRequest;
use App\Http\Requests\UpdateMasterKategoriRequest;
use App\Http\Requests\UpdateMasterWilayahRequest;
use App\Http\Requests\UpdateStatusAkunRequest;
use App\Models\Laporan;
use App\Models\Lowongan;
use App\Models\MasterKategori;
use App\Models\MasterWilayah;
use App\Models\ModerasiLog;
use App\Models\ProfilJasa;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminController extends Controller
{
    /** PBI-045: ringkasan akun, profil jasa, lowongan, dan laporan per status. */
    public function dashboard(): View
    {
        $perStatus = Laporan::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return view('admin.dashboard', [
            'jumlahAkun' => User::count(),
            'jumlahProfilJasa' => ProfilJasa::count(),
            'jumlahLowongan' => Lowongan::count(),
            'laporanPerStatus' => [
                Laporan::STATUS_MENUNGGU => (int) $perStatus->get(Laporan::STATUS_MENUNGGU, 0),
                Laporan::STATUS_SEDANG_DITINJAU => (int) $perStatus->get(Laporan::STATUS_SEDANG_DITINJAU, 0),
                Laporan::STATUS_SELESAI => (int) $perStatus->get(Laporan::STATUS_SELESAI, 0),
            ],
            'laporanTerbaru' => Laporan::with(['pelapor', 'objek'])->latest()->take(5)->get(),
            'moderasiTerbaru' => ModerasiLog::with('admin')->latest()->take(5)->get(),
        ]);
    }

    /** PBI-046: antrean laporan dengan filter status dan paginasi. */
    public function laporan(Request $request): View
    {
        $status = (string) $request->query('status', '');
        $statusValid = array_keys(config('laporan.status', []));

        $laporan = Laporan::query()
            ->with(['pelapor', 'objek'])
            ->when(in_array($status, $statusValid, true), fn ($q) => $q->where('status', $status))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('admin.laporan.index', [
            'laporan' => $laporan,
            'status' => $status,
            'statusList' => config('laporan.status', []),
        ]);
    }

    /** PBI-046 & PBI-047: detail laporan, bukti privat, dan aksi moderasi. */
    public function laporanShow(Laporan $laporan): View
    {
        $this->authorize('view', $laporan);

        $laporan->load(['pelapor', 'objek']);
        $objek = $laporan->objek;

        return view('admin.laporan.show', [
            'laporan' => $laporan,
            'bisaModerasi' => $objek instanceof ProfilJasa || $objek instanceof Lowongan
                ? auth()->user()->can('nonaktifkan', $laporan)
                : false,
            'objekDimoderasi' => $objek instanceof ProfilJasa || $objek instanceof Lowongan
                ? $objek->dinonaktifkanOlehAdmin()
                : false,
            'riwayatModerasi' => $objek instanceof ProfilJasa || $objek instanceof Lowongan
                ? ModerasiLog::where('objek_type', $objek->getMorphClass())
                    ->where('objek_id', $objek->getKey())
                    ->with('admin')
                    ->latest()
                    ->get()
                : collect(),
        ]);
    }

    /** PBI-047: daftar konten yang dimoderasi beserta jejak auditsnya. */
    public function konten(): View
    {
        return view('admin.content.index', [
            'profilDimoderasi' => ProfilJasa::where('dinonaktifkan_admin', true)->with('user')->latest()->get(),
            'lowonganDimoderasi' => Lowongan::where('dinonaktifkan_admin', true)->with('user')->latest()->get(),
            'riwayat' => ModerasiLog::with(['admin', 'laporan'])->latest()->take(30)->get(),
        ]);
    }

    /** PBI-048: kelola status akun. */
    public function akun(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));

        $akun = User::query()
            ->when($q !== '', fn ($query) => $query->where(function ($inner) use ($q) {
                $inner->where('name', 'like', '%'.$q.'%')
                    ->orWhere('email', 'like', '%'.$q.'%');
            }))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.akun.index', [
            'akun' => $akun,
            'q' => $q,
            'adminId' => $request->user()->id,
        ]);
    }

    public function toggleAkun(UpdateStatusAkunRequest $request, User $user): RedirectResponse
    {
        $this->authorize('toggleAktif', $user);

        $status = (bool) $request->validated()['aktif'];
        $user->forceFill(['aktif' => $status])->save();

        return back()->with('status', $status
            ? 'Akun '.$user->name.' berhasil diaktifkan.'
            : 'Akun '.$user->name.' berhasil dinonaktifkan.');
    }

    /** PBI-048: master data kategori & wilayah (tanpa penghapusan permanen). */
    public function master(Request $request): View
    {
        return view('admin.master.index', [
            'kategori' => MasterKategori::orderBy('grup')->orderBy('label')->get(),
            'wilayah' => MasterWilayah::orderBy('label')->get(),
            'grupList' => MasterKategori::grupList(),
        ]);
    }

    public function storeKategori(StoreMasterKategoriRequest $request): RedirectResponse
    {
        MasterKategori::create($request->validated());

        return back()->with('status', 'Kategori baru berhasil ditambahkan.');
    }

    public function updateKategori(UpdateMasterKategoriRequest $request, MasterKategori $masterKategori): RedirectResponse
    {
        $masterKategori->update($request->validated());

        return back()->with('status', 'Kategori berhasil diperbarui.');
    }

    public function storeWilayah(StoreMasterWilayahRequest $request): RedirectResponse
    {
        $data = $request->validated();
        MasterWilayah::create([
            'kode' => $data['kode'],
            'label' => $data['label'] ?? $data['kode'],
        ]);

        return back()->with('status', 'Wilayah baru berhasil ditambahkan.');
    }

    public function updateWilayah(UpdateMasterWilayahRequest $request, MasterWilayah $masterWilayah): RedirectResponse
    {
        $masterWilayah->update($request->validated());

        return back()->with('status', 'Wilayah berhasil diperbarui.');
    }
}
