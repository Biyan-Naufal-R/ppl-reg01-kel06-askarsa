<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreLamaranRequest;
use App\Models\Lamaran;
use App\Models\Lowongan;
use App\Notifications\LamaranBaruMasuk;
use App\Notifications\LamaranDirespon;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LamaranController extends Controller
{
    public function create(Request $request, string $slug): View|RedirectResponse
    {
        $lowongan = $this->lowonganDariSlug($slug);

        $guard = $this->guardPengajuan($request, $lowongan);
        if ($guard !== null) {
            return $guard;
        }

        return view('lamaran.create', [
            'lowongan' => $lowongan,
            'job' => $lowongan->dataKartu(),
        ]);
    }

    public function store(StoreLamaranRequest $request, string $slug): RedirectResponse
    {
        $lowongan = $this->lowonganDariSlug($slug);
        $user = $request->user();

        $guard = $this->guardPengajuan($request, $lowongan);
        if ($guard !== null) {
            return $guard;
        }

        $file = $request->file('cv');
        if (! $file) {
            return back()->withErrors(['cv' => 'CV / portofolio wajib diunggah.'])->withInput();
        }

        $nama = $file->getClientOriginalName() ?: 'cv.pdf';
        $path = $file->store('cv', 'local');

        try {
            DB::transaction(function () use ($user, $lowongan, $path, $nama, $request): void {
                $lamaran = Lamaran::create([
                    'user_id' => $user->id,
                    'lowongan_id' => $lowongan->id,
                    'nama_pelamar' => $user->name,
                    'email_pelamar' => $user->email,
                    'cv_path' => $path,
                    'cv_nama' => $nama,
                    'pesan' => $request->string('pesan')->toString() ?: null,
                    'status' => Lamaran::STATUS_MENUNGGU,
                ]);

                $lowongan->user?->notify(new LamaranBaruMasuk($lamaran->load(['lowongan', 'user'])));
            });
        } catch (QueryException $e) {
            $this->hapusCv($path);

            if ($this->pelanggaranUnik($e)) {
                return redirect()->route('jobs.show', $slug)->withErrors(['lamaran' => 'Anda sudah pernah melamar lowongan ini.']);
            }

            throw $e;
        } catch (\Throwable $e) {
            $this->hapusCv($path);

            throw $e;
        }

        return redirect()->route('dashboard.applications')->with('sukses', 'Lamaran berhasil dikirim.');
    }

    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', '');

        $lamarans = Lamaran::query()
            ->with('lowongan')
            ->where('user_id', $request->user()->id)
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($inner) use ($q) {
                    $inner->where('nama_pelamar', 'like', '%'.$q.'%')
                        ->orWhereHas('lowongan', fn ($l) => $l->where('judul', 'like', '%'.$q.'%')->orWhere('perusahaan', 'like', '%'.$q.'%'));
                });
            })
            ->when(in_array($status, array_keys(Lamaran::labelStatus()), true), fn ($query) => $query->where('status', $status))
            ->latest()
            ->orderBy('id')
            ->paginate(10)
            ->withQueryString();

        return view('dashboard.applications', [
            'lamarans' => $lamarans,
            'q' => $q,
            'status' => $status,
        ]);
    }

    /** Detail lamaran: hanya pelamar terkait atau pemilik lowongan. */
    public function show(Lamaran $lamaran): View
    {
        $this->authorize('view', $lamaran);

        return view('dashboard.lamaran-detail', [
            'lamaran' => $lamaran->load('lowongan'),
        ]);
    }

    public function masuk(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', '');

        $lamarans = Lamaran::query()
            ->with(['lowongan', 'user'])
            ->whereHas('lowongan', fn ($query) => $query->where('user_id', $request->user()->id))
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($inner) use ($q) {
                    $inner->where('nama_pelamar', 'like', '%'.$q.'%')
                        ->orWhereHas('lowongan', fn ($l) => $l->where('judul', 'like', '%'.$q.'%'));
                });
            })
            ->when(in_array($status, array_keys(Lamaran::labelStatus()), true), fn ($query) => $query->where('status', $status))
            ->latest()
            ->orderBy('id')
            ->paginate(10)
            ->withQueryString();

        return view('dashboard.candidates', [
            'lamarans' => $lamarans,
            'q' => $q,
            'status' => $status,
        ]);
    }

    public function downloadCv(Request $request, Lamaran $lamaran): StreamedResponse|BinaryFileResponse
    {
        $this->authorize('downloadCv', $lamaran);

        abort_unless(Storage::disk('local')->exists($lamaran->cv_path), 404);

        return Storage::disk('local')->download($lamaran->cv_path, $lamaran->cv_nama);
    }

    public function proses(Request $request, Lamaran $lamaran): RedirectResponse
    {
        $this->authorize('proses', $lamaran);

        return $this->ubahStatus($lamaran, Lamaran::STATUS_DIPROSES, 'Lamaran ditandai sedang diproses.');
    }

    public function terima(Request $request, Lamaran $lamaran): RedirectResponse
    {
        $this->authorize('terima', $lamaran);

        return $this->ubahStatus($lamaran, Lamaran::STATUS_DITERIMA, 'Lamaran telah diterima. Rekrutmen lowongan ditutup.');
    }

    public function tolak(Request $request, Lamaran $lamaran): RedirectResponse
    {
        $this->authorize('tolak', $lamaran);

        return $this->ubahStatus($lamaran, Lamaran::STATUS_DITOLAK, 'Lamaran telah ditolak.');
    }

    private function lowonganDariSlug(string $slug): Lowongan
    {
        $lowongan = Lowongan::with('user')->where('slug', $slug)->firstOrFail();
        abort_if($lowongan->dinonaktifkanOlehAdmin(), 404, 'Lowongan ini tidak tersedia.');
        abort_if($lowongan->user && ! $lowongan->user->aktif, 404, 'Lowongan ini tidak tersedia.');

        return $lowongan;
    }

    private function guardPengajuan(Request $request, Lowongan $lowongan): ?RedirectResponse
    {
        $user = $request->user();

        if ((int) $lowongan->user_id === (int) $user->id) {
            $redirect = $request->isMethod('post') ? back() : redirect()->route('jobs.show', $lowongan->slug);

            return $redirect->withErrors(['lamaran' => 'Anda tidak bisa melamar lowongan milik sendiri.']);
        }

        if ($lowongan->dinonaktifkanOlehAdmin()) {
            abort(404, 'Lowongan ini tidak tersedia.');
        }

        if (! $lowongan->bisaDilamar()) {
            $redirect = $request->isMethod('post') ? back() : redirect()->route('jobs.show', $lowongan->slug);

            return $redirect->withErrors(['lamaran' => 'Lowongan ini tidak sedang menerima lamaran.']);
        }

        $sudahMelamar = Lamaran::where('user_id', $user->id)
            ->where('lowongan_id', $lowongan->id)
            ->exists();

        if ($sudahMelamar) {
            return redirect()->route('jobs.show', $lowongan->slug)->withErrors(['lamaran' => 'Anda sudah pernah melamar lowongan ini.']);
        }

        return null;
    }

    private function ubahStatus(Lamaran $lamaran, string $status, string $pesanSukses): RedirectResponse
    {
        $pesanError = DB::transaction(function () use ($lamaran, $status): ?string {
            $terkunci = Lamaran::whereKey($lamaran->id)->lockForUpdate()->firstOrFail();
            $statusSebelumnya = (string) $terkunci->status;

            if ($statusSebelumnya === $status) {
                return 'Status lamaran sudah diperbarui.';
            }

            if ($status !== Lamaran::STATUS_DITOLAK && $terkunci->lowongan?->dinonaktifkanOlehAdmin()) {
                return 'Lowongan ini telah dinonaktifkan oleh administrator. Lamaran yang sudah masuk hanya dapat ditolak.';
            }

            if (! $terkunci->bisaTransisiKe($status)) {
                $label = Lamaran::labelStatus()[$statusSebelumnya] ?? $statusSebelumnya;

                return $terkunci->adalahStatusAkhir()
                    ? "Lamaran sudah berstatus {$label} dan tidak dapat diubah lagi."
                    : "Perubahan status dari {$label} tidak diizinkan.";
            }

            $terkunci->update([
                'status' => $status,
                'direspon_at' => now(),
            ]);

            // PBI-040: menerima kandidat menutup rekrutmen otomatis memakai logika PBI-028.
            if ($status === Lamaran::STATUS_DITERIMA) {
                $lowongan = Lowongan::whereKey($terkunci->lowongan_id)->lockForUpdate()->firstOrFail();
                if ($lowongan->status === Lowongan::STATUS_AKTIF) {
                    $lowongan->tutupRekrutmen();
                }
            }

            $terkunci->user?->notify(new LamaranDirespon(
                $terkunci->fresh(['lowongan']),
                $statusSebelumnya,
                $status,
            ));

            return null;
        });

        if ($pesanError !== null) {
            return back()->withErrors(['status' => $pesanError]);
        }

        return back()->with('sukses', $pesanSukses);
    }

    private function hapusCv(?string $path): void
    {
        if ($path && Storage::disk('local')->exists($path)) {
            Storage::disk('local')->delete($path);
        }
    }

    private function pelanggaranUnik(QueryException $e): bool
    {
        $sqlState = (string) ($e->errorInfo[0] ?? $e->getCode());
        $driverCode = (int) ($e->errorInfo[1] ?? 0);

        return $sqlState === '23000' || $sqlState === '23505' || $driverCode === 1062 || $driverCode === 19;
    }
}
