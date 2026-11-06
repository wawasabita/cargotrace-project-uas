@extends('layouts.app')
@section('title', $shipment->shipment_number)

@push('head')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
@endpush

@section('content')
<div class="mb-4 flex flex-wrap items-start justify-between gap-3">
    <div>
        <h1 class="text-2xl font-bold">{{ $shipment->shipment_number }}</h1>
        <div class="mt-1 flex items-center gap-2">
            <x-status-badge :status="$shipment->status" />
            @if($shipment->is_delayed)<x-severity-badge :severity="$shipment->delay_severity" /> <span class="text-sm text-slate-500">delayed {{ $shipment->delay_hours }} h</span>@endif
        </div>
    </div>
    <div class="flex gap-2">
        @can('update', $shipment)
            <a href="{{ route('shipments.edit', $shipment) }}" class="rounded-md border border-slate-300 px-4 py-2 text-sm hover:bg-slate-100">Edit</a>
        @endcan
        @can('delete', $shipment)
            <form method="POST" action="{{ route('shipments.destroy', $shipment) }}" onsubmit="return confirm('Delete this shipment?')">
                @csrf @method('DELETE')
                <button type="submit" class="rounded-md border border-rose-300 px-4 py-2 text-sm text-rose-700 hover:bg-rose-50">Delete</button>
            </form>
        @endcan
    </div>
</div>

<div class="grid gap-4 lg:grid-cols-3">
    <div class="rounded-lg border border-slate-200 bg-white p-4 lg:col-span-2">
        <h2 class="mb-3 font-semibold">Details</h2>
        <dl class="grid grid-cols-2 gap-x-6 gap-y-2 text-sm md:grid-cols-3">
            <div><dt class="text-slate-500">Customer</dt><dd>{{ $shipment->customer->name }}</dd></div>
            <div><dt class="text-slate-500">Carrier</dt><dd>{{ $shipment->carrier->name }}</dd></div>
            <div><dt class="text-slate-500">Reference</dt><dd>{{ $shipment->reference_number ?? '-' }}</dd></div>
            <div><dt class="text-slate-500">Origin</dt><dd>{{ $shipment->origin->name }}</dd></div>
            <div><dt class="text-slate-500">Destination</dt><dd>{{ $shipment->destination->name }}</dd></div>
            <div><dt class="text-slate-500">Cargo type</dt><dd>{{ $shipment->cargo_type }}</dd></div>
            <div><dt class="text-slate-500">Weight / volume</dt><dd>{{ $shipment->weight_kg }} kg / {{ $shipment->volume_cbm }} CBM</dd></div>
            <div><dt class="text-slate-500">Expected departure</dt><dd>{{ $shipment->expected_departure_at->format('Y-m-d H:i') }} UTC</dd></div>
            <div><dt class="text-slate-500">Expected arrival</dt><dd>{{ $shipment->expected_arrival_at->format('Y-m-d H:i') }} UTC</dd></div>
            <div><dt class="text-slate-500">Estimated arrival (ETA)</dt><dd>{{ $shipment->estimated_arrival_at?->format('Y-m-d H:i') ?? '-' }} UTC</dd></div>
            <div><dt class="text-slate-500">Actual arrival</dt><dd>{{ $shipment->actual_arrival_at?->format('Y-m-d H:i') ?? '-' }}</dd></div>
        </dl>
        @if($shipment->items->isNotEmpty())
            <h3 class="mb-1 mt-4 text-sm font-semibold">Items</h3>
            <ul class="text-sm text-slate-600">
                @foreach($shipment->items as $item)
                    <li>{{ $item->quantity }} × {{ $item->description }}@if($item->weight_kg) ({{ $item->weight_kg }} kg)@endif</li>
                @endforeach
            </ul>
        @endif
    </div>

    <div class="space-y-4">
        <div class="rounded-lg border border-slate-200 bg-white p-4">
            <h2 class="mb-2 font-semibold">ETA and delay check</h2>
            <p class="text-sm text-slate-600">{{ $eta['reason'] }}</p>
            <dl class="mt-2 text-xs text-slate-500">
                <div>Compared with: {{ str_replace('_', ' ', $eta['values']['compared_with']) }}</div>
                <div>LOW up to {{ $eta['values']['low_max_hours'] }} h, MEDIUM up to {{ $eta['values']['threshold_hours'] }} h, HIGH above</div>
            </dl>
        </div>
        <div class="rounded-lg border border-slate-200 bg-white p-4">
            <h2 class="mb-2 font-semibold">Weather at current position</h2>
            <div id="weather" class="text-sm text-slate-600">Loading...</div>
        </div>
    </div>
