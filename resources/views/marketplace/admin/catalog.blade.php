use Illuminate\Support\Str;
<form class="record-filters" method="GET" action="{{ route('admin.section', 'catalog') }}">
    @include('marketplace.partials.filter-select', ['label' => 'Category', 'field' => 'service_category', 'options' => ['' => 'All categories'] + $serviceCategories->mapWithKeys(fn ($category) => [$category => Str::headline($category)])->all()])
    @include('marketplace.partials.filter-select', ['label' => 'Visibility', 'field' => 'service_status', 'options' => ['' => 'All services', 'active' => 'Active', 'inactive' => 'Inactive']])
    <noscript><button class="btn btn-primary">Apply filters</button></noscript>
</form>
@include('marketplace.admin.catalog-cards', ['kind' => 'service', 'entries' => $services, 'heading' => 'Services'])
