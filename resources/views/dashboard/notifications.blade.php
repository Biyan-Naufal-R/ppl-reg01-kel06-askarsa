@extends('layouts.app')
@section('title', 'Notifikasi - ASKARSA')
@section('content')
<section class="container-app py-8">
    <p class="text-xs text-slate-400">Beranda / Kelola Aktivitas / Notifikasi</p>
    <div class="mt-3 flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
        <div>
            <h1 class="text-3xl font-black text-askarsa-ink">Notifikasi</h1>
            <p class="mt-1 text-sm text-slate-500">Perubahan status lamaran, pesanan jasa, dan laporan Anda.</p>
        </div>
        @if($notifications->isNotEmpty() && auth()->user()->unreadNotifications()->exists())
            <form method="POST" action="{{ route('dashboard.notifications.baca-semua') }}">
                @csrf
                <button class="btn-secondary !px-4 !py-2 !text-sm">Tandai semua dibaca</button>
            </form>
        @endif
    </div>

    @if(session('error'))
        <div class="mt-4 rounded-lg border border-rose-200 bg-rose-50 p-4 text-sm text-rose-700">{{ session('error') }}</div>
    @endif

    <div class="mt-6 space-y-4">
        @forelse($notifications as $notifikasi)
            @php $belumDibaca = $notifikasi->read_at === null; @endphp
            <article class="rounded-2xl border {{ $belumDibaca ? 'border-askarsa bg-white' : 'border-slate-200 bg-white' }} p-5 shadow-sm">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                    <div class="flex items-start gap-3">
                        @if($belumDibaca)<span class="mt-2 size-2 shrink-0 rounded-full bg-askarsa" aria-label="Belum dibaca"></span>@endif
                        <div>
                            <h2 class="text-sm font-bold {{ $belumDibaca ? 'text-askarsa-ink' : 'text-slate-600' }}">{{ $notifikasi->data['judul'] ?? 'Notifikasi' }}</h2>
                            <p class="mt-1 text-sm text-slate-600">{{ $notifikasi->data['pesan'] ?? '' }}</p>
                            <p class="mt-2 text-xs text-slate-400">{{ $notifikasi->created_at?->translatedFormat('d M Y, H:i') }} · {{ $belumDibaca ? 'Belum dibaca' : 'Dibaca' }}</p>
                        </div>
                    </div>
                    <div class="flex flex-wrap gap-3 text-xs font-semibold">
                        <a href="{{ route('dashboard.notifications.buka', $notifikasi->id) }}" class="text-askarsa hover:underline">Lihat Detail</a>
                        @if($belumDibaca)
                            <form method="POST" action="{{ route('dashboard.notifications.baca', $notifikasi->id) }}">
                                @csrf
                                <button class="text-slate-500 hover:text-askarsa hover:underline">Tandai dibaca</button>
                            </form>
                        @endif
                    </div>
                </div>
            </article>
        @empty
            <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center text-sm text-slate-500">Belum ada notifikasi untuk akun Anda.</div>
        @endforelse
    </div>

    <div class="mt-6">{{ $notifications->links() }}</div>
</section>
@endsection
