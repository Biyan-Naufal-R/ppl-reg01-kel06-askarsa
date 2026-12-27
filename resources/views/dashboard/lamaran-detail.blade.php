@extends('layouts.app')
@section('title', 'Detail Lamaran - ASKARSA')
@section('content')
@php
    $warna = \App\Models\Lamaran::warnaStatus()[$lamaran->status] ?? 'bg-slate-100 text-slate-600';
    $labelStatus = \App\Models\Lamaran::labelStatus()[$lamaran->status] ?? $lamaran->status;
@endphp
<section class="container-app py-8">
    <p class="text-xs text-slate-400">Beranda / Kelola Aktivitas / <a href="{{ route('dashboard.applications') }}" class="hover:text-askarsa">Lamaran Saya</a> / Detail</p>

    <div class="mt-3 flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
        <div>
            <h1 class="text-3xl font-black text-askarsa-ink">Detail Lamaran</h1>
            <p class="mt-1 text-sm text-slate-500">Periksa status terbaru dan dokumen yang Anda kirim.</p>
        </div>
        <a href="{{ route('dashboard.applications') }}" class="btn-secondary !px-4 !py-2 !text-sm">Kembali ke Lamaran Saya</a>
    </div>

    @if(session('error'))
        <div class="mt-4 rounded-lg border border-rose-200 bg-rose-50 p-4 text-sm text-rose-700">{{ session('error') }}</div>
    @endif

    @if($errors->has('status'))
        <div class="mt-4 rounded-lg border border-rose-200 bg-rose-50 p-4 text-sm text-rose-700">{{ $errors->first('status') }}</div>
    @endif

    <article class="mt-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <p class="text-xs text-slate-400">Lowongan</p>
                <h2 class="text-xl font-bold text-askarsa-ink">{{ $lamaran->lowongan?->judul ?? 'Lowongan tidak tersedia' }}</h2>
                <p class="mt-1 text-sm text-slate-500">{{ $lamaran->lowongan?->perusahaan ?? 'Pemberi kerja tidak tersedia' }}</p>
            </div>
            <span class="inline-flex w-fit rounded-full border px-3 py-1 text-xs font-semibold {{ $warna }}">{{ $labelStatus }}</span>
        </div>

        <dl class="mt-6 grid gap-5 text-sm sm:grid-cols-2">
            <div>
                <dt class="text-slate-400">Nama Pelamar</dt>
                <dd class="mt-1 font-medium text-askarsa-ink">{{ $lamaran->nama_pelamar }}</dd>
            </div>
            <div>
                <dt class="text-slate-400">Tanggal Pengajuan</dt>
                <dd class="mt-1 font-medium text-askarsa-ink">{{ $lamaran->created_at?->translatedFormat('d M Y, H:i') }}</dd>
            </div>
            <div>
                <dt class="text-slate-400">Email Pelamar</dt>
                <dd class="mt-1 font-medium text-askarsa-ink">{{ $lamaran->email_pelamar }}</dd>
            </div>
            <div>
                <dt class="text-slate-400">Status Terbaru</dt>
                <dd class="mt-1 font-medium text-askarsa-ink">{{ $labelStatus }}</dd>
            </div>
            @if($lamaran->direspon_at)
                <div>
                    <dt class="text-slate-400">Terakhir Direspon</dt>
                    <dd class="mt-1 font-medium text-askarsa-ink">{{ $lamaran->direspon_at->translatedFormat('d M Y, H:i') }}</dd>
                </div>
            @endif
            <div class="sm:col-span-2">
                <dt class="text-slate-400">Pesan Pengantar</dt>
                <dd class="mt-1 whitespace-pre-line font-medium text-askarsa-ink">{{ filled($lamaran->pesan) ? $lamaran->pesan : 'Tidak ada pesan pengantar.' }}</dd>
            </div>
            <div class="sm:col-span-2">
                <dt class="text-slate-400">CV / Portofolio</dt>
                <dd class="mt-2">
                    <p class="font-medium text-askarsa-ink">{{ $lamaran->cv_nama }}</p>
                    @if(\Illuminate\Support\Facades\Storage::disk('local')->exists($lamaran->cv_path))
                        <a href="{{ route('lamaran.cv', $lamaran) }}" class="btn-outline mt-3 !px-4 !py-2 !text-sm">Lihat / Unduh CV</a>
                    @else
                        <p class="mt-3 text-sm font-medium text-rose-700">Berkas tidak tersedia.</p>
                    @endif
                    <p class="mt-2 text-xs text-slate-500">Berkas disimpan secara private dan hanya dapat dibuka oleh pelamar terkait atau pemberi kerja yang berwenang.</p>
                </dd>
            </div>
        </dl>
    </article>
</section>
@endsection
