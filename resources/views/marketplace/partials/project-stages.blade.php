@php
    $activeStage = $project->workflowStage();
    $steps = ['Deposit', 'In progress', 'Delivery', 'Final payment', 'Review', 'Complete'];
    $complete = $project->status === 'completed';
@endphp
<ol class="project-stage-list" aria-label="Project milestones">
    @foreach($steps as $stageIndex => $step)
        <li @class(['is-done' => $stageIndex < $activeStage || $complete, 'is-current' => $stageIndex === $activeStage && !$complete]) @if($stageIndex === $activeStage) aria-current="step" @endif>
            <span aria-hidden="true">{{ $stageIndex < $activeStage || $complete ? '✓' : $loop->iteration }}</span><small>{{ $step }}</small>
        </li>
    @endforeach
</ol>
