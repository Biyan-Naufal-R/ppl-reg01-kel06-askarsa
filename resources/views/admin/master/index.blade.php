@extends('layouts.app')

@section('title', 'Master Data — ASKARSA Admin')

@section('content')
<section class="container-app py-8">
    <p class="text-xs text-slate-400">Admin / Referensi</p>
    <h1 class="mt-2 text-3xl font-black text-askarsa-ink">Master Data</h1>
    <p class="muted mt-1 text-sm">Kelola kategori jasa, jenis lowongan, dan wilayah layanan. Data yang sudah dipakai tidak dihapus permanen, hanya dinonaktifkan.</p>

    <div class="mt-6 grid gap-6 lg:grid-cols-[230px_minmax(0,1fr)]">
        @include('components.admin-sidebar')

        <div class="min-w-0 space-y-6">
            <div class="card">
                <h2 class="text-lg font-bold">Tambah Kategori / Jenis</h2>
                <form method="POST" action="{{ route('admin.master.kategori.store') }}" class="mt-4 grid gap-3 sm:grid-cols-4" novalidate>
                    @csrf
                    <div>
                        <label class="field-label" for="k-grup">Grup *</label>
                        <select id="k-grup" name="grup" class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-sm">
                            @foreach ($grupList as $kode => $label)<option value="{{ $kode }}" @selected(old('grup') === $kode)>{{ $label }}</option>@endforeach
                        </select>
                    </div>
                    <div>
                        <label class="field-label" for="k-kode">Kode *</label>
                        <input id="k-kode" name="kode" value="{{ old('kode') }}" placeholder="mis. laundry" class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="field-label" for="k-label">Label *</label>
                        <input id="k-label" name="label" value="{{ old('label') }}" placeholder="mis. Laundry" class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-sm">
                    </div>
                    <div class="flex items-end">
                        <button type="submit" class="btn-primary w-full !py-2 !text-sm">Tambah</button>
                    </div>
                    @error('kode')<p class="text-xs text-red-600 sm:col-span-4">{{ $message }}</p>@enderror
                    @error('grup')<p class="text-xs text-red-600 sm:col-span-4">{{ $message }}</p>@enderror
                </form>

                <div class="mt-6 overflow-x-auto">
                    <table class="w-full min-w-[620px] text-left text-sm">
                        <thead class="bg-slate-50 text-xs text-slate-500"><tr>
                            <th class="p-3">Grup</th><th class="p-3">Kode</th><th class="p-3">Label</th><th class="p-3">Status</th><th class="p-3">Ubah</th>
                        </tr></thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($kategori as $item)
                                <tr>
                                    <td class="p-3 text-xs text-slate-500">{{ $grupList[$item->grup] ?? $item->grup }}</td>
                                    <td class="p-3 font-mono text-xs">{{ $item->kode }}</td>
                                    <td class="p-3 font-medium">{{ $item->label }}</td>
                                    <td class="p-3"><span class="pill {{ $item->aktif ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-600' }}">{{ $item->aktif ? 'Aktif' : 'Nonaktif' }}</span></td>
                                    <td class="p-3">
                                        <form method="POST" action="{{ route('admin.master.kategori.update', $item) }}" class="flex flex-wrap items-center gap-2">
                                            @csrf @method('PUT')
                                            <input type="text" name="label" value="{{ $item->label }}" required class="w-32 rounded-lg border border-slate-200 px-2 py-1 text-xs">
                                            <select name="aktif" class="rounded-lg border border-slate-200 px-2 py-1 text-xs">
                                                <option value="1" @selected($item->aktif)>Aktif</option>
                                                <option value="0" @selected(! $item->aktif)>Nonaktif</option>
                                            </select>
                                            <button type="submit" class="btn-outline !px-3 !py-1 !text-xs">Simpan</button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="card">
                <h2 class="text-lg font-bold">Tambah Wilayah (Kecamatan)</h2>
                <form method="POST" action="{{ route('admin.master.wilayah.store') }}" class="mt-4 grid gap-3 sm:grid-cols-3" novalidate>
                    @csrf
                    <div>
                        <label class="field-label" for="w-kode">Kode / Nama *</label>
                        <input id="w-kode" name="kode" value="{{ old('kode') }}" placeholder="mis. Purwokerto Barat" class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="field-label" for="w-label">Label Tampilan *</label>
                        <input id="w-label" name="label" value="{{ old('label') }}" placeholder="mis. Purwokerto Barat" class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-sm">
                    </div>
                    <div class="flex items-end">
                        <button type="submit" class="btn-primary w-full !py-2 !text-sm">Tambah</button>
                    </div>
                    @error('kode')<p class="text-xs text-red-600 sm:col-span-3">{{ $message }}</p>@enderror
                </form>

                <div class="mt-6 overflow-x-auto">
                    <table class="w-full min-w-[520px] text-left text-sm">
                        <thead class="bg-slate-50 text-xs text-slate-500"><tr>
                            <th class="p-3">Kode</th><th class="p-3">Label</th><th class="p-3">Status</th><th class="p-3">Ubah</th>
                        </tr></thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($wilayah as $item)
                                <tr>
                                    <td class="p-3 font-medium">{{ $item->kode }}</td>
                                    <td class="p-3">{{ $item->label }}</td>
                                    <td class="p-3"><span class="pill {{ $item->aktif ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-600' }}">{{ $item->aktif ? 'Aktif' : 'Nonaktif' }}</span></td>
                                    <td class="p-3">
                                        <form method="POST" action="{{ route('admin.master.wilayah.update', $item) }}" class="flex flex-wrap items-center gap-2">
                                            @csrf @method('PUT')
                                            <input type="text" name="label" value="{{ $item->label }}" required class="w-36 rounded-lg border border-slate-200 px-2 py-1 text-xs">
                                            <select name="aktif" class="rounded-lg border border-slate-200 px-2 py-1 text-xs">
                                                <option value="1" @selected($item->aktif)>Aktif</option>
                                                <option value="0" @selected(! $item->aktif)>Nonaktif</option>
                                            </select>
                                            <button type="submit" class="btn-outline !px-3 !py-1 !text-xs">Simpan</button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
