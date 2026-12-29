@extends('layouts.app') @section('title','Katalog Lowongan — ASKARSA') @section('content')
@if ($type === 'freelance')
@php
    $filters = $filters ?? [];
    $adaFilter = ! empty(array_filter($filters, fn ($nilai) => $nilai !== null && $nilai !== ''));
@endphp
<section class="bg-askarsa-mint py-10"><div class="container-app"><div class="flex flex-col gap-6 md:flex-row md:items-end md:justify-between"><div><p class="text-xs text-slate-500">Beranda / Freelance</p><p class="eyebrow mt-6">Katalog freelance</p><h1 class="mt-2 text-4xl font-black">Keahlian Anda, peluang berikutnya.</h1><p class="muted mt-2">Temukan peluang kerja dari pemberi kerja lokal di Kabupaten Banyumas.</p></div>@unless (auth()->check() && auth()->user()->isAdmin())
<a href="{{ auth()->check() ? route('dashboard.create-job', ['kategori' => 'Freelance']) : route('login') }}" class="btn-primary w-full shrink-0 md:w-auto">Pasang lowongan freelance</a>
@endunless</div>
<form method="GET" action="{{ route('jobs.freelance') }}" class="mt-6 flex gap-3">
    <input class="field" type="search" name="q" value="{{ old('q', $filters['q'] ?? '') }}" placeholder="Cari judul atau pemberi kerja">
    @foreach(['kecamatan','kategori','metode','jenis','gaji_min','gaji_max'] as $kunci)
        @if(isset($filters[$kunci]))
            <input type="hidden" name="{{ $kunci }}" value="{{ $filters[$kunci] }}">
        @endif
    @endforeach
    <button class="btn-primary" type="submit">Cari</button>
</form>
</div></section>

<section class="container-app grid gap-6 py-10 lg:grid-cols-[240px_1fr]">
    <aside class="card h-fit">
        <h2 class="font-bold">Filter pencarian</h2>
        <form method="GET" action="{{ route('jobs.freelance') }}">
            <input type="hidden" name="q" value="{{ old('q', $filters['q'] ?? '') }}">

            <label class="field-label mt-5" for="job-kecamatan">Kecamatan</label>
            <select class="field" id="job-kecamatan" name="kecamatan">
                <option value="">Semua</option>
                @foreach ($kecamatanList as $kecamatan)
                    <option value="{{ $kecamatan }}" @selected(old('kecamatan', $filters['kecamatan'] ?? '') === $kecamatan)>{{ $kecamatan }}</option>
                @endforeach
            </select>

            <label class="field-label mt-5" for="job-kategori">Kategori pekerjaan</label>
            <select class="field" id="job-kategori" name="kategori">
                <option value="">Semua</option>
                @foreach ($kategoriList as $nilai => $label)
                    <option value="{{ $nilai }}" @selected(old('kategori', $filters['kategori'] ?? '') === $nilai)>{{ $label }}</option>
                @endforeach
            </select>

            <label class="field-label mt-5" for="job-metode">Metode kerja</label>
            <select class="field" id="job-metode" name="metode">
                <option value="">Semua</option>
                @foreach ($metodeList as $nilai => $label)
                    <option value="{{ $nilai }}" @selected(old('metode', $filters['metode'] ?? '') === $nilai)>{{ $label }}</option>
                @endforeach
            </select>

            <label class="field-label mt-5" for="job-jenis">Jenis pekerjaan</label>
            <select class="field" id="job-jenis" name="jenis">
                <option value="">Semua</option>
                @foreach ($jenisList as $nilai => $label)
                    <option value="{{ $nilai }}" @selected(old('jenis', $filters['jenis'] ?? '') === $nilai)>{{ $label }}</option>
                @endforeach
            </select>

            <label class="field-label mt-5" for="job-gaji-min">Bayaran minimal</label>
            <input class="field" id="job-gaji-min" type="number" min="0" step="100000" name="gaji_min" value="{{ old('gaji_min', $filters['gaji_min'] ?? '') }}" placeholder="Mis. 500000">

            <label class="field-label mt-5" for="job-gaji-max">Bayaran maksimal</label>
            <input class="field" id="job-gaji-max" type="number" min="0" step="100000" name="gaji_max" value="{{ old('gaji_max', $filters['gaji_max'] ?? '') }}" placeholder="Mis. 1500000">

            <button class="btn-primary mt-5 w-full" type="submit">Terapkan Filter</button>
        </form>
        <a class="mt-3 block text-sm text-slate-500 hover:text-askarsa" href="{{ route('jobs.freelance') }}">Reset filter</a>
    </aside>

    <div>
        <div class="flex justify-between"><b>{{ count($jobs) }} proyek freelance ditemukan</b><span class="text-xs text-slate-500">Urutkan: Terbaru</span></div>
        @if ($adaFilter)
            <p class="mt-2 text-xs text-slate-500">
                Filter aktif:
                @if (! empty($filters['q'])) kata kunci “{{ $filters['q'] }}” @endif
                @if (! empty($filters['kecamatan'])) · kecamatan {{ $filters['kecamatan'] }} @endif
                @if (! empty($filters['kategori'])) · kategori {{ $kategoriList[$filters['kategori']] ?? $filters['kategori'] }} @endif
                @if (! empty($filters['metode'])) · metode {{ $metodeList[$filters['metode']] ?? $filters['metode'] }} @endif
                @if (! empty($filters['jenis'])) · jenis {{ $jenisList[$filters['jenis']] ?? $filters['jenis'] }} @endif
                @if (isset($filters['gaji_min'])) · bayaran ≥ Rp{{ number_format($filters['gaji_min'], 0, ',', '.') }} @endif
                @if (isset($filters['gaji_max'])) · bayaran ≤ Rp{{ number_format($filters['gaji_max'], 0, ',', '.') }} @endif
            </p>
        @endif
        <div class="mt-4 grid gap-4 md:grid-cols-2">
            @forelse($jobs as $job)
                @include('components.job-card',['job'=>$job])
            @empty
                <div class="card flex flex-col items-center justify-center gap-3 p-10 text-center md:col-span-2">
                    <p class="text-sm font-semibold text-askarsa-ink">Tidak ada lowongan yang cocok dengan filter ini.</p>
                    <p class="text-xs text-slate-500">Coba ubah kata kunci atau reset filter untuk melihat semua lowongan.</p>
                    <a class="btn-outline" href="{{ route('jobs.freelance') }}">Reset filter</a>
                </div>
            @endforelse
        </div>
    </div>
