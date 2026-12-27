@if(auth()->id() === $project->client_id && $project->canReceiveTip() && !$tip)
    <section class="panel section" aria-label="Project tip">
        <button type="button" class="btn btn-outline-primary" data-open-dialog="project-tip">Send a tip</button>
    </section>
    <dialog class="operation-dialog" id="project-tip" aria-labelledby="project-tip-heading"
        @if(session('offer_project_tip') === $project->id || $errors->has('tip_amount')) data-auto-dialog @endif>
        <form class="dialog-close" method="dialog"><button class="btn btn-outline-primary" aria-label="Close">&times;</button></form>
        <h2 id="project-tip-heading">Send a tip?</h2>
        <p>Thank your freelancer with an optional tip. Ramza takes no commission on tips.</p>
        @include('marketplace.partials.tip-form', ['tipProject' => $project, 'tipTitle' => $proposal->displayTitle(), 'tipCurrency' => $invoice->currency])
        <form method="dialog"><button class="btn btn-outline-primary">Not now</button></form>
    </dialog>
@endif
@if(!$project->client_completed_at && auth()->id() === $project->client_id && $project->status === 'released')
        <section class="panel section">
            <h2>Finish your project</h2>
            <p>Mark your work complete. You can still open a support case before the original deadline.</p>
            <form method="POST" action="{{ route('projects.complete', $project) }}">@csrf
                <button class="btn btn-primary">Mark project complete</button>
            </form>
        </section>
    @endif
