<form method="GET" action="{{ route('talent.index') }}" @class(['form-grid', 'landing-search glass-surface' => $compact ?? false]) data-analytics="search" @if($reviewBrief ?? false) id="talent-search" @endif>
    <label>What do you need?<textarea class="form-control" name="description" maxlength="3000" rows="2" placeholder="A minimalist logo for a small shop">{{ request('description') }}</textarea></label>
    <label>Timeline in days<input class="form-control" type="number" name="deadline_days" min="1" max="365" value="{{ request('deadline_days') }}"></label>
    @isset($categories)
        <label>Category<select class="form-select" name="category"><option value="">All categories</option>@foreach($categories as $category)
            <option @selected(request('category') === $category)>{{ $category }}</option>@endforeach</select></label>
        <label>Sort by<select name="sort" class="form-select"><option value="rank">Best match</option><option value="rating" @selected(request('sort') === 'rating')>Rating</option></select></label>
        <label class="choice"><input type="checkbox" name="verified" value="1" @checked(request()->boolean('verified'))> Verified badge only</label>
    @endisset
    <button class="btn btn-primary">{{ ($compact ?? false) ? 'Find my match' : 'Find talent' }}</button>
</form>
