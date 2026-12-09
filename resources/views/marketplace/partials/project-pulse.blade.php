<div class="project-pulse" data-project-pulse data-url="{{ route('workspace.pulse') }}" data-intent-url="{{ route('workspace.pulse.intent') }}" @if(request()->routeIs('home')) data-auto-open @endif>
    <section class="project-pulse-panel" id="project-pulse-panel" aria-labelledby="project-pulse-title" hidden
        data-portfolio="{{ route('portfolio.edit') }}" data-jobs="{{ route('jobs.index') }}"
        data-membership="{{ route('subscriptions.index') }}" data-support="{{ route('support.index') }}"
        data-account="{{ route('account.show') }}" data-chat="{{ route('conversations.index') }}">
        <header>
            <div>
                <h2 id="project-pulse-title">Project Pulse</h2>
                <p>Workspace updates and help with RAMZA</p>
            </div>
            <button type="button" data-pulse-close aria-label="Close Project Pulse">&times;</button>
        </header>
        <div class="project-pulse-prompts" aria-label="Ask about your workspace">
            <button type="button" data-pulse-tab="week" aria-pressed="true">What’s due?</button>
            <button type="button" data-pulse-tab="projects" aria-pressed="false">My projects</button>
            <button type="button" data-pulse-tab="payments" aria-pressed="false">Who paid?</button>
        </div>
        <div class="project-pulse-content">
            <p data-pulse-summary role="status"></p>
            <ul data-pulse-items></ul>
            <button type="button" data-pulse-more hidden>Show more</button>
        </div>
        <form class="project-pulse-question" data-pulse-question autocomplete="off">
            <input type="text" maxlength="180" aria-label="Ask about work or how to use RAMZA" placeholder="Ask about your work on RAMZA…" required>
            <button type="submit">Ask</button>
        </form>
        <footer><a href="{{ route('calendar.index') }}">Open calendar</a><a href="{{ route('workspace.projects') }}">All projects</a></footer>
    </section>
    <button type="button" class="project-pulse-launch" aria-label="Project Pulse assistant" title="Project Pulse" aria-controls="project-pulse-panel" aria-expanded="false" data-pulse-launch>
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <rect x="4" y="7.5" width="16" height="12" rx="4"/><path d="M12 4v3.5M2 12v3m20-3v3m-12.5 1h5"/>
            <circle cx="9" cy="12" r=".7" fill="currentColor"/><circle cx="15" cy="12" r=".7" fill="currentColor"/>
        </svg>
    </button>
</div>
