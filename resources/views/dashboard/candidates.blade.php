@extends('layouts.app')
@section('title','Pelamar Masuk - ASKARSA')
@section('content')
<section class="container-app py-10">
    <p class="text-xs text-slate-500">Kelola Aktivitas / Pelamar Masuk</p>
    <h1 class="mt-3 text-4xl font-black text-askarsa-ink">Pelamar Masuk</h1>
    <p class="mt-2 text-sm text-slate-500">Tinjau lamaran yang masuk ke lowongan Anda. Menerima kandidat menutup rekrutmen otomatis; buka kembali melalui Postingan Saya.</p>

    @if($errors->has('status'))
        <div class="mt-4 rounded-lg border border-rose-200 bg-rose-50 p-4 text-sm text-rose-700">{{ $errors->first('status') }}</div>
    @endif

    <div class="card mt-6 overflow-x-auto">
        <form method="GET" class="flex flex-wrap items-end gap-4">
            <div class="min-w-56 flex-1">
                <label class="field-label" for="q">Cari</label>
                <input class="field" id="q" name="q" value="{{ $q }}" placeholder="Cari pelamar atau judul lowongan">
            </div>
            <div class="min-w-48">
                <label class="field-label" for="status">Status</label>
                <select class="field" id="status" name="status">
                    <option value="">Semua status</option>
                    @foreach(\App\Models\Lamaran::labelStatus() as $nilai => $label)
                        <option value="{{ $nilai }}" @selected($status === $nilai)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <button class="btn-primary">Terapkan</button>
        </form>

        <table class="mt-5 w-full min-w-[1120px] text-left text-sm">
            <thead class="bg-slate-50 text-xs text-slate-500"><tr><th class="p-3">Pelamar</th><th class="p-3">Lowongan</th><th class="p-3">Tanggal kirim</th><th class="p-3">Pesan pengantar</th><th class="p-3">Status</th><th class="p-3">CV</th><th class="p-3">Tindakan</th></tr></thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($lamarans as $lamaran)
                    @php $warna = \App\Models\Lamaran::warnaStatus()[$lamaran->status] ?? 'bg-slate-100 text-slate-600'; @endphp
                    <tr class="align-top">
                        <td class="p-3"><p class="font-semibold">{{ $lamaran->nama_pelamar }}</p><p class="text-xs text-slate-500">{{ $lamaran->email_pelamar }}</p></td>
                        <td class="p-3">{{ $lamaran->lowongan?->judul }}</td>
                        <td class="p-3">{{ $lamaran->created_at?->format('d M Y') }}</td>
                        <td class="p-3 max-w-xs">
                            @if(filled($lamaran->pesan))
                                <p class="whitespace-pre-line text-sm text-slate-700">{{ $lamaran->pesan }}</p>
                            @else
                                <span class="text-xs text-slate-400">Tidak ada pesan.</span>
                            @endif
                        </td>
                        <td class="p-3"><span class="inline-flex rounded-md border px-2.5 py-1 text-[11px] font-semibold {{ $warna }}">{{ \App\Models\Lamaran::labelStatus()[$lamaran->status] ?? $lamaran->status }}</span></td>
                        <td class="p-3">
                            @if(\Illuminate\Support\Facades\Storage::disk('local')->exists($lamaran->cv_path))
                                <a class="text-xs font-semibold text-askarsa" href="{{ route('lamaran.cv', $lamaran) }}">Lihat CV</a>
                            @else
                                <span class="text-xs text-slate-400">Berkas tidak tersedia</span>
                            @endif
                        </td>
                        <td class="p-3">
                            <div class="flex flex-wrap gap-2 text-xs font-semibold">
                                @if(! $lamaran->lowongan?->dinonaktifkanOlehAdmin())
                                    @if($lamaran->bisaTransisiKe(\App\Models\Lamaran::STATUS_DIPROSES))
                                        <form method="POST" action="{{ route('lamaran.proses', $lamaran) }}">@csrf<button class="text-sky-700 hover:underline">Proses</button></form>
                                    @endif
                                    @if($lamaran->bisaTransisiKe(\App\Models\Lamaran::STATUS_DITERIMA))
                                        <form method="POST" action="{{ route('lamaran.terima', $lamaran) }}" onsubmit="return confirm('Terima lamaran ini? Status tidak dapat diubah lagi setelah diterima.');">@csrf<button class="text-emerald-700 hover:underline">Terima</button></form>
                                    @endif
                                @endif
                                @if($lamaran->bisaTransisiKe(\App\Models\Lamaran::STATUS_DITOLAK))
                                    <form method="POST" action="{{ route('lamaran.tolak', $lamaran) }}" onsubmit="return confirm('Tolak lamaran ini? Status tidak dapat diubah lagi setelah ditolak.');">@csrf<button class="text-rose-700 hover:underline">Tolak</button></form>
                                @endif
                                @if($lamaran->adalahStatusAkhir())
                                    <span class="text-slate-400">Selesai</span>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td class="p-6 text-center text-slate-500" colspan="7">Belum ada pelamar masuk.</td></tr>
                @endforelse
            </tbody>
        </table>

        <div class="mt-5 border-t border-slate-100 pt-4">{{ $lamarans->links() }}</div>
    </div>
</section>
@endsection
