@extends('layouts.app')

@section('title', 'Konten Dinonaktifkan — ASKARSA Admin')

@section('content')
<section class="container-app py-8">
    <p class="text-xs text-slate-400">Admin / Konten</p>
    <h1 class="mt-2 text-3xl font-black text-askarsa-ink">Konten Dinonaktifkan</h1>
    <p class="muted mt-1 text-sm">Daftar profil jasa dan lowongan yang dinonaktifkan oleh Admin beserta jejak tindakannya.</p>

    <div class="mt-6 grid gap-6 lg:grid-cols-[230px_minmax(0,1fr)]">
        @include('components.admin-sidebar')

        <div class="min-w-0 space-y-6">
            <div class="card overflow-x-auto">
                <h2 class="text-lg font-bold">Profil Jasa ({{ $profilDimoderasi->count() }})</h2>
                <table class="mt-4 w-full min-w-[520px] text-left text-sm">
                    <thead class="bg-slate-50 text-xs text-slate-500"><tr>
                        <th class="p-3">Nama Profil</th><th class="p-3">Pemilik</th><th class="p-3">Tindakan</th>
                    </tr></thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($profilDimoderasi as $profil)
                            <tr>
                                <td class="p-3 font-semibold">{{ $profil->nama_profil }}</td>
                                <td class="p-3 text-xs text-slate-500">{{ $profil->user?->name ?? '-' }}</td>
                                <td class="p-3">
                                    <form method="POST" action="{{ route('admin.moderasi.aktifkan-kembali', ['jenis' => 'profil-jasa', 'id' => $profil->id]) }}" class="flex flex-wrap items-center gap-2">
                                        @csrf
                                        <input type="text" name="alasan" required minlength="10" placeholder="Alasan pemulihan" class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs">
                                        <label class="flex items-center gap-1 text-xs"><input type="checkbox" name="konfirmasi" value="1" required> Konfirmasi</label>
                                        <button type="submit" class="btn-outline !px-3 !py-1.5 !text-xs">Aktifkan Kembali</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="p-6 text-center text-sm text-slate-500">Tidak ada profil jasa yang dimoderasi.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="card overflow-x-auto">
                <h2 class="text-lg font-bold">Lowongan ({{ $lowonganDimoderasi->count() }})</h2>
                <table class="mt-4 w-full min-w-[520px] text-left text-sm">
                    <thead class="bg-slate-50 text-xs text-slate-500"><tr>
                        <th class="p-3">Judul</th><th class="p-3">Pemilik</th><th class="p-3">Tindakan</th>
                    </tr></thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($lowonganDimoderasi as $lowongan)
                            <tr>
                                <td class="p-3 font-semibold">{{ $lowongan->judul }}</td>
                                <td class="p-3 text-xs text-slate-500">{{ $lowongan->user?->name ?? '-' }}</td>
                                <td class="p-3">
                                    <form method="POST" action="{{ route('admin.moderasi.aktifkan-kembali', ['jenis' => 'lowongan', 'id' => $lowongan->id]) }}" class="flex flex-wrap items-center gap-2">
                                        @csrf
                                        <input type="text" name="alasan" required minlength="10" placeholder="Alasan pemulihan" class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs">
                                        <label class="flex items-center gap-1 text-xs"><input type="checkbox" name="konfirmasi" value="1" required> Konfirmasi</label>
                                        <button type="submit" class="btn-outline !px-3 !py-1.5 !text-xs">Aktifkan Kembali</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="p-6 text-center text-sm text-slate-500">Tidak ada lowongan yang dimoderasi.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="card overflow-x-auto">
                <h2 class="text-lg font-bold">Log Moderasi</h2>
                <table class="mt-4 w-full min-w-[620px] text-left text-sm">
                    <thead class="bg-slate-50 text-xs text-slate-500"><tr>
                        <th class="p-3">Waktu</th><th class="p-3">Objek</th><th class="p-3">Aksi</th><th class="p-3">Admin</th><th class="p-3">Alasan</th>
                    </tr></thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($riwayat as $log)
                            <tr>
                                <td class="p-3 text-xs text-slate-500">{{ $log->created_at?->translatedFormat('d M Y, H:i') }}</td>
                                <td class="p-3 text-xs font-semibold">{{ $log->objek?->nama_profil ?? $log->objek?->judul ?? 'Objek' }}</td>
                                <td class="p-3 text-xs">{{ $log->aksi === \App\Models\ModerasiLog::AKSI_NONAKTIFKAN ? 'Nonaktifkan' : 'Aktifkan kembali' }}</td>
                                <td class="p-3 text-xs">{{ $log->admin?->name ?? '-' }}</td>
                                <td class="p-3 text-xs text-slate-600">{{ $log->alasan }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="p-6 text-center text-sm text-slate-500">Belum ada log moderasi.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</section>
@endsection
