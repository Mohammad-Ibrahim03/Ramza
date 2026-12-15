<section class="admin-kpis admin-page-stats" aria-label="Support workload">
    @foreach($workload as [$label,$total,$key])
        <a class="admin-surface admin-kpi text-decoration-none" href="{{ match($key) {
            'support' => '#support-inbox',
            'applications' => route('admin.operations', ['section'=>$key,'application_status'=>'pending']),
            'reported-reviews' => route('admin.operations', ['section'=>$key,'pending'=>1]),
            default => route('admin.operations', $key),
        } }}">
            <div><h2>{{ $label }}</h2><span class="admin-kpi-icon">&nearr;</span></div>
            <strong>{{ number_format($total) }}</strong>
        </a>
    @endforeach
</section>
