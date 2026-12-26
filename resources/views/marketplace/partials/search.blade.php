<form method="GET" action="{{ route('talent.index') }}" @class(['form-grid', 'landing-search glass-surface' => $compact ?? false]) data-analytics="search" @if($reviewBrief ?? false) id="talent-search" @endif>
    @if($reviewBrief ?? false)
        <div class="directory-name">
            <label>
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="10" cy="10" r="7"/><path d="m15 15 6 6"/></svg>
                <input class="form-control" type="search" name="name" aria-label="Search by name" placeholder="Search by name, e.g. Mohammad Ibrahim" maxlength="120" value="{{ request('name') }}">
            </label>
            <button type="submit" class="btn btn-primary">Find talent</button>
        </div>
        <div class="directory-or">Or describe what you need</div>
    @endif
    <label>What do you need?<textarea class="form-control" name="description" maxlength="3000" rows="2" placeholder="A minimalist logo for a small shop">{{ request('description') }}</textarea></label>
    <label>Timeline in days<input class="form-control" type="number" name="deadline_days" min="1" max="365" @if($reviewBrief ?? false) placeholder="e.g. 14" @endif value="{{ request('deadline_days') }}"></label>
    @isset($categories)
        <label>Category<select class="form-select" name="category"><option value="">All categories</option>@foreach($categories as $category)
            <option @selected(request('category') === $category)>{{ $category }}</option>@endforeach</select></label>
        <label>Sort by<select name="sort" class="form-select"><option value="rank">Best match</option><option value="rating" @selected(request('sort') === 'rating')>Rating</option></select></label>
        <label>City<input class="form-control" name="city" maxlength="80" value="{{ request('city') }}" placeholder="All cities"></label>
        <label class="choice"><input type="checkbox" name="verified" value="1" @checked(request()->boolean('verified'))> Verified badge only</label>
    @endisset
    @if($reviewBrief ?? false)
        <a class="directory-clear" href="{{ route('talent.index') }}">Clear all</a>
    @else
    <button class="btn btn-primary">{{ ($compact ?? false) ? 'Find my match' : 'Find talent' }}</button>
    @endif
</form>
