@php
    $info = ! empty($job['jenis'])
        ? (\App\Support\MasterData::jenisLowongan()[$job['jenis']] ?? null)
        : null;
@endphp
@if ($info)
    <span class="inline-flex items-center rounded-full border px-3 py-1 text-[11px] font-semibold {{ $info['warna'] }}">{{ $info['label'] }}</span>
@endif
