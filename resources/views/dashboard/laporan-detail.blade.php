@extends('layouts.app')
@section('title', 'Detail Laporan — ASKARSA')
@section('content')
<section class="container-app py-8">
    <p class="text-xs text-slate-400">Beranda / Kelola Aktivitas / Laporan Saya / Detail</p>
    <div class="mt-2 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-3xl font-black text-askarsa-ink">Detail Laporan</h1>
            <p class="mt-1 text-sm text-slate-500">Lihat alasan, bukti, dan status terbaru laporan Anda.</p>
        </div>
        <a href="{{ route('dashboard.reports') }}" class="btn-secondary !px-4 !py-2 !text-sm">Kembali ke Laporan Saya</a>
    </div>

    @php
        $badge = match($laporan->status) {
            \App\Models\Laporan::STATUS_SELESAI => 'bg-emerald-100 text-emerald-700',
            \App\Models\Laporan::STATUS_SEDANG_DITINJAU => 'bg-blue-100 text-blue-700',
            default => 'bg-amber-100 text-amber-800',
        };
    @endphp

    <article class="mt-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <p class="text-xs text-slate-400">{{ $laporan->objek_type === 'profil_jasa' ? 'Profil Jasa' : 'Lowongan' }}</p>
                <h2 class="text-xl font-bold text-askarsa-ink">{{ $laporan->labelObjek() }}</h2>
            </div>
            <span class="inline-flex w-fit rounded-full px-3 py-1 text-xs font-semibold {{ $badge }}">{{ $laporan->labelStatus() }}</span>
        </div>

        <dl class="mt-6 grid gap-5 text-sm sm:grid-cols-2">
            <div>
                <dt class="text-slate-400">Tanggal Lapor</dt>
                <dd class="mt-1 font-medium text-askarsa-ink">{{ $laporan->created_at?->translatedFormat('d M Y, H:i') }}</dd>
            </div>
            <div>
                <dt class="text-slate-400">Kategori</dt>
                <dd class="mt-1 font-medium text-askarsa-ink">{{ $laporan->labelKategori() }}</dd>
            </div>
            <div class="sm:col-span-2">
                <dt class="text-slate-400">Alasan / Penjelasan</dt>
                <dd class="mt-1 whitespace-pre-line font-medium text-askarsa-ink">{{ $laporan->penjelasan }}</dd>
            </div>
            <div>
                <dt class="text-slate-400">Status Terbaru</dt>
                <dd class="mt-1 font-medium text-askarsa-ink">{{ $laporan->labelStatus() }}</dd>
            </div>
            <div>
                <dt class="text-slate-400">Bukti Pendukung</dt>
                <dd class="mt-2">
                    @if ($laporan->bukti_path)
                        <a href="{{ route('laporan.bukti', $laporan) }}" class="btn-outline !px-4 !py-2 !text-sm">Lihat / Unduh Bukti</a>
                        <p class="mt-2 text-xs text-slate-500">{{ $laporan->bukti_nama }}</p>
                    @else
                        <p class="font-medium text-slate-500">Tidak ada bukti dilampirkan.</p>
                    @endif
                </dd>
            </div>
        </dl>
    </article>
</section>
@endsection
