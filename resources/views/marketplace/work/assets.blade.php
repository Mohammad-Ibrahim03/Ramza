@once
@push('styles')
<link rel="stylesheet" href="{{ \App\Support\PageAsset::url('css/floor-tools.css') }}">
<link rel="stylesheet" href="{{ \App\Support\PageAsset::url('css/portfolio-studio.css', '?v=floors1') }}">
<script type="module" src="{{ \App\Support\PageAsset::url('js/portfolio-studio.js', '?v=parts2') }}"></script>
@endpush
@endonce
