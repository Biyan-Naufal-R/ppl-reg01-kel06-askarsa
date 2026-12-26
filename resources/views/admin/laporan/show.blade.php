@php
    $statusBerikutnya = match ($laporan->status) {
        \App\Models\Laporan::STATUS_MENUNGGU => \App\Models\Laporan::STATUS_SEDANG_DITINJAU,
        \App\Models\Laporan::STATUS_SEDANG_DITINJAU => \App\Models\Laporan::STATUS_SELESAI,
        default => null,
    };
@endphp
@extends('layouts.app')

@section('title', 'Detail Laporan — ASKARSA Admin')

@section('content')
<section class="container-app py-8">
    <p class="text-xs text-slate-400">Admin / Laporan & Moderasi / Detail</p>
    <div class="mt-2 flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-3xl font-black text-askarsa-ink">Detail Laporan</h1>
        <a href="{{ route('admin.reports') }}" class="btn-secondary !px-4 !py-2 !text-sm">Kembali ke Antrean</a>
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-[230px_minmax(0,1fr)]">
        @include('components.admin-sidebar')

        <div class="min-w-0 space-y-6">
            <div class="card">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <p class="text-xs text-slate-400">{{ $laporan->objek_type === 'profil_jasa' ? 'Profil Jasa' : 'Lowongan' }}</p>
                        <h2 class="text-xl font-bold text-askarsa-ink">{{ $laporan->labelObjek() }}</h2>
                    </div>
                    <span class="pill">{{ $laporan->labelStatus() }}</span>
                </div>

                <dl class="mt-6 grid gap-5 sm:grid-cols-2">
                    <div><dt class="text-xs text-slate-400">Kategori</dt><dd class="mt-1 font-medium">{{ $laporan->labelKategori() }}</dd></div>
                    <div><dt class="text-xs text-slate-400">Pelapor</dt><dd class="mt-1 font-medium">{{ $laporan->pelapor?->name ?? '-' }}</dd></div>
                    <div><dt class="text-xs text-slate-400">Tanggal Lapor</dt><dd class="mt-1 font-medium">{{ $laporan->created_at?->translatedFormat('d M Y, H:i') }}</dd></div>
                    <div><dt class="text-xs text-slate-400">Bukti</dt>
                        <dd class="mt-1 font-medium">
                            @if ($laporan->bukti_path)
                                <a href="{{ route('laporan.bukti', $laporan) }}" class="font-bold text-askarsa hover:underline">Buka / Unduh Bukti →</a>
                                <p class="text-xs text-slate-400">{{ $laporan->bukti_nama }}</p>
                            @else
                                <span class="text-slate-400">Tidak ada bukti terlampir</span>
                            @endif
                        </dd>
                    </div>
                    <div class="sm:col-span-2"><dt class="text-xs text-slate-400">Penjelasan</dt><dd class="mt-1 whitespace-pre-line font-medium">{{ $laporan->penjelasan }}</dd></div>
                </dl>
            </div>

            <div class="grid gap-6 xl:grid-cols-2">
                <div class="card">
                    <h2 class="text-lg font-bold text-askarsa-ink">Ubah Status Pemeriksaan</h2>
                    <p class="muted mt-1 text-xs">Alur: Menunggu Pemeriksaan → Sedang Ditinjau → Selesai. Perubahan status tidak menonaktifkan konten otomatis.</p>
                    @if ($statusBerikutnya)
                        <form method="POST" action="{{ route('admin.laporan.status', $laporan) }}" class="mt-4 space-y-3">
                            @csrf
                            <input type="hidden" name="status" value="{{ $statusBerikutnya }}">
                            @error('status')<p class="text-xs text-red-600">{{ $message }}</p>@enderror
                            <button type="submit" class="btn-primary">Lanjutkan ke {{ config('laporan.status.'.$statusBerikutnya) }}</button>
                        </form>
                    @else
                        <p class="mt-4 rounded-lg bg-emerald-50 p-3 text-sm text-emerald-800">Laporan sudah berstatus Selesai.</p>
                    @endif
                </div>

                <div class="card">
                    <h2 class="text-lg font-bold text-askarsa-ink">Moderasi Konten</h2>
                    <p class="muted mt-1 text-xs">Hanya tersedia setelah laporan berstatus Selesai, dengan konfirmasi dan alasan. Riwayat pesanan/lamaran lama tetap tersimpan.</p>

                    @if ($objekDimoderasi)
                        <p class="mt-4 rounded-lg bg-amber-50 p-3 text-sm text-amber-900">Konten ini sudah dinonaktifkan oleh administrator.</p>
                    @elseif ($bisaModerasi)
                        <form method="POST" action="{{ route('admin.moderasi.nonaktifkan', $laporan) }}" class="mt-4 space-y-3" novalidate>
                            @csrf
                            <div>
                                <label class="field-label" for="alasan">Alasan moderasi *</label>
                                <textarea id="alasan" name="alasan" rows="3" class="mt-1 w-full rounded-lg border border-slate-200 p-3 text-sm" placeholder="Jelaskan pelanggaran yang ditemukan...">{{ old('alasan') }}</textarea>
                                @error('alasan')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                            </div>
                            <label class="flex items-start gap-2 text-sm">
                                <input type="checkbox" name="konfirmasi" value="1" class="mt-1" @checked(old('konfirmasi'))>
                                <span>Saya mengonfirmasi telah meninjau bukti dan menonaktifkan konten ini.</span>
                            </label>
                            @error('konfirmasi')<p class="text-xs text-red-600">{{ $message }}</p>@enderror
                            @error('objek')<p class="text-xs text-red-600">{{ $message }}</p>@enderror
                            <button type="submit" class="btn-primary !bg-red-600 hover:!bg-red-700">Nonaktifkan Konten</button>
                        </form>
                    @else
                        <p class="mt-4 rounded-lg bg-slate-50 p-3 text-sm text-slate-600">Selesaikan pemeriksaan laporan terlebih dahulu untuk membuka tindakan moderasi.</p>
                    @endif
                </div>
            </div>

            @if ($riwayatModerasi->isNotEmpty())
                <div class="card overflow-x-auto">
                    <h2 class="text-lg font-bold text-askarsa-ink">Riwayat Moderasi Objek Ini</h2>
                    <table class="mt-4 w-full min-w-[520px] text-left text-sm">
                        <thead class="bg-slate-50 text-xs text-slate-500"><tr>
                            <th class="p-3">Waktu</th><th class="p-3">Aksi</th><th class="p-3">Admin</th><th class="p-3">Alasan</th>
                        </tr></thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($riwayatModerasi as $log)
                                <tr>
                                    <td class="p-3 text-xs text-slate-500">{{ $log->created_at?->translatedFormat('d M Y, H:i') }}</td>
                                    <td class="p-3 text-xs font-semibold">{{ $log->aksi === \App\Models\ModerasiLog::AKSI_NONAKTIFKAN ? 'Nonaktifkan' : 'Aktifkan kembali' }}</td>
                                    <td class="p-3 text-xs">{{ $log->admin?->name ?? '-' }}</td>
                                    <td class="p-3 text-xs text-slate-600">{{ $log->alasan }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</section>
@endsection
