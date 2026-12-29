<?php

namespace App\Http\Controllers;

use App\Support\MasterData;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;

class AccountController extends Controller
{
    public function show(Request $request): View
    {
        return view('dashboard.profile', ['user' => $request->user()]);
    }

    public function edit(Request $request): View
    {
        return view('dashboard.edit-profile', ['user' => $request->user()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->isAdmin() && ($request->boolean('jasa_aktif')
            || $request->exists('nama_profil')
            || $request->exists('tarif')
            || $request->exists('kategori')
            || $request->exists('deskripsi')
            || $request->exists('tersedia'))) {
            abort(403, 'Administrator tidak dapat membuat atau mengaktifkan profil jasa.');
        }

        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'domisili' => ['required', 'string', 'max:255', Rule::in(MasterData::kecamatan())],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ];

        if ($request->filled('password')) {
            $rules['current_password'] = ['required', 'current_password'];
        }

        $jasaAktif = ! $user->isAdmin() && $request->boolean('jasa_aktif');
        $tersedia = $request->boolean('tersedia', true);

        if ($jasaAktif && $user->profilJasa()->where('dinonaktifkan_admin', true)->exists()) {
            return back()->withErrors([
                'jasa_aktif' => 'Profil jasa Anda telah dinonaktifkan oleh administrator dan tidak dapat diaktifkan kembali.',
            ])->withInput();
        }

        if ($jasaAktif) {
            $rules = array_merge($rules, [
                'nama_profil' => ['required', 'string', 'max:255'],
                'tarif' => ['required', 'integer', 'min:0'],
                'kategori' => ['required', 'array', 'min:1'],
                'kategori.*' => ['string', Rule::in(array_keys(MasterData::kategoriJasa()))],
                'deskripsi' => ['nullable', 'string', 'max:1000'],
                'tersedia' => ['required', 'boolean'],
            ]);
        }

        $validated = $request->validate($rules);

        $user->name = $validated['name'];
        $user->email = $validated['email'];
        $user->domisili = $validated['domisili'];

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        if (! empty($validated['password'])) {
            $user->password = $validated['password'];
        }

        $user->save();

        if ($jasaAktif) {
            // Query langsung agar relasi tidak ter-cache sebagai null ketika
            // profil baru saja dibuat pada request lain dengan instance user
            // yang sama.
            $profilSebelumnya = $user->profilJasa()->first();

            // Jika profil sedang ditahan karena ada pesanan diproses dan
            // penyedia menyimpan form tanpa mengubah ketersediaan (tetap
            // "tidak tersedia"), pertahankan penanda agar ketersediaan bisa
            // pulih otomatis saat pesanan selesai.
            $ditahanPesanan = $profilSebelumnya
                && $profilSebelumnya->aktif
                && $profilSebelumnya->ditahan_pesanan
                && ! $tersedia;

            $user->profilJasa()->updateOrCreate(
                ['user_id' => $user->id],
                [
                    'nama_profil' => $validated['nama_profil'],
                    'tarif' => $validated['tarif'],
                    'kategori' => $validated['kategori'],
                    'deskripsi' => $validated['deskripsi'] ?? null,
                    'aktif' => true,
                    'tersedia' => $tersedia,
                    'ditahan_pesanan' => $ditahanPesanan,
                ]
            );
        } elseif ($user->profilJasa && ! $user->isAdmin()) {
            $user->profilJasa->update(['aktif' => false]);
        }

        $request->session()->regenerate();

        return redirect()->route('dashboard.profile')
            ->with('status', 'Profil berhasil diperbarui.');
    }

    public function updateProfilePhoto(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'profile_photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $user = $request->user();
        $previousPhotoPath = $user->profile_photo_path;
        $photoPath = $validated['profile_photo']->store('profile-photos', 'public');

        if ($photoPath === false) {
            throw new RuntimeException('Foto profil gagal disimpan.');
        }

        $user->profile_photo_path = $photoPath;
        $user->save();

        if ($previousPhotoPath && ! Storage::disk('public')->delete($previousPhotoPath)) {
            Log::warning('Foto profil lama gagal dihapus setelah foto baru disimpan.', [
                'user_id' => $user->id,
                'path' => $previousPhotoPath,
            ]);
        }

        return redirect()->route('dashboard.edit-profile')
            ->with('status', 'Foto profil berhasil diperbarui.');
    }

    /** Sajikan foto profil langsung dari disk publik agar tidak bergantung pada symlink public/storage. */
    public function showProfilePhoto(Request $request): Response
    {
        $path = $request->user()->profile_photo_path;

        if (! $path || ! Storage::disk('public')->exists($path)) {
            abort(404);
        }

        return Storage::disk('public')->response($path, null, ['Cache-Control' => 'public, max-age=86400']);
    }

    public function destroyProfilePhoto(Request $request): RedirectResponse
    {
        $user = $request->user();
        $photoPath = $user->profile_photo_path;

        if ($photoPath && Storage::disk('public')->exists($photoPath)
            && ! Storage::disk('public')->delete($photoPath)) {
            return back()->withErrors([
                'profile_photo' => 'Foto profil gagal dihapus. Silakan coba lagi.',
            ]);
        }

        $user->profile_photo_path = null;
        $user->save();

        return redirect()->route('dashboard.edit-profile')
            ->with('status', 'Foto profil berhasil dihapus.');
    }
}
