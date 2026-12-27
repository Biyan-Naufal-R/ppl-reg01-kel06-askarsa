@php
    $ikon = [
        '<path stroke-linecap="round" stroke-linejoin="round" d="M4 13h6V4H4v9Zm10 7h6v-9h-6v9ZM4 20h6v-4H4v4ZM14 8h6V4h-6v4Z"/>',
        '<path stroke-linecap="round" stroke-linejoin="round" d="M5 21V4m0 0h11l-2 4 2 4H5"/>',
        '<path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.4-1.4A2 2 0 0 1 18 14.2V11a6 6 0 1 0-12 0v3.2a2 2 0 0 1-.6 1.4L4 17h5m6 0a3 3 0 0 1-6 0"/>',
        '<path stroke-linecap="round" stroke-linejoin="round" d="M16 20v-1.5a3.5 3.5 0 0 0-3.5-3.5h-5A3.5 3.5 0 0 0 4 18.5V20m9-13a3 3 0 1 1-6 0 3 3 0 0 1 6 0Zm7 13v-1.5a3.5 3.5 0 0 0-2.6-3.4M16 7.2a3 3 0 0 1 0 5.6"/>',
        '<path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h10"/>',
    ];
    $svg = fn (string $path) => '<svg class="size-[18px] shrink-0" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24" aria-hidden="true">'.$path.'</svg>';
    $menu = [
        ['Dashboard Admin', route('admin.dashboard'), request()->routeIs('admin.dashboard')],
        ['Laporan & Moderasi', route('admin.reports'), request()->routeIs('admin.reports', 'admin.report-detail')],
        ['Konten Dinonaktifkan', route('admin.content'), request()->routeIs('admin.content')],
        ['Kelola Akun', route('admin.users'), request()->routeIs('admin.users')],
        ['Master Data', route('admin.master'), request()->routeIs('admin.master')],
    ];
@endphp
<aside class="card h-fit space-y-2 !p-4 lg:sticky lg:top-20">
    <p class="eyebrow px-2 pb-2">Dashboard Admin</p>
    @foreach ($menu as $indeks => [$label, $url, $aktif])
        <a href="{{ $url }}" class="flex items-center gap-2.5 rounded-lg px-3 py-2 text-sm {{ $aktif ? 'bg-askarsa-mint font-semibold text-askarsa-ink' : 'font-medium text-slate-600 hover:bg-askarsa-mint/60 hover:text-askarsa-ink' }}">
            {!! $svg($ikon[$indeks]) !!}
            <span>{{ $label }}</span>
            @if ($aktif)<span class="ml-auto size-1.5 rounded-full bg-askarsa-gold" aria-hidden="true"></span>@endif
        </a>
    @endforeach
    <p class="px-2 pt-3 text-xs leading-relaxed text-slate-400">Identitas dan bukti laporan hanya untuk admin berhak. Setiap tindakan moderasi dicatat.</p>
</aside>
