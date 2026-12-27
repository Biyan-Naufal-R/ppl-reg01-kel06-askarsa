<article class="card flex flex-col">
    <h3 class="text-lg font-bold text-askarsa-ink">{{ $job['title'] }}</h3>
    <p class="mt-1 text-sm font-medium text-slate-500">{{ $job['company'] }}</p>
    <p class="mt-3 text-lg font-bold text-askarsa">{{ $job['salary'] }}</p>
    <div class="mt-3 flex flex-wrap gap-2">
        @if(! empty($job['jenis']))
            @include('components.job-type-mode-badges',['job'=>$job])
        @else
            <span class="pill">{{ $job['type'] }}</span><span class="pill">{{ $job['mode'] }}</span>
        @endif
        @include('components.job-jenis-badge',['job'=>$job])
    </div>
    <p class="mt-4 text-sm text-slate-500">{{ $job['location'] }}</p>
    @if(! empty($job['pendidikan_label']))
        <p class="mt-2 text-xs text-slate-500">Pendidikan: {{ $job['pendidikan_label'] }}@if(! empty($job['jurusan'])) • {{ $job['jurusan'] }}@endif</p>
    @endif
    @if(! empty($job['created_at']))
        <p class="mt-3 text-xs text-slate-400">Dipublikasikan {{ $job['created_at'] }}</p>
    @endif
    <a class="mt-4 inline-block text-sm font-bold text-askarsa" href="{{ route('jobs.show',$job['slug']) }}">Lihat Detail →</a>
</article>
