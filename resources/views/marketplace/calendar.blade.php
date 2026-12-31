@extends('layouts.app')

@section('title', 'Project calendar')
@push('styles')
    <link rel="stylesheet" href="{{ \App\Support\PageAsset::url('css/project-calendar.css', '?v=calendar-contrast') }}">
@endpush

@section('content')
@php
    $monthKey = $month->format('Y-m');
    $first = $month->startOfWeek(\Carbon\CarbonInterface::MONDAY);
    $last = $month->endOfMonth()->endOfWeek(\Carbon\CarbonInterface::SUNDAY)->startOfDay();
@endphp
<header class="panel workspace-banner">
    <a class="text-link page-back" href="{{ route('home') }}">&larr; Workspace</a>
    <h1>Project calendar</h1>
    <div class="actions">
        <span class="pill">{{ $counts->sum() }} deadlines this month</span>
        @if($overdue)<span class="pill calendar-overdue">{{ $overdue }} overdue</span>@endif
    </div>
</header>
@include('marketplace.partials.freelancer-page-stats')
<div class="calendar-layout section">
    <section class="panel" aria-labelledby="calendar-month">
        <div class="calendar-heading">
            <h2 id="calendar-month">{{ $month->format('F Y') }}</h2>
            <nav class="actions" aria-label="Calendar months">
                <a class="btn btn-outline-primary" href="{{ route('calendar.index', ['month' => $month->subMonth()->format('Y-m')]) }}" aria-label="Previous month">&larr;</a>
                <a class="btn btn-outline-primary" href="{{ route('calendar.index') }}">Today</a>
                <a class="btn btn-outline-primary" href="{{ route('calendar.index', ['month' => $month->addMonth()->format('Y-m')]) }}" aria-label="Next month">&rarr;</a>
            </nav>
        </div>
        <div class="calendar-grid">
            @foreach(['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $weekday)
                <span class="calendar-weekday">{{ $weekday }}</span>
            @endforeach
            @for($date = $first; $date->lte($last); $date = $date->addDay())
                @php($key = $date->toDateString())
                @if($date->month !== $month->month)
                    <span class="calendar-day calendar-outside" aria-hidden="true">{{ $date->day }}</span>
                @else
                    @php($count = (int) $counts->get($key, 0))
                    <a @class(['calendar-day', 'calendar-weekend' => $date->dayOfWeekIso >= 6, 'calendar-has-work' => $count, 'calendar-today' => $date->isSameDay($today)])
                        href="{{ route('calendar.index', ['month' => $monthKey, 'day' => $key]) }}"
                        @if($day === $key) aria-current="true" @endif
                        aria-label="{{ $date->format('F j, Y') }}, {{ $count }} {{ Str::plural('deadline', $count) }}">
                        <span>{{ $date->day }}</span>@if($count)<small>{{ $count }} <span class="calendar-due-label">due</span></small>@endif
                    </a>
                @endif
            @endfor
        </div>
    </section>
    <section class="panel calendar-agenda" aria-labelledby="agenda-heading">
        <h2 id="agenda-heading">Weekly deadlines</h2>
        <p class="text-muted">{{ $week->format('M j') }} – {{ $week->addDays(6)->format('M j') }}</p>
        <nav class="actions" aria-label="Agenda weeks">
            @foreach([-7 => 'Previous week', 7 => 'Next week'] as $offset => $label)
                @php($target = $week->addDays($offset))
                <a class="text-link" href="{{ route('calendar.index', ['month' => $target->format('Y-m'), 'day' => $target->toDateString()]) }}">{{ $label }}</a>
            @endforeach
        </nav>
        <ul class="workspace-list">
            @forelse($agenda as $project)
                <li>
                    <a class="text-link" href="{{ route('calendar.index', array_filter(['month' => $monthKey, 'day' => $day, 'page' => $agenda->currentPage(), 'project' => $project->id])) }}#project-checklist"
                        @if($selected?->id === $project->id) aria-current="true" @endif>{{ $project->proposal->displayTitle() }}</a>
                    <small>@include('layouts.partials.local-time', ['value' => $project->deadline_at]) · {{ \App\Models\Project::STATUS_LABELS[$project->status] ?? Str::headline($project->status) }}</small>
                </li>
            @empty
                <li>No project deadlines this week.</li>
            @endforelse
        </ul>
        {{ $agenda->links() }}
    </section>
</div>
@if($selected)
    <section class="panel section" id="project-checklist" aria-labelledby="checklist-heading">
        <div class="calendar-heading">
            <div><h2 id="checklist-heading">{{ $selected->proposal->displayTitle() }}</h2>
                <p class="text-muted">Requirements checklist · {{ count($finished) }} of {{ count($requirements) }} done</p></div>
            <a class="btn btn-outline-primary" href="{{ route('projects.show', $selected) }}">Open project &nearr;</a>
        </div>
        @if($requirements)
            <progress class="calendar-progress" max="{{ count($requirements) }}" value="{{ count($finished) }}" aria-label="Completed requirements"></progress>
        @endif
        <ul class="workspace-list calendar-tasks">
            @forelse($requirements as $index => $requirement)
                @php($done = in_array($index, $finished, true))
                <li @class(['calendar-task', 'is-done' => $done])>
                    <form method="POST" action="{{ route('calendar.checklist', [$selected, $index]) }}">@csrf @method('PATCH')
                        <input type="hidden" name="completed" value="{{ $done ? '0' : '1' }}">
                        <button type="submit" class="calendar-check" aria-pressed="{{ $done ? 'true' : 'false' }}" @disabled($selected->status === 'cancelled')
                            aria-label="{{ $done ? 'Mark incomplete' : 'Mark complete' }}: {{ Str::limit($requirement, 80) }}">
                            <span aria-hidden="true">{{ $done ? '✓' : '○' }}</span>
                            <span>{{ $requirement }}</span>
                        </button>
                    </form>
                </li>
            @empty
                <li>No requirements were recorded for this project.</li>
            @endforelse
        </ul>
        <p class="text-muted">Checklist progress is private to you.</p>
    </section>
@endif
@endsection
