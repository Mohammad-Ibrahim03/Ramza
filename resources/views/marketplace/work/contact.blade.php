@if(auth()->user()?->role === 'client')
    <form method="POST" data-start-chat action="{{ route('conversations.store', $user) }}">@csrf
        <button class="btn btn-primary">{{ $item->service?->category === 'design' ? 'Contact designer' : 'Contact creator' }}</button>
    </form>
@elseif(auth()->guest())
    <a class="btn btn-primary" href="{{ route('login') }}">Log in to message</a>
@elseif(!$isOwner)
    <a class="btn btn-primary" href="{{ \App\Support\ProfileUrl::to($user) }}">View profile</a>
@endif