</section>
@else
@php
    $filters = $filters ?? [];
    $adaFilter = ! empty(array_filter($filters, fn ($nilai) => $nilai !== null && $nilai !== ''));
@endphp
<section class="bg-askarsa-mint py-10">
    <div class="container-app">
        <div class="flex flex-col gap-6 md:flex-row md:items-end md:justify-between">
            <div>
                <p class="text-xs text-slate-500">Beranda / Full-Time</p>
                <p class="eyebrow mt-6">Katalog full-time</p>
                <h1 class="mt-2 text-4xl font-black">Temukan tempat Anda bertumbuh.</h1>
                <p class="muted mt-2">Temukan peluang kerja dari pemberi kerja lokal di Kabupaten Banyumas.</p>
            </div>
            @unless (auth()->check() && auth()->user()->isAdmin())
            <a href="{{ auth()->check() ? route('dashboard.create-job', ['kategori' => 'Full-Time']) : route('login') }}" class="btn-primary w-full shrink-0 md:w-auto">Pasang lowongan full-time</a>
            @endunless
        </div>
        <form method="GET" action="{{ route('jobs.fulltime') }}" class="mt-6 flex gap-3">
            <input class="field" type="search" name="q" value="{{ old('q', $filters['q'] ?? '') }}" placeholder="Cari judul atau pemberi kerja">
            @foreach(['kecamatan', 'metode', 'pendidikan', 'gaji_min', 'gaji_max'] as $kunci)
                @if(isset($filters[$kunci]))
                    <input type="hidden" name="{{ $kunci }}" value="{{ $filters[$kunci] }}">
                @endif
            @endforeach
            <button class="btn-primary" type="submit">Cari</button>
        </form>
    </div>
</section>

