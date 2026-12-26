@php
    $menu = [
        ['Dashboard Admin', route('admin.dashboard'), request()->routeIs('admin.dashboard')],
        ['Laporan & Moderasi', route('admin.reports'), request()->routeIs('admin.reports', 'admin.report-detail')],
        ['Konten Dinonaktifkan', route('admin.content'), request()->routeIs('admin.content')],
        ['Kelola Akun', route('admin.users'), request()->routeIs('admin.users')],
        ['Master Data', route('admin.master'), request()->routeIs('admin.master')],
    ];
@endphp
<aside class="card h-fit space-y-2 !p-4 lg:sticky lg:top-20">
    <p class="eyebrow">Dashboard Admin</p>
    @foreach ($menu as [$label, $url, $aktif])
        <a href="{{ $url }}" class="block rounded-lg px-3 py-2 text-sm font-semibold {{ $aktif ? 'bg-askarsa-mint text-askarsa-ink' : 'text-slate-600 hover:bg-slate-50' }}">
            {{ $label }}
        </a>
    @endforeach
    <p class="pt-3 text-xs leading-relaxed text-slate-400">Identitas dan bukti laporan hanya untuk admin berhak. Setiap tindakan moderasi dicatat.</p>
</aside>
