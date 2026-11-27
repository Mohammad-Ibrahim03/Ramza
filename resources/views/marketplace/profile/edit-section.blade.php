<button type="button" class="btn btn-outline-primary profile-edit-icon" data-open-dialog="{{ $id }}" aria-label="{{ $title }}" title="{{ $title }}">
    @include('layouts.partials.icon', ['icon' => 'edit'])
</button>
<dialog class="operation-dialog" id="{{ $id }}" aria-labelledby="{{ $id }}-heading"
    @if(old('profile_section') === $id && $errors->any()) data-auto-dialog @endif>
    <form method="dialog" class="dialog-close"><button class="btn btn-outline-primary" aria-label="Close">&times;</button></form>
    <h2 id="{{ $id }}-heading">{{ $title }}</h2>
    <form class="form-grid" method="POST" enctype="multipart/form-data" action="{{ $action }}">@csrf
        @if(($method ?? 'PATCH') !== 'POST') @method('PATCH') @endif
        <input type="hidden" name="profile_section" value="{{ $id }}">
        {{ $slot }}
        @if(old('profile_section') === $id && $errors->any())
            <ul class="text-danger mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        @endif
        <button class="btn btn-primary">Save changes</button>
    </form>
</dialog>
