@extends('layouts.app')

@section('title', 'Laporan & Moderasi — ASKARSA Admin')

@section('content')
<section class="container-app py-8">
    <p class="text-xs text-slate-400">Admin / Laporan & Moderasi</p>
    <h1 class="mt-2 text-3xl font-black text-askarsa-ink">Antrean Laporan</h1>
    <p class="muted mt-1 text-sm">Tinjau laporan berdasarkan status, lalu buka detail untuk memeriksa bukti.</p>

    <div class="mt-6 grid gap-6 lg:grid-cols-[230px_minmax(0,1fr)]">
        @include('components.admin-sidebar')

        <div class="min-w-0 space-y-5">
            <div class="card flex flex-wrap items-center gap-2">
                <a href="{{ route('admin.reports') }}" class="rounded-full px-4 py-2 text-xs font-semibold {{ $status === '' ? 'bg-askarsa text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">Semua</a>
                @foreach ($statusList as $kode => $label)
                    <a href="{{ route('admin.reports', ['status' => $kode]) }}" class="rounded-full px-4 py-2 text-xs font-semibold {{ $status === $kode ? 'bg-askarsa text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">{{ $label }}</a>
                @endforeach
            </div>

            <div class="card overflow-x-auto">
                <table class="w-full min-w-[680px] text-left text-sm">
                    <thead class="bg-slate-50 text-xs text-slate-500"><tr>
                        <th class="p-3">Objek & Pelapor</th>
                        <th class="p-3">Kategori</th>
                        <th class="p-3">Status</th>
                        <th class="p-3">Tanggal</th>
                        <th class="p-3">Tindakan</th>
                    </tr></thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($laporan as $item)
                            <tr>
                                <td class="p-3">
                                    <p class="font-semibold text-askarsa-ink">{{ $item->labelObjek() }}</p>
                                    <p class="text-xs text-slate-400">{{ $item->objek_type === 'profil_jasa' ? 'Profil Jasa' : 'Lowongan' }} • {{ $item->pelapor?->name ?? 'Pelapor' }}</p>
                                </td>
                                <td class="p-3">{{ $item->labelKategori() }}</td>
                                <td class="p-3"><span class="pill">{{ $item->labelStatus() }}</span></td>
                                <td class="p-3 text-xs text-slate-500">{{ $item->created_at?->translatedFormat('d M Y') }}</td>
                                <td class="p-3">
                                    <a href="{{ route('admin.report-detail', $item) }}" class="font-bold text-askarsa hover:underline">Periksa Detail →</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="p-8 text-center text-sm text-slate-500">Tidak ada laporan pada filter ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div>{{ $laporan->links() }}</div>
        </div>
    </div>
</section>
@endsection
