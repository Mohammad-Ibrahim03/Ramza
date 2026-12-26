@php
    $prefs = \App\Support\DisplayPreferences::read($account);
    $letters = str($account->full_name)->explode(' ')->filter()->take(2)->map(fn($word) => mb_substr($word,0,1))->implode('');
@endphp
<form class="form-grid avatar-picker" method="post" action="{{ route('account.display') }}">
    @csrf @method('PATCH')
    <fieldset>
        <legend>Choose an initials avatar</legend>
        <div class="avatar-options">
            @foreach(\App\Support\DisplayPreferences::PRESETS as $i => $pair)
                <label>
                    <input class="visually-hidden" type="radio" name="preset" value="{{ $i }}" aria-label="Gradient {{ $i+1 }}" @checked((string)($prefs['preset'] ?? 0) === (string)$i)>
                    <span style="{{ \App\Support\DisplayPreferences::paint($pair) }}">{{ $letters }}</span>
                </label>
            @endforeach
        </div>
        @if($account->role === 'freelancer')
            <div class="avatar-custom">
                <label><input class="visually-hidden" type="radio" name="preset" value="custom" aria-label="Custom gradient" @checked(($prefs['preset'] ?? '') === 'custom')>
                    <span style="{{ \App\Support\DisplayPreferences::paint([$prefs['first'] ?? '#30209e',$prefs['second'] ?? '#e13b93']) }}">{{ $letters }}</span>
                </label>
                <label>Start<input type="color" name="first" value="{{ $prefs['first'] ?? '#30209e' }}"></label>
                <label>End<input type="color" name="second" value="{{ $prefs['second'] ?? '#e13b93' }}"></label>
            </div>
        @endif
    </fieldset>
    @if(Storage::disk('local')->exists('account-avatars/'.$account->id) || $account->demoPortraitFor($account->email))
        <label class="choice"><input type="checkbox" name="use_initials" value="1" @checked($prefs['use_initials'] ?? false) data-no-draft> Use initials instead of my photo</label>
        <small>Keeping your photo saves the gradient for later.</small>
    @endif
    <button class="btn btn-primary">Save avatar</button>
</form>
