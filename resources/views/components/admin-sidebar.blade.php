@php
    $ikon = [
        'dashboard' => '<path stroke-linecap="round" stroke-linejoin="round" d="M4 13h6V4H4v9Zm10 7h6v-9h-6v9ZM4 20h6v-4H4v4ZM14 8h6V4h-6v4Z"/>',
        'laporan' => '<path stroke-linecap="round" stroke-linejoin="round" d="M5 21V4m0 0h11l-2 4 2 4H5"/>',
        'konten' => '<path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88"/>',
        'akun' => '<path stroke-linecap="round" stroke-linejoin="round" d="M16 20v-1.5a3.5 3.5 0 0 0-3.5-3.5h-5A3.5 3.5 0 0 0 4 18.5V20m9-13a3 3 0 1 1-6 0 3 3 0 0 1 6 0Zm7 13v-1.5a3.5 3.5 0 0 0-2.6-3.4M16 7.2a3 3 0 0 1 0 5.6"/>',
        'master' => '<path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h10"/>',
    ];
    $svg = fn (string $path) => '<svg class="size-[18px] shrink-0" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24" aria-hidden="true">'.$path.'</svg>';
    $menu = [
        ['Dashboard Admin', route('admin.dashboard'), 'dashboard', request()->routeIs('admin.dashboard')],
        ['Laporan & Moderasi', route('admin.reports'), 'laporan', request()->routeIs('admin.reports', 'admin.report-detail')],
        ['Konten Dinonaktifkan', route('admin.content'), 'konten', request()->routeIs('admin.content')],
        ['Kelola Akun', route('admin.users'), 'akun', request()->routeIs('admin.users')],
        ['Master Data', route('admin.master'), 'master', request()->routeIs('admin.master')],
    ];
@endphp
<aside id="activity-sidebar" class="sticky top-16 hidden h-[calc(100vh-64px)] w-72 max-w-[85vw] shrink-0 overflow-y-auto border-r border-slate-200 bg-white px-4 py-6 shadow-sm xl:w-64 lg:block">
    <p class="mb-5 px-3 text-[11px] font-bold tracking-[0.1em] text-slate-400">Dashboard Admin</p>

    <nav class="space-y-1 text-sm" aria-label="Dashboard Admin">
        @foreach ($menu as [$label, $url, $kunci, $aktif])
            <a href="{{ $url }}" class="flex items-center gap-2.5 rounded-lg px-3 py-2 text-sm {{ $aktif ? 'bg-askarsa-mint font-semibold text-askarsa-ink' : 'font-medium text-slate-600 hover:bg-askarsa-mint/60 hover:text-askarsa-ink' }}">
                {!! $svg($ikon[$kunci]) !!}
                <span>{{ $label }}</span>
                @if ($aktif)<span class="ml-auto size-1.5 rounded-full bg-askarsa-gold" aria-hidden="true"></span>@endif
            </a>
        @endforeach
    </nav>

    <p class="mt-10 px-3 text-xs leading-relaxed text-slate-400">Identitas dan bukti laporan hanya untuk admin berhak. Setiap tindakan moderasi dicatat.</p>
</aside>