</div>

<div class="mt-4 rounded-lg border border-slate-200 bg-white p-4">
    <h2 class="mb-3 font-semibold">Route map</h2>
    <div id="map" class="h-96 rounded-md"></div>
</div>

<div class="mt-4 grid gap-4 lg:grid-cols-3">
    <div class="rounded-lg border border-slate-200 bg-white p-4 lg:col-span-2">
        <h2 class="mb-3 font-semibold">Tracking timeline</h2>
        <ol class="space-y-3 border-l-2 border-slate-200 pl-4">
            @foreach($timeline as $event)
                <li class="relative">
                    <span class="absolute -left-[1.4rem] top-1.5 h-3 w-3 rounded-full {{ $event->is_exception ? 'bg-rose-500' : 'bg-sky-500' }}"></span>
                    <div class="flex flex-wrap items-center gap-2 text-sm">
                        @if($event->status)<x-status-badge :status="$event->status" />@endif
                        @if($event->is_exception)<span class="rounded-full bg-rose-100 px-2 py-0.5 text-xs font-semibold text-rose-800">EXCEPTION</span>@endif
                        <span class="text-slate-500">{{ $event->occurred_at->format('Y-m-d H:i') }} UTC</span>
                        @if($event->location)<span class="font-medium">{{ $event->location->name }}</span>@endif
                    </div>
                    @if($event->description)<p class="text-sm text-slate-600">{{ $event->description }}</p>@endif
                </li>
            @endforeach
        </ol>
    </div>

    @if($canManage && ! $shipment->status->isTerminal())
        <div class="rounded-lg border border-slate-200 bg-white p-4">
            <h2 class="mb-3 font-semibold">Add tracking event</h2>
            <form method="POST" action="{{ route('shipments.tracking.store', $shipment) }}" class="space-y-3">
                @csrf
                <x-select name="status" label="New status" :options="collect($shipment->status->allowedNext())->mapWithKeys(fn ($s) => [$s->value => $s->label()])" placeholder="No status change (checkpoint)" :required="false" />
                <x-field name="occurred_at" label="Occurred at (UTC)" type="datetime-local" :value="now()->format('Y-m-d\TH:i')" />
                <x-select name="location_id" label="Location" :options="$locations" placeholder="Select location" :required="false" />
                <div class="grid grid-cols-2 gap-2">
                    <x-field name="latitude" label="Latitude" type="number" step="any" :required="false" />
                    <x-field name="longitude" label="Longitude" type="number" step="any" :required="false" />
                </div>
                <x-field name="estimated_arrival_at" label="Update ETA (optional, UTC)" type="datetime-local" :required="false" />
                <div>
                    <label for="description" class="mb-1 block text-sm font-medium text-slate-700">Description</label>
                    <textarea id="description" name="description" rows="2" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm">{{ old('description') }}</textarea>
                </div>
                <button type="submit" class="w-full rounded-md bg-sky-700 px-4 py-2 text-sm font-semibold text-white hover:bg-sky-800">Add event</button>
            </form>
        </div>
    @endif
</div>

