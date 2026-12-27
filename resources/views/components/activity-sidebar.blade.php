@php
    $is = fn (...$patterns) => request()->routeIs(...$patterns);
    $tampil = $sidebarMenu ?? [
        'pesanan' => false,
        'permintaan' => false,
        'lamaran' => false,
        'pelamar' => false,
    ];

    $ikon = [
        'pesanan' => '<path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2M9 5a2 2 0 0 0 2 2h2a2 2 0 0 0 2-2M9 5a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2"/>',
        'permintaan' => '<path stroke-linecap="round" stroke-linejoin="round" d="M3 13.5 5.4 5.4A2 2 0 0 1 7.3 4h9.4a2 2 0 0 1 1.9 1.4L21 13.5M3 13.5h5l1.5 2.5h5L16 13.5h5M3 13.5v4a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-4"/>',
        'profil' => '<path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.5 20.25a7.5 7.5 0 0 1 15 0"/>',
        'postingan' => '<path stroke-linecap="round" stroke-linejoin="round" d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8l-5-5Zm0 0v5h5M9 13h6M9 17h4"/>',
        'lamaran' => '<path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14M13 6l6 6-6 6"/>',
        'pelamar' => '<path stroke-linecap="round" stroke-linejoin="round" d="M16 20v-1.5a3.5 3.5 0 0 0-3.5-3.5h-5A3.5 3.5 0 0 0 4 18.5V20m9-13a3 3 0 1 1-6 0 3 3 0 0 1 6 0Zm7 13v-1.5a3.5 3.5 0 0 0-2.6-3.4M16 7.2a3 3 0 0 1 0 5.6"/>',
        'laporan' => '<path stroke-linecap="round" stroke-linejoin="round" d="M5 21V4m0 0h11l-2 4 2 4H5"/>',
        'notifikasi' => '<path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.4-1.4A2 2 0 0 1 18 14.2V11a6 6 0 1 0-12 0v3.2a2 2 0 0 1-.6 1.4L4 17h5m6 0a3 3 0 0 1-6 0"/>',
    ];

    $svg = fn (string $path) => '<svg class="size-[18px] shrink-0" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24" aria-hidden="true">'.$path.'</svg>';

    $grup = [
        [
            'kunci' => 'pesanan',
            'label' => 'Pesanan Jasa',
            'url' => route('dashboard.pesanan.proses'),
            'aktif' => $is('dashboard.pesanan.proses', 'dashboard.pesanan.riwayat', 'dashboard.orders'),
            'sub' => [
                ['label' => 'Dalam Proses', 'url' => route('dashboard.pesanan.proses'), 'aktif' => $is('dashboard.pesanan.proses')],
                ['label' => 'Riwayat', 'url' => route('dashboard.pesanan.riwayat'), 'aktif' => $is('dashboard.pesanan.riwayat')],
            ],
        ],
        [
            'kunci' => 'permintaan',
            'label' => 'Permintaan Jasa Masuk',
            'url' => route('dashboard.permintaan.proses'),
            'aktif' => $is('dashboard.permintaan.*', 'dashboard.incoming'),
            'sub' => [
                ['label' => 'Dalam Proses', 'url' => route('dashboard.permintaan.proses'), 'aktif' => $is('dashboard.permintaan.proses')],
                ['label' => 'Riwayat', 'url' => route('dashboard.permintaan.riwayat'), 'aktif' => $is('dashboard.permintaan.riwayat')],
            ],
        ],
        [
            'kunci' => 'profil',
            'label' => 'Profil Jasa Saya',
            'url' => route('dashboard.service-form'),
            'aktif' => $is('dashboard.service-form', 'dashboard.edit-profile'),
            'selalu' => true,
        ],
        [
            'kunci' => 'postingan',
            'label' => 'Postingan Saya',
            'url' => route('dashboard.posts'),
            'aktif' => $is('dashboard.posts'),
            'selalu' => true,
        ],
        [
            'kunci' => 'lamaran',
            'label' => 'Lamaran Saya',
            'url' => route('dashboard.applications'),
            'aktif' => $is('dashboard.applications'),
        ],
        [
            'kunci' => 'pelamar',
            'label' => 'Pelamar Masuk',
            'url' => route('dashboard.candidates'),
            'aktif' => $is('dashboard.candidates'),
        ],
        [
            'kunci' => 'laporan',
            'label' => 'Laporan Saya',
            'url' => route('dashboard.reports'),
            'aktif' => $is('dashboard.reports'),
            'selalu' => true,
        ],
        [
            'kunci' => 'notifikasi',
            'label' => 'Notifikasi',
            'url' => route('dashboard.notifications'),
            'aktif' => $is('dashboard.notifications*'),
            'selalu' => true,
        ],
    ];
@endphp
<aside id="activity-sidebar" class="sticky top-16 hidden h-[calc(100vh-64px)] w-72 max-w-[85vw] shrink-0 overflow-y-auto border-r border-slate-200 bg-white px-4 py-6 shadow-sm xl:w-64 lg:block">
    <p class="mb-5 px-3 text-[11px] font-bold tracking-[0.1em] text-slate-400">Kelola Aktivitas</p>

    <nav class="space-y-1 text-sm" aria-label="Kelola Aktivitas">
        @php $sudahAda = false; @endphp
        @foreach ($grup as $item)
            @continue(! ($item['selalu'] ?? false) && empty($tampil[$item['kunci']]))
            @php $pertama = ! $sudahAda; $sudahAda = true; @endphp
            <div class="{{ $pertama ? '' : 'mt-3 border-t border-slate-100 pt-3' }} space-y-0.5">
                <a href="{{ $item['url'] }}" class="flex items-center gap-2.5 rounded-lg px-3 py-2 text-sm {{ $item['aktif'] ? 'bg-askarsa-mint font-semibold text-askarsa-ink' : 'font-medium text-slate-600 hover:bg-askarsa-mint/60 hover:text-askarsa-ink' }}">
                    {!! $svg($ikon[$item['kunci']]) !!}
                    <span>{{ $item['label'] }}</span>
                    @if ($item['aktif'])<span class="ml-auto size-1.5 rounded-full bg-askarsa-gold" aria-hidden="true"></span>@endif
                </a>
                @foreach ($item['sub'] ?? [] as $sub)
                    <a href="{{ $sub['url'] }}" class="flex items-center gap-2 rounded-lg py-1.5 pl-10 pr-3 text-[13px] {{ $sub['aktif'] ? 'font-semibold text-askarsa-ink' : 'text-slate-500 hover:text-askarsa' }}">
                        <span>{{ $sub['label'] }}</span>
                        @if ($sub['aktif'])<span class="ml-auto size-1.5 rounded-full bg-askarsa-gold" aria-hidden="true"></span>@endif
                    </a>
                @endforeach
            </div>
        @endforeach
    </nav>

    <p class="mt-10 px-3 text-xs leading-relaxed text-slate-400">Atur pesanan, peluang, dan laporan dalam satu tempat.</p>
</aside>
