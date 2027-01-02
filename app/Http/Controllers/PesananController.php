<?php

namespace App\Http\Controllers;

use App\Http\Requests\TolakPesananRequest;
use App\Models\Pesanan;
use App\Models\MasterKategori;
use App\Models\ProfilJasa;
use App\Support\MasterData;
use App\Models\User;
use App\Notifications\PesananBaruMasuk;
use App\Notifications\PesananDibatalkanPenyedia;
use App\Notifications\PesananDirespon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PesananController extends Controller
{
    /** Form pemesanan jasa dari POV pemesan. */
    public function create(Request $request, string $slug): View|RedirectResponse
    {
        $service = $this->resolveServiceBySlug($slug);
        abort_unless($service, 404);

        $pemesan = $request->user();
        $penyedia = User::with('profilJasa')->findOrFail($service['penyedia_id']);
        $profil = $penyedia->profilJasa;

        if ((int) $penyedia->id === (int) $pemesan->id) {
            return redirect()->route('services.show', $slug)->withErrors(['jasa' => 'Tidak bisa memesan jasa milik sendiri.']);
        }
        if ($pemesan->punyaJasaAktif()) {
            return redirect()->route('services.show', $slug)->withErrors(['jasa' => 'Nonaktifkan profil jasa Anda terlebih dahulu untuk memesan jasa orang lain.']);
        }
        abort_unless($profil && $penyedia->aktif && ! $profil->dinonaktifkanOlehAdmin() && $profil->aktif && $profil->tersedia, 404, 'Profil jasa ini tidak tersedia.');

        $kategori = collect($profil->kategori ?? [])->values()->all();
        $kategoriDipilih = old('kategori', count($kategori) === 1 ? $kategori : []);

        return view('pesanan.create', [
            'service' => $service,
            'penyedia' => $penyedia,
            'profil' => $profil,
            'kategori' => $kategori,
            'kategoriDipilih' => is_array($kategoriDipilih) ? $kategoriDipilih : [],
            'butuhTitikAntar' => Pesanan::butuhTitikAntar(is_array($kategoriDipilih) ? $kategoriDipilih : []),
        ]);
    }

    /** Buat pesanan baru, dengan pembatasan peran penyedia/pelanggan. */
    public function store(Request $request): RedirectResponse
    {
        $penyediaId = $request->integer('penyedia_id');
        $profilCek = User::with('profilJasa')->find($penyediaId)?->profilJasa;
        $kategoriPenyedia = collect($profilCek?->kategori ?? [])->values()->all();
        $kategoriDipilih = array_values(array_unique(array_filter((array) $request->input('kategori', []), 'is_string')));
        $butuhTitikAntar = Pesanan::butuhTitikAntar($kategoriDipilih);

        $data = $request->validate([
            'penyedia_id' => ['required', 'integer', 'exists:users,id'],
            'slug' => ['required', 'string'],
            'nama_pemesan' => ['required', 'string', 'max:255'],
            'nomor_telepon' => ['required', 'string', 'max:30', 'regex:/^[0-9+\-\s()]{8,20}$/'],
            'email_pemesan' => ['required', 'email', 'max:255'],
            'domisili_pemesan' => ['required', 'string', 'max:255', Rule::in(MasterData::kecamatan())],
            'kategori' => ['required', 'array', 'min:1'],
            'kategori.*' => ['required', 'string', Rule::in($kategoriPenyedia)],
            'titik_ambil' => ['required', 'string', 'max:1000'],
            'titik_antar' => array_merge($butuhTitikAntar ? ['required'] : ['nullable'], ['string', 'max:1000']),
            'tanggal_mulai' => ['required', 'date', 'after_or_equal:today'],
            'perkiraan_durasi' => ['required', 'string', Rule::in(['<1 jam', '1-2 jam', '2-4 jam', 'seharian', '>1 hari'])],
            'catatan_tambahan' => ['nullable', 'string', 'max:1000'],
        ], [
            'nomor_telepon.regex' => 'Format nomor telepon tidak valid.',
            'kategori.required' => 'Pilih minimal satu jenis bantuan.',
            'kategori.min' => 'Pilih minimal satu jenis bantuan.',
            'kategori.*.in' => 'Jenis bantuan yang dipilih tidak tersedia pada layanan penyedia ini.',
            'titik_antar.required' => 'Titik antar wajib diisi untuk Antar Jemput, Titip Beli, atau Antar Barang.',
        ]);

        $pemesan = $request->user();
        $penyedia = User::with('profilJasa')->findOrFail($data['penyedia_id']);
        $profil = $penyedia->profilJasa;

        if ((int) $penyedia->id === (int) $pemesan->id) {
            return back()->withErrors(['jasa' => 'Tidak bisa memesan jasa milik sendiri.'])->withInput();
        }

        abort_unless($profil && $penyedia->aktif && ! $profil->dinonaktifkanOlehAdmin() && $profil->aktif && $profil->tersedia, 404, 'Profil jasa ini tidak tersedia.');

        if ($pemesan->punyaJasaAktif()) {
            return back()->withErrors(['jasa' => 'Nonaktifkan profil jasa Anda terlebih dahulu untuk memesan jasa orang lain.'])->withInput();
        }

        // Simpan hanya kategori yang dipilih pemesan (sudah tervalidasi milik penyedia).
        $jenisBantuan = array_values(array_unique($data['kategori']));
        $titikAntar = $butuhTitikAntar ? ($data['titik_antar'] ?? null) : null;

        $pesanan = Pesanan::create([
            'pelanggan_id' => $pemesan->id,
            'penyedia_id' => $penyedia->id,
            'nama_pemesan' => $data['nama_pemesan'],
            'email_pemesan' => $data['email_pemesan'],
            'nomor_telepon' => $data['nomor_telepon'],
            'domisili_pemesan' => $data['domisili_pemesan'],
            'alamat_lengkap' => $data['titik_ambil'],
            'titik_ambil' => $data['titik_ambil'],
            'titik_antar' => $titikAntar,
            'tanggal_mulai' => $data['tanggal_mulai'],
            'perkiraan_durasi' => $data['perkiraan_durasi'],
            'jenis_bantuan' => $jenisBantuan,
            'catatan_tambahan' => $data['catatan_tambahan'] ?? null,
            'judul' => 'Pesan jasa: '.$profil->nama_profil,
            'deskripsi' => $data['catatan_tambahan'] ?? null,
            'harga' => $profil->tarif,
            'status' => Pesanan::STATUS_MENUNGGU,
        ]);

        $penyedia->notify(new PesananBaruMasuk($pesanan->load('pelanggan')));

        return redirect()->route('pesanan.show', $pesanan)
            ->with('sukses', 'Pesanan berhasil dibuat.');
    }

    private function resolveServiceBySlug(string $slug): ?array
    {
        $profilJasa = ProfilJasa::tampilDiKatalog()->with('user')->get();
        $slugCounts = [];
        foreach ($profilJasa as $profil) {
            $base = Str::slug($profil->user?->name ?? 'penyedia');
            $slugCounts[$base] = ($slugCounts[$base] ?? 0) + 1;
        }

        foreach ($profilJasa as $profil) {
            $user = $profil->user;
            $base = Str::slug($user?->name ?? 'penyedia');
            $candidate = ($slugCounts[$base] ?? 0) > 1 ? $base.'-'.$profil->user_id : $base;
            if ($candidate !== $slug) continue;

            return [
                'slug' => $slug,
                'name' => $profil->nama_profil,
                'district' => $user->domisili ?? '-',
                'category' => collect($profil->kategori ?? [])->map(fn (string $nilai) => MasterData::labelKategori(MasterKategori::GRUP_JASA, $nilai))->implode(', '),
                'description' => $profil->deskripsi ?? '',
                'price' => 'Rp'.number_format($profil->tarif, 0, ',', '.'),
                'penyedia_id' => $profil->user_id,
                'tersedia' => (bool) $profil->tersedia,
            ];
        }

        return null;
    }

    /** Riwayat pesanan lama dialihkan ke tampilan POV pemesan. */
    public function riwayat(Request $request): RedirectResponse
    {
        return redirect()->route('dashboard.pesanan.riwayat', $request->only('status'));
    }

    /** Detail satu pesanan, hanya untuk pelanggan atau penyedia yang terlibat. */
    public function show(Request $request, Pesanan $pesanan): View
    {
        $this->authorize('view', $pesanan);

        $pesanan->load(['pelanggan', 'penyedia.profilJasa']);
        $userId = (int) $request->user()->id;
        $profilPenyedia = $pesanan->penyedia->profilJasa;

        // Membuka detail menandai notifikasi terkait sebagai sudah dibaca (1 query, hanya milik user login).
        $request->user()
            ->unreadNotifications()
            ->where('data->pesanan_id', $pesanan->id)
            ->update(['read_at' => now()]);

        return view('pesanan.show', [
            'pesanan' => $pesanan,
            'bisaSelesaikan' => (int) $pesanan->penyedia_id === $userId
                && $pesanan->bisaDiselesaikan(),
            'bisaTerima' => (int) $pesanan->penyedia_id === $userId
                && $pesanan->bisaDiterima()
                && $profilPenyedia
                && ! $profilPenyedia->dinonaktifkanOlehAdmin(),
            'bisaTolak' => (int) $pesanan->penyedia_id === $userId
                && $pesanan->bisaDitolak(),
            'bisaBatalkan' => (int) $pesanan->pelanggan_id === $userId
                && $pesanan->bisaDibatalkan(),
        ]);
    }

    /** Penyedia menerima pesanan menunggu, pesanan diproses dan profil jadi tidak tersedia. */
    public function terima(Request $request, Pesanan $pesanan): RedirectResponse
    {
        $this->authorize('terima', $pesanan);

        DB::transaction(function () use ($pesanan, $request) {
            $terkunci = Pesanan::whereKey($pesanan->id)->lockForUpdate()->firstOrFail();

            if (! $terkunci->bisaDiterima()) {
                throw ValidationException::withMessages([
                    'status' => 'Hanya pesanan berstatus "menunggu" yang bisa diterima.',
                ]);
            }

            $penyedia = $request->user();
            // Kunci baris profil agar dua transaksi tidak sama-sama membaca
            // "tersedia" sebelum salah satu menulisnya menjadi false.
            $profil = $penyedia->profilJasa()->lockForUpdate()->first();

            if ($profil && $profil->dinonaktifkanOlehAdmin()) {
                throw ValidationException::withMessages([
                    'jasa' => 'Profil jasa Anda telah dinonaktifkan oleh administrator sehingga pesanan tidak dapat diterima.',
                ]);
            }

            if (! $profil || ! $profil->aktif) {
                throw ValidationException::withMessages([
                    'jasa' => 'Aktifkan profil jasa Anda terlebih dahulu untuk menerima pesanan.',
                ]);
            }

            $sibuk = Pesanan::where('penyedia_id', $penyedia->id)
                ->where('status', Pesanan::STATUS_DIPROSES)
                ->exists();
            if ($sibuk) {
                throw ValidationException::withMessages([
                    'status' => 'Selesaikan pesanan yang sedang diproses terlebih dahulu.',
                ]);
            }

            if (! $profil->tersedia) {
                throw ValidationException::withMessages([
                    'jasa' => 'Profil jasa Anda sedang tidak tersedia.',
                ]);
            }

            $statusSebelumnya = (string) $terkunci->status;
            $terkunci->update([
                'status' => Pesanan::STATUS_DIPROSES,
                'direspon_pada' => now(),
            ]);
            // Tandai bahwa ketidaktersediaan berasal dari pesanan ini, bukan
            // pilihan manual penyedia di halaman edit profil.
            $profil->update([
                'tersedia' => false,
                'ditahan_pesanan' => true,
            ]);

            $terkunci->pelanggan->notify(new PesananDirespon(
                $terkunci->fresh(),
                Pesanan::STATUS_DIPROSES,
                $statusSebelumnya,
            ));
        });

        return back()->with('sukses', 'Pesanan diterima dan sedang diproses. Profil jasa Anda sementara tidak tersedia.');
    }

    /** Penyedia menolak pesanan menunggu beserta alasannya. */
    public function tolak(TolakPesananRequest $request, Pesanan $pesanan): RedirectResponse
    {
        $this->authorize('tolak', $pesanan);

        DB::transaction(function () use ($request, $pesanan) {
            $terkunci = Pesanan::whereKey($pesanan->id)->lockForUpdate()->firstOrFail();

            if (! $terkunci->bisaDitolak()) {
                throw ValidationException::withMessages([
                    'status' => 'Hanya pesanan berstatus "menunggu" yang bisa ditolak.',
                ]);
            }

            $statusSebelumnya = (string) $terkunci->status;
            $terkunci->update([
                'status' => Pesanan::STATUS_DITOLAK,
                'alasan_penolakan' => $request->input('alasan'),
                'catatan_penyelesaian' => null,
                'direspon_pada' => now(),
            ]);

            $terkunci->pelanggan->notify(new PesananDirespon(
                $terkunci->fresh(),
                Pesanan::STATUS_DITOLAK,
                $statusSebelumnya,
            ));
        });

        return back()->with('sukses', 'Pesanan ditolak.');
    }

    /** Pelanggan membatalkan pesanan yang belum diterima penyedia. */
    public function batalkan(Request $request, Pesanan $pesanan): RedirectResponse
    {
        $this->authorize('batalkan', $pesanan);

        DB::transaction(function () use ($pesanan) {
            $terkunci = Pesanan::whereKey($pesanan->id)->lockForUpdate()->firstOrFail();

            if (! $terkunci->bisaDibatalkan()) {
                throw ValidationException::withMessages([
                    'status' => 'Pesanan yang sudah diterima/diproses tidak bisa dibatalkan.',
                ]);
            }

            $statusSebelumnya = (string) $terkunci->status;
            $terkunci->update([
                'status' => Pesanan::STATUS_DIBATALKAN,
                'catatan_penyelesaian' => 'Dibatalkan oleh pelanggan.',
            ]);

            $terkunci->pelanggan->notify(new PesananDirespon(
                $terkunci->fresh(),
                Pesanan::STATUS_DIBATALKAN,
                $statusSebelumnya,
            ));

            $terkunci->penyedia->notify(new PesananDibatalkanPenyedia($terkunci->fresh('pelanggan')));
        });

        return back()->with('sukses', 'Pesanan dibatalkan.');
    }

    /** Penyedia menandai pesanan berstatus "diproses" menjadi "selesai". */
    public function selesaikan(Request $request, Pesanan $pesanan): RedirectResponse
    {
        $this->authorize('selesaikan', $pesanan);

        $data = $request->validate([
            'catatan_penyelesaian' => ['nullable', 'string', 'max:500'],
        ]);

        DB::transaction(function () use ($data, $pesanan, $request) {
            $terkunci = Pesanan::whereKey($pesanan->id)->lockForUpdate()->firstOrFail();

            if (! $terkunci->bisaDiselesaikan()) {
                throw ValidationException::withMessages([
                    'status' => 'Hanya pesanan berstatus "diproses" yang bisa diselesaikan.',
                ]);
            }

            $statusSebelumnya = (string) $terkunci->status;
            $terkunci->update([
                'status' => Pesanan::STATUS_SELESAI,
                'catatan_penyelesaian' => $data['catatan_penyelesaian'] ?? null,
                'selesai_pada' => now(),
            ]);

            $terkunci->pelanggan->notify(new PesananDirespon(
                $terkunci->fresh(),
                Pesanan::STATUS_SELESAI,
                $statusSebelumnya,
            ));

            $masihAdaProses = Pesanan::where('penyedia_id', $request->user()->id)
                ->where('status', Pesanan::STATUS_DIPROSES)
                ->exists();
            if (! $masihAdaProses) {
                // Kunci profil sebelum menulis ulang status ketersediaannya.
                // Hanya pulihkan jika profil aktif dan ketidaktersediaannya
                // memang disebabkan oleh pesanan, bukan pilihan manual.
                $profil = $request->user()->profilJasa()->lockForUpdate()->first();
                if ($profil && $profil->aktif && ! $profil->tersedia && $profil->ditahan_pesanan) {
                    $profil->update([
                        'tersedia' => true,
                        'ditahan_pesanan' => false,
                    ]);
                }
            }
        });

        return redirect()
            ->route('dashboard.permintaan.riwayat')
            ->with('sukses', 'Pesanan berhasil ditandai selesai.');
    }

    /** POV Pemesan: pesanan jasa dalam proses. */
    public function pesananProses(Request $request): View
    {
        $pesanan = Pesanan::where('pelanggan_id', $request->user()->id)
            ->whereIn('status', [Pesanan::STATUS_MENUNGGU, Pesanan::STATUS_DIPROSES])
            ->with(['penyedia.profilJasa'])
            ->latest('updated_at')
            ->paginate(10);

        return view('dashboard.pesanan-proses', compact('pesanan'));
    }

    /** POV Pemesan: riwayat pesanan jasa. */
    public function pesananRiwayat(Request $request): View
    {
        $pesanan = Pesanan::where('pelanggan_id', $request->user()->id)
            ->riwayat()
            ->with(['penyedia.profilJasa'])
            ->latest('updated_at')
            ->paginate(10);

        return view('dashboard.pesanan-riwayat', compact('pesanan'));
    }

    /** POV Penyedia: permintaan jasa masuk dalam proses. */
    public function permintaanProses(Request $request): View
    {
        $pesanan = Pesanan::where('penyedia_id', $request->user()->id)
            ->whereIn('status', [Pesanan::STATUS_MENUNGGU, Pesanan::STATUS_DIPROSES])
            ->with(['pelanggan'])
            ->latest('updated_at')
            ->paginate(10);

        return view('dashboard.permintaan-proses', compact('pesanan'));
    }

    /** POV Penyedia: riwayat permintaan jasa masuk. */
    public function permintaanRiwayat(Request $request): View
    {
        $pesanan = Pesanan::where('penyedia_id', $request->user()->id)
            ->riwayat()
            ->with(['pelanggan'])
            ->latest('updated_at')
            ->paginate(10);

        return view('dashboard.permintaan-riwayat', compact('pesanan'));
    }
}