<div class="mt-4 rounded-lg border border-slate-200 bg-white p-4">
    <h2 class="mb-3 font-semibold">Exceptions</h2>
    @forelse($exceptions as $exception)
        <div class="mb-3 rounded-md border border-slate-100 p-3 text-sm">
            <div class="flex flex-wrap items-center gap-2">
                <span class="font-medium">{{ $exception->type->label() }}</span>
                <x-severity-badge :severity="$exception->severity" />
                <x-status-badge :status="$exception->status" />
                <span class="text-slate-500">detected {{ $exception->detected_at->format('Y-m-d H:i') }} UTC</span>
                @if($exception->resolved_at)<span class="text-slate-500">resolved {{ $exception->resolved_at->format('Y-m-d H:i') }} UTC</span>@endif
            </div>
            @if($exception->description)<p class="mt-1 text-slate-600">{{ $exception->description }}</p>@endif
            @if($canManageExceptions && $exception->status->allowedNext() !== [])
                <form method="POST" action="{{ route('exceptions.update', $exception) }}" class="mt-2 flex items-center gap-2">
                    @csrf @method('PATCH')
                    <select name="status" class="rounded-md border border-slate-300 px-2 py-1 text-sm">
                        @foreach($exception->status->allowedNext() as $next)
                            <option value="{{ $next->value }}">{{ $next->value }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="rounded-md border border-slate-300 px-3 py-1 text-sm hover:bg-slate-100">Update status</button>
                </form>
            @endif
        </div>
    @empty
        <p class="text-sm text-slate-500">No exceptions recorded.</p>
    @endforelse

    @if($canManageExceptions)
        <form method="POST" action="{{ route('shipments.exceptions.store', $shipment) }}" class="mt-4 grid gap-3 border-t border-slate-100 pt-4 md:grid-cols-4">
            @csrf
            <x-select name="type" label="Exception type" :options="collect($exceptionTypes)->mapWithKeys(fn ($t) => [$t->value => $t->label()])" placeholder="Select type" />
            <x-select name="severity" label="Severity" :options="collect($severities)->mapWithKeys(fn ($s) => [$s->value => $s->value])" placeholder="Select severity" />
            <x-field name="description" label="Description" :required="false" />
            <div class="flex items-end">
                <button type="submit" class="w-full rounded-md bg-rose-600 px-4 py-2 text-sm font-semibold text-white hover:bg-rose-700">Report exception</button>
            </div>
        </form>
    @endif
</div>
@endsection

@push('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
    const mapData = @json($mapData);

    const map = L.map('map');
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 18,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
    }).addTo(map);

    const bounds = [];

    function addMarker(lat, lng, color, radius, html) {
        const marker = L.circleMarker([lat, lng], { color: color, fillColor: color, fillOpacity: 0.9, radius: radius }).addTo(map);
        marker.bindPopup(html);
        bounds.push([lat, lng]);
    }

    addMarker(mapData.origin.lat, mapData.origin.lng, '#059669', 9, '<strong>Origin</strong><br>' + mapData.origin.name);
    addMarker(mapData.destination.lat, mapData.destination.lng, '#dc2626', 9, '<strong>Destination</strong><br>' + mapData.destination.name);

    const path = [];
    mapData.points.forEach((p) => {
        path.push([p.lat, p.lng]);
        const place = p.location ? p.location + '<br>' : '';
        const note = p.description ? '<br>' + p.description : '';
        addMarker(p.lat, p.lng, '#0284c7', 5, '<strong>' + (p.status || 'Update') + '</strong><br>' + p.time + '<br>' + place + note);
    });

    if (path.length > 1) {
        L.polyline(path, { color: '#0284c7', weight: 3, opacity: 0.6 }).addTo(map);
    }

    map.fitBounds(bounds, { padding: [30, 30] });

    const weatherBox = document.getElementById('weather');
    fetch(@json(route('shipments.weather', $shipment)), { headers: { 'Accept': 'application/json' } })
        .then((response) => response.json().then((body) => ({ ok: response.ok, body: body })))
        .then(({ ok, body }) => {
            if (!ok || !body.data) {
                weatherBox.textContent = body.message || 'Weather is currently unavailable.';
                return;
            }
            const w = body.data;
            weatherBox.innerHTML = '<div class="text-lg font-semibold">' + w.condition + '</div>' +
                '<div>Temperature: ' + w.temperature_c + ' °C</div>' +
                '<div>Wind: ' + w.wind_speed_kmh + ' km/h</div>' +
                '<div>Precipitation: ' + w.precipitation_mm + ' mm</div>' +
                '<div class="mt-2 text-xs text-slate-400">' + body.message + '</div>';
        })
        .catch(() => { weatherBox.textContent = 'Weather is currently unavailable.'; });
</script>
@endpush
