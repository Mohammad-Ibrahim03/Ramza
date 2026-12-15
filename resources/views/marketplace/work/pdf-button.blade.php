<a class="studio-pdf" href="{{ route('blocks.show', $document) }}" target="_blank" rel="noopener noreferrer"
   aria-label="Open PDF in new tab: {{ $document->metadata['caption'] ?? $item->title }}">
    PDF<span><span>{{ $document->metadata['caption'] ?? 'Open document' }} &nearr;</span></span>
</a>
