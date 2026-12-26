@extends('layouts.app')

@section('title', 'Kelola Akun — ASKARSA Admin')

@section('content')
<section class="container-app py-8">
    <p class="text-xs text-slate-400">Admin / Akun</p>
    <h1 class="mt-2 text-3xl font-black text-askarsa-ink">Kelola Akun</h1>
    <p class="muted mt-1 text-sm">Aktifkan atau nonaktifkan akses pengguna. Akun nonaktif tidak dapat mengakses layanan.</p>

    <div class="mt-6 grid gap-6 lg:grid-cols-[230px_minmax(0,1fr)]">
        @include('components.admin-sidebar')

        <div class="min-w-0 space-y-5">
            <form method="GET" action="{{ route('admin.users') }}" class="card flex flex-wrap gap-3">
                <input type="search" name="q" value="{{ $q }}" placeholder="Cari nama atau email..." class="min-w-0 flex-1 rounded-lg border border-slate-200 px-3 py-2 text-sm">
                <button type="submit" class="btn-primary !px-4 !py-2 !text-sm">Cari</button>
                @if ($q !== '')<a href="{{ route('admin.users') }}" class="btn-secondary !px-4 !py-2 !text-sm">Reset</a>@endif
            </form>

            <div class="card overflow-x-auto">
                <table class="w-full min-w-[640px] text-left text-sm">
                    <thead class="bg-slate-50 text-xs text-slate-500"><tr>
                        <th class="p-3">Nama & Email</th><th class="p-3">Role</th><th class="p-3">Status</th><th class="p-3">Tindakan</th>
                    </tr></thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($akun as $user)
                            <tr>
                                <td class="p-3">
                                    <p class="font-semibold">{{ $user->name }}</p>
                                    <p class="text-xs text-slate-400">{{ $user->email }}</p>
                                </td>
                                <td class="p-3 text-xs uppercase">{{ $user->role }}</td>
                                <td class="p-3">
                                    <span class="pill {{ $user->aktif ? 'bg-emerald-100 text-emerald-700' : 'bg-red-100 text-red-700' }}">
                                        {{ $user->aktif ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </td>
                                <td class="p-3">
                                    @if ((int) $user->id === (int) $adminId)
                                        <span class="text-xs text-slate-400">Akun Anda sendiri</span>
                                    @else
                                        <form method="POST" action="{{ route('admin.users.status', $user) }}">
                                            @csrf
                                            <input type="hidden" name="aktif" value="{{ $user->aktif ? 0 : 1 }}">
                                            <button type="submit" class="btn-outline !px-3 !py-1.5 !text-xs {{ $user->aktif ? '!text-red-700' : '!text-emerald-700' }}">
                                                {{ $user->aktif ? 'Nonaktifkan' : 'Aktifkan' }}
                                            </button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="p-8 text-center text-sm text-slate-500">Akun tidak ditemukan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div>{{ $akun->links() }}</div>
        </div>
    </div>
</section>
@endsection
