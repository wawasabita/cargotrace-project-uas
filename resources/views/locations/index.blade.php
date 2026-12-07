@extends('layouts.app')
@section('title', __('Locations'))
@section('content')
<h1 class="mb-4 text-2xl font-bold">{{ __('Locations') }}</h1>

@can('manage-master-data')
    <div class="mb-6 rounded-lg border border-slate-200 bg-white p-4">
        <div class="mb-4 flex flex-wrap items-end gap-2">
            <div class="grow">
                <label for="geoQuery" class="mb-1 block text-sm font-medium text-slate-700">{{ __('Find coordinates (OpenStreetMap Nominatim)') }}</label>
                <input id="geoQuery" type="text" placeholder="{{ __('e.g. Port of Rotterdam') }}" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
            </div>
            <button type="button" id="geoSearch" class="rounded-md border border-slate-300 px-4 py-2 text-sm hover:bg-slate-100">{{ __('Search') }}</button>
        </div>
        <ul id="geoResults" class="mb-4 space-y-1 text-sm"></ul>

        <form method="POST" action="{{ route('locations.store') }}" class="grid gap-3 md:grid-cols-4">
            @csrf
            <x-field name="name" label="Name" />
            <x-field name="code" label="Code" />
            <x-select name="type" label="Type" :options="['port' => __('Port'), 'airport' => __('Airport'), 'warehouse' => __('Warehouse'), 'hub' => __('Hub')]" />
            <x-field name="city" label="City" />
            <x-field name="country" label="Country" />
            <x-field name="latitude" label="Latitude" type="number" step="any" />
            <x-field name="longitude" label="Longitude" type="number" step="any" />
            <div class="flex items-end">
                <button type="submit" class="w-full rounded-md bg-sky-700 px-4 py-2 text-sm font-semibold text-white hover:bg-sky-800">{{ __('Add location') }}</button>
            </div>
        </form>
    </div>
@endcan

<div class="overflow-x-auto rounded-lg border border-slate-200 bg-white">
    <table class="w-full text-left text-sm">
        <thead class="bg-slate-50 text-xs uppercase text-slate-500">
            <tr><th class="px-4 py-3">{{ __('Name') }}</th><th>{{ __('Code') }}</th><th>{{ __('Type') }}</th><th>{{ __('City') }}</th><th>{{ __('Country') }}</th><th>{{ __('Coordinates') }}</th><th></th></tr>
        </thead>
        <tbody>
        @foreach($locations as $location)
            <tr class="border-t border-slate-100">
                <td class="px-4 py-3 font-medium">{{ $location->name }}</td>
                <td>{{ $location->code }}</td>
                <td>{{ __(ucfirst($location->type)) }}</td>
                <td>{{ $location->city }}</td>
                <td>{{ $location->country }}</td>
                <td>{{ $location->latitude }}, {{ $location->longitude }}</td>
                <td class="space-x-2 whitespace-nowrap">
                    @can('manage-master-data')
                        <a href="{{ route('locations.edit', $location) }}" class="text-sky-700 underline">{{ __('Edit') }}</a>
                        <form method="POST" action="{{ route('locations.destroy', $location) }}" class="inline" onsubmit="return confirm(@json(__('Delete this location?')))">
                            @csrf @method('DELETE')
                            <button type="submit" class="text-rose-700 underline">{{ __('Delete') }}</button>
                        </form>
                    @endcan
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $locations->links() }}</div>
@endsection

@can('manage-master-data')
@push('scripts')
<script>
    const geoResults = document.getElementById('geoResults');
    const geoI18n = {
        minChars: @json(__('Type at least 3 characters.')),
        searching: @json(__('Searching...')),
        failed: @json(__('Geocoding failed.')),
        noResults: @json(__('No results.')),
        unavailable: @json(__('Geocoding service is unavailable.')),
    };

    document.getElementById('geoSearch').addEventListener('click', () => {
        const query = document.getElementById('geoQuery').value.trim();
        geoResults.innerHTML = '';
        if (query.length < 3) {
            geoResults.innerHTML = '<li class="text-slate-500">' + geoI18n.minChars + '</li>';
            return;
        }
        geoResults.innerHTML = '<li class="text-slate-500">' + geoI18n.searching + '</li>';

        fetch(@json(route('geocode')) + '?q=' + encodeURIComponent(query), { headers: { 'Accept': 'application/json' } })
            .then((response) => response.json().then((body) => ({ ok: response.ok, body: body })))
            .then(({ ok, body }) => {
                geoResults.innerHTML = '';
                if (!ok) {
                    geoResults.innerHTML = '<li class="text-rose-600">' + (body.message || geoI18n.failed) + '</li>';
                    return;
                }
                if (!body.data.length) {
                    geoResults.innerHTML = '<li class="text-slate-500">' + (body.message || geoI18n.noResults) + '</li>';
                    return;
                }
                body.data.forEach((place) => {
                    const item = document.createElement('li');
                    const button = document.createElement('button');
                    button.type = 'button';
                    button.className = 'text-left text-sky-700 underline';
                    button.textContent = place.name;
                    button.addEventListener('click', () => {
                        document.getElementById('latitude').value = place.latitude;
                        document.getElementById('longitude').value = place.longitude;
                    });
                    item.appendChild(button);
                    geoResults.appendChild(item);
                });
            })
            .catch(() => { geoResults.innerHTML = '<li class="text-rose-600">' + geoI18n.unavailable + '</li>'; });
    });
</script>
@endpush
@endcan
