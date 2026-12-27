@php
    $notifikasiBelumDibaca = auth()->check() ? auth()->user()->unreadNotifications : collect();
    $notifikasiTerbaru = auth()->check()
        ? auth()->user()->notifications()->latest()->take(5)->get()
        : collect();
@endphp
<header class="sticky top-0 z-30 border-b border-slate-200 bg-white/95 backdrop-blur">
    <div class="grid h-16 w-full grid-cols-[auto_1fr_auto] items-center gap-4 px-6">
        <div class="flex items-center gap-3 justify-self-start">
            @auth
                <button type="button" data-sidebar-toggle aria-controls="activity-sidebar" aria-expanded="true" aria-label="Tampilkan/sembunyikan sidebar" class="inline-flex size-9 items-center justify-center rounded-lg border border-slate-200 text-slate-600 hover:bg-slate-100">
                    <svg class="size-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" d="M4 7h16M4 12h16M4 17h16"/></svg>
                </button>
            @endauth
            <a href="{{ route('home') }}" class="text-xl font-black tracking-tight text-askarsa">
                ASKARSA<span class="text-askarsa-gold">.</span>
            </a>
        </div>

        <nav class="hidden items-center justify-center gap-8 text-sm font-medium md:flex">
            <a href="{{ route('home') }}">Beranda</a>
            <a href="{{ route('services.index') }}">Jasa Minta Tolong</a>
            <a href="{{ route('jobs.freelance') }}">Freelance</a>
            <a href="{{ route('jobs.fulltime') }}">Full-Time</a>
            @if (auth()->check() && auth()->user()->isAdmin())
                <a href="{{ route('admin.dashboard') }}">Dashboard Admin</a>
            @endif
        </nav>

        <div class="flex items-center justify-end gap-3 justify-self-end">
            @auth
                <div class="relative">
                    <button
                        type="button"
                        data-notification-toggle
                        aria-controls="notification-menu"
                        aria-expanded="false"
                        aria-label="Notifikasi"
                        class="relative inline-flex size-9 items-center justify-center rounded-full border border-slate-200 text-slate-600 hover:bg-slate-100"
                    >
                        <svg class="size-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.4-1.4A2 2 0 0 1 18 14.2V11a6 6 0 1 0-12 0v3.2a2 2 0 0 1-.6 1.4L4 17h5m6 0a3 3 0 0 1-6 0"/></svg>
                        @if($notifikasiBelumDibaca->isNotEmpty())
                            <span class="absolute -right-1 -top-1 inline-flex min-w-5 items-center justify-center rounded-full bg-red-500 px-1 text-[10px] font-bold text-white">{{ $notifikasiBelumDibaca->count() > 99 ? '99+' : $notifikasiBelumDibaca->count() }}</span>
                        @endif
                    </button>

                    <div id="notification-menu" class="absolute right-0 mt-2 hidden w-80 overflow-hidden rounded-xl border border-slate-200 bg-white shadow-lg">
                        <div class="flex items-center justify-between border-b border-slate-100 px-4 py-3">
                            <p class="text-sm font-bold text-askarsa-ink">Notifikasi</p>
                            @if($notifikasiBelumDibaca->isNotEmpty())
                                <form method="POST" action="{{ route('dashboard.notifications.baca-semua') }}">
                                    @csrf
                                    <button class="text-xs font-semibold text-askarsa hover:underline">Tandai semua dibaca</button>
                                </form>
                            @endif
                        </div>
                        <div class="max-h-72 overflow-y-auto">
                            @forelse($notifikasiTerbaru as $notifikasi)
                                <a href="{{ route('dashboard.notifications.buka', $notifikasi->id) }}" class="block border-b border-slate-50 px-4 py-3 hover:bg-slate-50">
                                    <div class="flex items-start justify-between gap-2">
                                        <p class="text-xs font-semibold {{ $notifikasi->read_at === null ? 'text-askarsa-ink' : 'text-slate-500' }}">{{ $notifikasi->data['judul'] ?? 'Notifikasi' }}</p>
                                        @if($notifikasi->read_at === null)<span class="mt-1 size-2 shrink-0 rounded-full bg-askarsa"></span>@endif
                                    </div>
                                    <p class="mt-0.5 line-clamp-2 text-[11px] text-slate-500">{{ $notifikasi->data['pesan'] ?? '' }}</p>
                                    <p class="mt-1 text-[10px] text-slate-400">{{ $notifikasi->created_at?->translatedFormat('d M Y, H:i') }}</p>
                                </a>
                            @empty
                                <p class="px-4 py-6 text-center text-xs text-slate-500">Belum ada notifikasi.</p>
                            @endforelse
                        </div>
                        <a href="{{ route('dashboard.notifications') }}" class="block bg-slate-50 px-4 py-3 text-center text-xs font-semibold text-askarsa hover:bg-slate-100">Lihat semua notifikasi</a>
                    </div>
                </div>

                <div class="relative">
                    <button
                        type="button"
                        class="flex items-center gap-2 rounded-full p-1.5 pr-2 text-sm font-semibold text-askarsa-ink hover:bg-slate-100"
                        data-account-toggle
                        aria-controls="account-menu"
                        aria-expanded="false"
                        aria-label="Menu akun {{ auth()->user()->name }}"
                    >
                        @if(auth()->user()->punyaFotoProfil())
                            <img class="size-9 rounded-full object-cover" src="{{ auth()->user()->urlFotoProfil() }}" alt="Foto profil {{ auth()->user()->name }}">
                        @else
                            <span class="flex size-9 items-center justify-center rounded-full bg-askarsa text-sm font-bold text-white">
                                {{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr(auth()->user()->name, 0, 1)) }}
                            </span>
                        @endif
                        <span class="hidden max-w-36 truncate md:inline">{{ auth()->user()->name }}</span>
                        @if($notifikasiBelumDibaca->isNotEmpty())
                            <span class="size-2 rounded-full bg-red-500" title="{{ $notifikasiBelumDibaca->count() }} notifikasi belum dibaca" aria-label="{{ $notifikasiBelumDibaca->count() }} notifikasi belum dibaca"></span>
                        @endif
                        <svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                            <path fill-rule="evenodd" d="M5.22 7.47a.75.75 0 0 1 1.06 0L10 11.19l3.72-3.72a.75.75 0 1 1 1.06 1.06l-4.25 4.25a.75.75 0 0 1-1.06 0L5.22 8.53a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd" />
                        </svg>
                    </button>

                    <div id="account-menu" class="absolute right-0 mt-2 hidden w-72 overflow-hidden rounded-xl border border-slate-200 bg-white shadow-lg">
                        <div class="border-b border-slate-100 px-4 py-4">
                            <p class="truncate text-sm font-bold text-askarsa-ink">{{ auth()->user()->name }}</p>
                            <p class="truncate text-xs text-slate-500">{{ auth()->user()->email }}</p>
                        </div>
                        <div class="border-b border-slate-100 px-4 py-2">
                            <a href="{{ route('dashboard.notifications') }}" class="block text-xs font-semibold text-askarsa hover:underline">
                                Notifikasi{{ $notifikasiBelumDibaca->isNotEmpty() ? ' ('.$notifikasiBelumDibaca->count().')' : '' }}
                            </a>
                        </div>
                        <div class="p-2 text-sm">
                            <a class="block rounded-lg px-3 py-2 hover:bg-slate-50" href="{{ route('dashboard.profile') }}">Profil saya</a>
                            <a class="block rounded-lg px-3 py-2 hover:bg-slate-50" href="{{ route('dashboard.edit-profile') }}">Edit profil / akun</a>
                            @if (auth()->user()->isAdmin())
                                <a class="block rounded-lg px-3 py-2 font-semibold text-askarsa hover:bg-slate-50" href="{{ route('admin.dashboard') }}">Dashboard Admin</a>
                            @endif
                            <a class="block rounded-lg px-3 py-2 hover:bg-slate-50" href="{{ route('dashboard.reports') }}">Laporan saya</a>
                            <a class="block rounded-lg px-3 py-2 hover:bg-slate-50" href="{{ route('dashboard.applications') }}">Riwayat Lamaran</a>
                            <form method="post" action="{{ route('logout') }}">
                                @csrf
                                <button class="w-full rounded-lg px-3 py-2 text-left text-red-700 hover:bg-red-50">Logout</button>
                            </form>
                        </div>
                    </div>
                </div>
            @else
                <a class="hidden text-sm font-semibold md:inline" href="{{ route('login') }}">Login</a>
                <a class="btn-primary !px-4 !py-2" href="{{ route('register') }}">Daftar</a>
            @endauth

            <button type="button" class="md:hidden" data-menu-toggle="#mobile-menu" aria-label="Buka menu">☰</button>
        </div>
    </div>

    <nav id="mobile-menu" class="hidden w-full space-y-3 px-6 pb-4 text-sm md:hidden">
        <a class="block" href="{{ route('home') }}">Beranda</a>
        <a class="block" href="{{ route('services.index') }}">Jasa Minta Tolong</a>
        <a class="block" href="{{ route('jobs.freelance') }}">Freelance</a>
        <a class="block" href="{{ route('jobs.fulltime') }}">Full-Time</a>
        @auth
            @if (auth()->user()->isAdmin())
                <a class="block font-bold text-askarsa" href="{{ route('admin.dashboard') }}">Dashboard Admin</a>
            @endif
            <a class="block" href="{{ route('dashboard.profile') }}">Profil saya</a>
            <a class="block" href="{{ route('dashboard.edit-profile') }}">Edit profil / akun</a>
            <a class="block" href="{{ route('dashboard.reports') }}">Laporan saya</a>
            <a class="block" href="{{ route('dashboard.applications') }}">Riwayat Lamaran</a>
            <form method="post" action="{{ route('logout') }}">
                @csrf
                <button class="text-red-700">Logout</button>
            </form>
        @else
            <a class="block" href="{{ route('login') }}">Login</a>
            <a class="block" href="{{ route('register') }}">Daftar</a>
        @endauth
    </nav>
</header>