<section class="container-app grid gap-6 py-10 lg:grid-cols-[240px_1fr]">
    <aside class="card h-fit">
        <h2 class="font-bold">Filter pencarian</h2>
        <form method="GET" action="{{ route('jobs.fulltime') }}">
            <input type="hidden" name="q" value="{{ old('q', $filters['q'] ?? '') }}">

            <label class="field-label mt-5" for="fulltime-kecamatan">Kecamatan</label>
            <select class="field" id="fulltime-kecamatan" name="kecamatan">
                <option value="">Semua</option>
                @foreach ($kecamatanList as $kecamatan)
                    <option value="{{ $kecamatan }}" @selected(old('kecamatan', $filters['kecamatan'] ?? '') === $kecamatan)>{{ $kecamatan }}</option>
                @endforeach
            </select>

            <label class="field-label mt-5" for="fulltime-metode">Metode kerja</label>
            <select class="field" id="fulltime-metode" name="metode">
                <option value="">Semua</option>
                @foreach ($metodeList as $nilai => $label)
                    <option value="{{ $nilai }}" @selected(old('metode', $filters['metode'] ?? '') === $nilai)>{{ $label }}</option>
                @endforeach
            </select>

            <label class="field-label mt-5" for="fulltime-pendidikan">Pendidikan minimum</label>
            <select class="field" id="fulltime-pendidikan" name="pendidikan">
                <option value="">Semua</option>
                @foreach ($pendidikanList as $nilai => $label)
                    <option value="{{ $nilai }}" @selected(old('pendidikan', $filters['pendidikan'] ?? '') === $nilai)>{{ $label }}</option>
                @endforeach
            </select>

            <label class="field-label mt-5" for="fulltime-gaji-min">Gaji bulanan minimal</label>
            <input class="field" id="fulltime-gaji-min" type="number" min="0" step="100000" name="gaji_min" value="{{ old('gaji_min', $filters['gaji_min'] ?? '') }}" placeholder="Mis. 2000000">

            <label class="field-label mt-5" for="fulltime-gaji-max">Gaji bulanan maksimal</label>
            <input class="field" id="fulltime-gaji-max" type="number" min="0" step="100000" name="gaji_max" value="{{ old('gaji_max', $filters['gaji_max'] ?? '') }}" placeholder="Mis. 4000000">

            <button class="btn-primary mt-5 w-full" type="submit">Terapkan Filter</button>
        </form>
        <a class="mt-3 block text-sm text-slate-500 hover:text-askarsa" href="{{ route('jobs.fulltime') }}">Reset filter</a>
    </aside>

    <div>
        <div class="flex justify-between">
            <b>{{ count($jobs) }} lowongan full-time ditemukan</b>
            <span class="text-xs text-slate-500">Urutkan: Terbaru</span>
        </div>
        @if ($adaFilter)
            <p class="mt-2 text-xs text-slate-500">
                Filter aktif:
                @if (! empty($filters['q'])) kata kunci “{{ $filters['q'] }}” @endif
                @if (! empty($filters['kecamatan'])) · kecamatan {{ $filters['kecamatan'] }} @endif
                @if (! empty($filters['metode'])) · metode {{ $metodeList[$filters['metode']] ?? $filters['metode'] }} @endif
                @if (! empty($filters['pendidikan'])) · pendidikan {{ $pendidikanList[$filters['pendidikan']] ?? $filters['pendidikan'] }} @endif
                @if (isset($filters['gaji_min'])) · gaji ≥ Rp{{ number_format($filters['gaji_min'], 0, ',', '.') }} @endif
                @if (isset($filters['gaji_max'])) · gaji ≤ Rp{{ number_format($filters['gaji_max'], 0, ',', '.') }} @endif
            </p>
        @endif
        <div class="mt-4 grid gap-4 md:grid-cols-2">
            @forelse($jobs as $job)
                @include('components.job-card',['job'=>$job])
            @empty
                <div class="card flex flex-col items-center justify-center gap-3 p-10 text-center md:col-span-2">
                    <p class="text-sm font-semibold text-askarsa-ink">Tidak ada lowongan yang cocok dengan filter ini.</p>
                    <p class="text-xs text-slate-500">Coba ubah kata kunci atau reset filter untuk melihat semua lowongan.</p>
                    <a class="btn-outline" href="{{ route('jobs.fulltime') }}">Reset filter</a>
                </div>
            @endforelse
        </div>
    </div>
</section>
@endif
@endsection
