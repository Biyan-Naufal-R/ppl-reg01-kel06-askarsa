@extends('layouts.app')

@section('title', 'Kelola Akun - ASKARSA Admin')

@section('content')
<section class="container-app py-8">
    <p class="text-xs text-slate-400">Admin / Akun</p>
    <h1 class="mt-2 text-3xl font-black text-askarsa-ink">Kelola Akun</h1>
    <p class="muted mt-1 text-sm">Aktifkan atau nonaktifkan akses pengguna. Tindakan perubahan status wajib disertai alasan dan konfirmasi.</p>

    <div class="mt-6 space-y-5">
        <form method="GET" action="{{ route('admin.users') }}" class="card flex flex-wrap gap-3">
            <input type="search" name="q" value="{{ $q }}" placeholder="Cari nama atau email..." class="min-w-0 flex-1 rounded-lg border border-slate-200 px-3 py-2 text-sm">
            <button type="submit" class="btn-primary !px-4 !py-2 !text-sm">Cari</button>
            @if ($q !== '')<a href="{{ route('admin.users') }}" class="btn-secondary !px-4 !py-2 !text-sm">Reset</a>@endif
        </form>

        <div class="card overflow-x-auto">
            <table class="w-full min-w-[640px] text-left text-sm">
                <thead class="bg-slate-50 text-xs text-slate-500">
                    <tr>
                        <th class="p-3">Nama & Email</th>
                        <th class="p-3">Role</th>
                        <th class="p-3">Status</th>
                        <th class="p-3">Tindakan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($akun as $user)
                        @php
                            $modalId = 'modal-status-akun-'.$user->id;
                            $formId = 'form-status-akun-'.$user->id;
                            $targetIni = (string) old('target_user_id') === (string) $user->id;
                            $popupTerbuka = $errors->any() && $targetIni;
                            $alasanLama = $targetIni ? old('alasan') : '';
                            $keteranganLama = $targetIni ? old('keterangan') : '';
                        @endphp
                        <tr>
                            <td class="p-3 align-top">
                                <p class="font-semibold text-askarsa-ink">{{ $user->name }}</p>
                                <p class="text-xs text-slate-400 break-all">{{ $user->email }}</p>
                            </td>
                            <td class="p-3 align-top text-xs text-slate-600">{{ $user->role }}</td>
                            <td class="p-3 align-top">
                                <span class="pill {{ $user->aktif ? 'bg-emerald-100 text-emerald-700' : 'bg-red-100 text-red-700' }}">
                                    {{ $user->aktif ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td class="p-3 align-top">
                                @if ((int) $user->id === (int) $adminId)
                                    <span class="text-xs text-slate-400">Akun Anda sendiri</span>
                                @else
                                    <button
                                        type="button"
                                        class="btn-outline !px-3 !py-1.5 !text-xs {{ $user->aktif ? '!text-red-700 !border-red-200 hover:!bg-red-50' : '!text-emerald-700 !border-emerald-200 hover:!bg-emerald-50' }}"
                                        data-modal-open="{{ $modalId }}"
                                    >
                                        {{ $user->aktif ? 'Nonaktifkan' : 'Aktifkan' }}
                                    </button>

                                    <div id="{{ $modalId }}" class="{{ $popupTerbuka ? '' : 'hidden' }} fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 p-4" role="dialog" aria-modal="true" aria-labelledby="{{ $modalId }}-title">
                                        <div class="w-full max-w-lg rounded-2xl bg-white p-6 shadow-xl">
                                            <div class="flex items-start justify-between gap-4">
                                                <div>
                                                    <p class="text-xs font-semibold tracking-wide text-slate-400 uppercase">Konfirmasi tindakan</p>
                                                    <h2 id="{{ $modalId }}-title" class="mt-1 text-xl font-bold text-askarsa-ink">
                                                        {{ $user->aktif ? 'Nonaktifkan Akun' : 'Aktifkan Akun' }}
                                                    </h2>
                                                    <p class="mt-2 text-sm text-slate-600">
                                                        Akun: <span class="font-semibold text-askarsa-ink">{{ $user->name }}</span>
                                                        <span class="text-slate-400">({{ $user->email }})</span>
                                                    </p>
                                                </div>
                                                <button type="button" class="rounded-lg px-2 py-1 text-slate-400 hover:bg-slate-100 hover:text-slate-700" data-modal-close="{{ $modalId }}" aria-label="Tutup popup">X</button>
                                            </div>

                                            @if ($popupTerbuka && $errors->any())
                                                <div class="mt-4 rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-700">
                                                    <ul class="list-disc space-y-1 pl-5">
                                                        @foreach ($errors->all() as $error)
                                                            <li>{{ $error }}</li>
                                                        @endforeach
                                                    </ul>
                                                </div>
                                            @endif

                                            <form method="POST" action="{{ route('admin.users.status', $user) }}" class="mt-5 space-y-4">
                                                @csrf
                                                <input type="hidden" name="aktif" value="{{ $user->aktif ? 0 : 1 }}">
                                                <input type="hidden" name="target_user_id" value="{{ $user->id }}">

                                                @if ($user->aktif)
                                                    <div>
                                                        <label class="field-label" for="alasan-{{ $formId }}">Alasan menonaktifkan akun *</label>
                                                        <select class="field {{ $popupTerbuka && $errors->has('alasan') ? '!border-red-400' : '' }}" id="alasan-{{ $formId }}" name="alasan" data-alasan-select="{{ $formId }}" required>
                                                            <option value="">Pilih alasan</option>
                                                            @foreach (\App\Http\Requests\UpdateStatusAkunRequest::ALASAN_NONAKTIF as $alasan)
                                                                <option value="{{ $alasan }}" @selected($alasanLama === $alasan)>{{ $alasan }}</option>
                                                            @endforeach
                                                        </select>
                                                        @if ($popupTerbuka)
                                                            @error('alasan')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                                                        @endif
                                                    </div>

                                                    <div id="keterangan-wrap-{{ $formId }}" class="{{ $alasanLama === 'Lainnya' ? '' : 'hidden' }}">
                                                        <label class="field-label" for="keterangan-{{ $formId }}">Keterangan (wajib jika memilih Lainnya) *</label>
                                                        <textarea class="field min-h-24 {{ $popupTerbuka && $errors->has('keterangan') ? '!border-red-400' : '' }}" id="keterangan-{{ $formId }}" name="keterangan" rows="3" placeholder="Jelaskan alasan penonaktifan jika memilih Lainnya">{{ $keteranganLama }}</textarea>
                                                        @if ($popupTerbuka)
                                                            @error('keterangan')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                                                        @endif
                                                    </div>
                                                @else
                                                    <div>
                                                        <label class="field-label" for="alasan-{{ $formId }}">Alasan pengaktifan kembali *</label>
                                                        <textarea class="field min-h-24 {{ $popupTerbuka && $errors->has('alasan') ? '!border-red-400' : '' }}" id="alasan-{{ $formId }}" name="alasan" rows="3" minlength="10" maxlength="1000" required placeholder="Tulis alasan pengaktifan kembali (minimal 10 karakter)">{{ $alasanLama }}</textarea>
                                                        @if ($popupTerbuka)
                                                            @error('alasan')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                                                        @endif
                                                    </div>
                                                    @if ($user->alasan_nonaktif)
                                                        <p class="text-xs text-slate-500">Alasan nonaktif sebelumnya: <span class="font-medium text-slate-700">{{ $user->alasan_nonaktif }}</span></p>
                                                    @endif
                                                @endif

                                                <label class="flex items-start gap-2 text-sm text-slate-600">
                                                    <input class="mt-1" type="checkbox" name="konfirmasi" value="1" {{ $popupTerbuka && old('konfirmasi') ? 'checked' : '' }} required>
                                                    <span>Saya mengonfirmasi tindakan {{ $user->aktif ? 'menonaktifkan' : 'mengaktifkan kembali' }} akun ini.</span>
                                                </label>
                                                @if ($popupTerbuka)
                                                    @error('konfirmasi')<p class="-mt-2 text-xs text-red-600">{{ $message }}</p>@enderror
                                                @endif

                                                <div class="flex flex-wrap justify-end gap-3 pt-2">
                                                    <button type="button" class="btn-secondary !px-4 !py-2 !text-sm" data-modal-close="{{ $modalId }}">Batal</button>
                                                    <button type="submit" class="btn-primary !px-4 !py-2 !text-sm {{ $user->aktif ? '!bg-red-600 hover:!bg-red-700' : '' }}">
                                                        {{ $user->aktif ? 'Nonaktifkan' : 'Aktifkan' }}
                                                    </button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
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
</section>

<script>
document.addEventListener('change', function (e) {
    var select = e.target.closest('[data-alasan-select]');
    if (!select) return;
    var wrap = document.getElementById('keterangan-wrap-' + select.dataset.alasanSelect);
    if (!wrap) return;
    var isLainnya = select.value === 'Lainnya';
    wrap.classList.toggle('hidden', !isLainnya);
    var textarea = wrap.querySelector('textarea');
    if (textarea) textarea.required = isLainnya;
});

document.addEventListener('click', function (e) {
    var close = e.target.closest('[data-modal-close]');
    if (close) {
        var modal = document.getElementById(close.dataset.modalClose);
        if (modal) modal.classList.add('hidden');
    }
    // backdrop click
    if (e.target.matches('[role="dialog"]')) {
        e.target.classList.add('hidden');
    }
});

document.addEventListener('keydown', function (e) {
    if (e.key !== 'Escape') return;
    document.querySelectorAll('[role="dialog"]').forEach(function (modal) {
        modal.classList.add('hidden');
    });
});
</script>
@endsection
