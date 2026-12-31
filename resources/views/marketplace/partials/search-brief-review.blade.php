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
        <div data-brief-compose>
            <label for="brief-message">Your message</label>
            <div class="brief-compose-row">
                <textarea id="brief-message" class="form-control" name="message" rows="2" maxlength="1800" required></textarea>
                <button type="submit" class="btn btn-primary" data-brief-next aria-label="Send" title="Send">
                    <svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round" stroke-linecap="round" aria-hidden="true">
                        <path d="M22 2 15 22l-4-9-9-4L22 2ZM11 13 22 2"/>
                    </svg>
                </button>
            </div>
        </div>
        <label data-brief-result hidden>Search brief<textarea class="form-control" name="brief" rows="5" maxlength="3000"></textarea></label>
        <p role="status" class="mb-0" data-brief-status></p>
        <div class="actions">
            <button type="button" class="btn btn-outline-primary" data-brief-skip hidden>Skip</button>
            <button type="button" class="btn btn-primary" data-brief-use hidden>Use brief to find talent</button>
        </div>
    </form>
</aside>
<script src="{{ \App\Support\PageAsset::url('js/search-brief-review.js', '?v=brief-reload') }}" defer></script>
