@extends('layouts.app')

@section('title', 'Dashboard Admin — ASKARSA')

@section('content')
<section class="container-app py-8">
    <p class="text-xs text-slate-400">Admin / Ringkasan</p>
    <h1 class="mt-2 text-3xl font-black text-askarsa-ink">Dashboard Admin</h1>
    <p class="muted mt-1 text-sm">Pantau akun, profil jasa, lowongan, dan antrean laporan secara real-time.</p>

    <div class="mt-6 grid gap-6 lg:grid-cols-[230px_minmax(0,1fr)]">
        @include('components.admin-sidebar')

        <div class="min-w-0 space-y-6">
            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                <div class="card">
                    <p class="muted text-xs">Jumlah Akun</p>
                    <p class="mt-2 text-3xl font-black text-askarsa-ink">{{ $jumlahAkun }}</p>
                </div>
                <div class="card">
                    <p class="muted text-xs">Profil Jasa</p>
                    <p class="mt-2 text-3xl font-black text-askarsa-ink">{{ $jumlahProfilJasa }}</p>
                </div>
                <div class="card">
                    <p class="muted text-xs">Lowongan</p>
                    <p class="mt-2 text-3xl font-black text-askarsa-ink">{{ $jumlahLowongan }}</p>
                </div>
            </div>

            <div class="card">
                <h2 class="text-lg font-bold text-askarsa-ink">Laporan per Status</h2>
                <div class="mt-4 grid gap-3 sm:grid-cols-3">
                    @php
                        $kartuStatus = [
                            \App\Models\Laporan::STATUS_MENUNGGU => ['Menunggu Pemeriksaan', 'bg-amber-100 text-amber-800'],
                            \App\Models\Laporan::STATUS_SEDANG_DITINJAU => ['Sedang Ditinjau', 'bg-blue-100 text-blue-800'],
                            \App\Models\Laporan::STATUS_SELESAI => ['Selesai', 'bg-emerald-100 text-emerald-800'],
                        ];
                    @endphp
                    @foreach ($kartuStatus as $status => [$label, $warna])
                        <a href="{{ route('admin.reports', ['status' => $status]) }}" class="rounded-xl border border-slate-100 p-4 hover:bg-slate-50">
                            <span class="inline-flex rounded-full px-3 py-1 text-xs font-semibold {{ $warna }}">{{ $label }}</span>
                            <p class="mt-3 text-3xl font-black text-askarsa-ink">{{ $laporanPerStatus[$status] }}</p>
                        </a>
                    @endforeach
                </div>
            </div>

            <div class="grid gap-6 xl:grid-cols-2">
                <div class="card overflow-x-auto">
                    <div class="flex items-center justify-between gap-3">
                        <h2 class="text-lg font-bold text-askarsa-ink">Laporan Terbaru</h2>
                        <a href="{{ route('admin.reports') }}" class="text-xs font-semibold text-askarsa hover:underline">Lihat semua →</a>
                    </div>
                    <table class="mt-4 w-full min-w-[420px] text-left text-sm">
                        <thead class="bg-slate-50 text-xs text-slate-500"><tr>
                            <th class="p-3">Objek</th><th class="p-3">Status</th><th class="p-3">Tanggal</th>
                        </tr></thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($laporanTerbaru as $item)
                                <tr>
                                    <td class="p-3">
                                        <a class="font-semibold text-askarsa hover:underline" href="{{ route('admin.report-detail', $item) }}">{{ $item->labelObjek() }}</a>
                                        <p class="text-xs text-slate-400">{{ $item->labelKategori() }}</p>
                                    </td>
                                    <td class="p-3"><span class="pill">{{ $item->labelStatus() }}</span></td>
                                    <td class="p-3 text-xs text-slate-500">{{ $item->created_at?->translatedFormat('d M Y') }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="p-6 text-center text-sm text-slate-500">Belum ada laporan.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="card overflow-x-auto">
                    <h2 class="text-lg font-bold text-askarsa-ink">Tindakan Moderasi Terbaru</h2>
                    <table class="mt-4 w-full min-w-[420px] text-left text-sm">
                        <thead class="bg-slate-50 text-xs text-slate-500"><tr>
                            <th class="p-3">Objek</th><th class="p-3">Aksi</th><th class="p-3">Admin</th><th class="p-3">Alasan</th>
                        </tr></thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($moderasiTerbaru as $log)
                                <tr>
                                    <td class="p-3">
                                        <p class="font-semibold">{{ $log->objek?->nama_profil ?? $log->objek?->judul ?? 'Objek' }}</p>
                                        <p class="text-xs text-slate-400">{{ $log->created_at?->translatedFormat('d M Y, H:i') }}</p>
                                    </td>
                                    <td class="p-3 text-xs">{{ $log->aksi === \App\Models\ModerasiLog::AKSI_NONAKTIFKAN ? 'Nonaktifkan' : 'Aktifkan kembali' }}</td>
                                    <td class="p-3 text-xs text-slate-500">{{ $log->admin?->name ?? '-' }}</td>
                                    <td class="p-3 text-xs text-slate-600">{{ $log->alasan }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="p-6 text-center text-sm text-slate-500">Belum ada tindakan moderasi.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
