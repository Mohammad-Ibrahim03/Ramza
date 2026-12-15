@foreach($item->blocks->where('type', 'pdf') as $document)
    @include('marketplace.work.pdf-button')
@endforeach
