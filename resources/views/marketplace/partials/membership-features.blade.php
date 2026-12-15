<ul class="membership-features" role="list">
    @foreach($features as $feature)
        @php
            $symbol = match (true) {
                str_starts_with($feature, 'Everything in') => 'layers',
                str_contains($feature, 'Project Pulse') => 'pulse',
                str_contains($feature, 'AI briefs') => 'sparkles',
                str_contains($feature, 'Compare applicants') => 'people',
                str_contains($feature, 'delivered files') => 'checklist',
                str_contains($feature, 'CV') => 'document',
                str_contains($feature, 'active job') => 'briefcase',
                str_contains($feature, 'profile views') => 'eye',
                str_contains($feature, 'boost'), str_contains($feature, 'reach') => 'trend',
                str_contains($feature, 'message') => 'message',
                str_contains($feature, 'Showcase') => 'overview',
                default => 'check',
            };
        @endphp
        <li>@include('layouts.partials.icon', ['icon' => $symbol])<span>{{ $feature }}</span></li>
    @endforeach
</ul>
