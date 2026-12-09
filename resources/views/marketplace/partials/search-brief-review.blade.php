<aside id="search-brief-review" class="panel talent-brief-chat" aria-labelledby="search-brief-review-title"
    data-search-brief-url="{{ route('talent.review-brief') }}" hidden>
    <header class="section-head">
        <h2 id="search-brief-review-title">Review my request</h2>
        <button class="round-arrow" type="button" data-search-brief-close aria-label="Close brief chat">&times;</button>
    </header>
    <div class="talent-brief-transcript" role="log" aria-label="Brief conversation" data-brief-log>
        <p class="talent-brief-message">What are you looking to create? Tell me about your project.</p>
    </div>
    <form class="form-grid" data-search-brief-form>
        @csrf
        <label data-brief-compose>Your message<textarea class="form-control" name="message" rows="2" maxlength="1800" required></textarea></label>
        <label data-brief-result hidden>Search brief<textarea class="form-control" name="brief" rows="5" maxlength="3000"></textarea></label>
        <p role="status" class="mb-0" data-brief-status></p>
        <div class="actions">
            <button type="submit" class="btn btn-primary" data-brief-next>Send</button>
            <button type="button" class="btn btn-outline-primary" data-brief-skip hidden>Skip</button>
            <button type="button" class="btn btn-primary" data-brief-use hidden>Use brief to find talent</button>
        </div>
        <small class="text-muted">Project notes are sent to Gemini after contact details are masked.</small>
    </form>
</aside>
<script src="{{ asset('js/search-brief-review.js') }}?v=full-height-chat" defer></script>
