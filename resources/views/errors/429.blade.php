@extends('errors.ramza')
@section('code', '429')
@section('heading', 'Too many requests')
@section('explanation')
    @php($retryAfter = (int) ($exception->getHeaders()['Retry-After'] ?? 0))
    @if($retryAfter > 0)
        Try again in {{ $retryAfter }} {{ Str::plural('second', $retryAfter) }}.
    @else
        Wait a moment and try again.
    @endif
    If you were sending a form, keep that tab open until you can retry.
@endsection
