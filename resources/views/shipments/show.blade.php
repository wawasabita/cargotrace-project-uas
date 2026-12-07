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
            @if($shipment->is_delayed)<x-severity-badge :severity="$shipment->delay_severity" /> <span class="text-sm text-slate-500">{{ __('delayed') }} {{ $shipment->delay_hours }} {{ __('h') }}</span>@endif
        </div>
    </div>
    <div class="flex gap-2">
        @can('update', $shipment)
            <a href="{{ route('shipments.edit', $shipment) }}" class="rounded-md border border-slate-300 px-4 py-2 text-sm hover:bg-slate-100">{{ __('Edit') }}</a>
        @endcan
        @can('delete', $shipment)
            <form method="POST" action="{{ route('shipments.destroy', $shipment) }}" onsubmit="return confirm(@json(__('Delete this shipment?')))">
                @csrf @method('DELETE')
                <button type="submit" class="rounded-md border border-rose-300 px-4 py-2 text-sm text-rose-700 hover:bg-rose-50">{{ __('Delete') }}</button>
            </form>
        @endcan
    </div>
</div>

<div class="grid gap-4 lg:grid-cols-3">
    <div class="rounded-lg border border-slate-200 bg-white p-4 lg:col-span-2">
        <h2 class="mb-3 font-semibold">{{ __('Details') }}</h2>
        <dl class="grid grid-cols-2 gap-x-6 gap-y-2 text-sm md:grid-cols-3">
            <div><dt class="text-slate-500">{{ __('Customer') }}</dt><dd>{{ $shipment->customer->name }}</dd></div>
            <div><dt class="text-slate-500">{{ __('Carrier') }}</dt><dd>{{ $shipment->carrier->name }}</dd></div>
            <div><dt class="text-slate-500">{{ __('Reference') }}</dt><dd>{{ $shipment->reference_number ?? '-' }}</dd></div>
            <div>
                <dt class="text-slate-500">{{ __('Transport mode') }}</dt>
                <dd class="inline-flex items-center gap-1.5">
                    <x-mode-icon :mode="$shipment->resolvedTransportMode()" />
                    <span>{{ $shipment->resolvedTransportMode()->label() }}</span>
                </dd>
            </div>
            <div>
                <dt class="text-slate-500">{{ $shipment->resolvedTransportMode()->vehicleLabel() }}</dt>
                <dd>{{ $shipment->vehicle_name ?? '-' }}@if($shipment->voyage_number) <span class="text-slate-500">({{ $shipment->voyage_number }})</span>@endif</dd>
            </div>
            <div>
                <dt class="text-slate-500">{{ __('Route corridor') }}</dt>
                <dd>
                    @if($shipment->corridor)
                        <span>{{ $shipment->corridor->name }}</span>
                        <span class="ml-1"><x-status-badge :status="$shipment->corridor->status" /></span>
                    @else
                        <span>{{ __('Direct / standard') }}</span>
                    @endif
                </dd>
            </div>
            <div><dt class="text-slate-500">{{ __('Origin') }}</dt><dd>{{ $shipment->origin->name }}</dd></div>
            <div><dt class="text-slate-500">{{ __('Destination') }}</dt><dd>{{ $shipment->destination->name }}</dd></div>
            <div><dt class="text-slate-500">{{ __('Cargo type') }}</dt><dd>{{ $shipment->cargo_type }}</dd></div>
            <div><dt class="text-slate-500">{{ __('Weight / volume') }}</dt><dd>{{ $shipment->weight_kg }} kg / {{ $shipment->volume_cbm }} CBM</dd></div>
            <div><dt class="text-slate-500">{{ __('Expected departure') }}</dt><dd>{{ $shipment->expected_departure_at->format('Y-m-d H:i') }} UTC</dd></div>
            <div><dt class="text-slate-500">{{ __('Expected arrival') }}</dt><dd>{{ $shipment->expected_arrival_at->format('Y-m-d H:i') }} UTC</dd></div>
            <div><dt class="text-slate-500">{{ __('Estimated arrival (ETA)') }}</dt><dd>{{ $shipment->estimated_arrival_at?->format('Y-m-d H:i') ?? '-' }} UTC</dd></div>
            <div><dt class="text-slate-500">{{ __('Actual arrival') }}</dt><dd>{{ $shipment->actual_arrival_at?->format('Y-m-d H:i') ?? '-' }}</dd></div>
        </dl>
        @if($shipment->items->isNotEmpty())
            <h3 class="mb-1 mt-4 text-sm font-semibold">{{ __('Items') }}</h3>
            <ul class="text-sm text-slate-600">
                @foreach($shipment->items as $item)
                    <li>{{ $item->quantity }} × {{ $item->description }}@if($item->weight_kg) ({{ $item->weight_kg }} kg)@endif</li>
                @endforeach
            </ul>
        @endif
    </div>

    <div class="space-y-4">
        <div class="rounded-lg border border-slate-200 bg-white p-4">
            <h2 class="mb-2 font-semibold">{{ __('ETA and delay check') }}</h2>
            <p class="text-sm text-slate-600">{{ $eta['reason'] }}</p>
            <dl class="mt-2 text-xs text-slate-500">
                <div>{{ __('Compared with:') }} {{ __(str_replace('_', ' ', $eta['values']['compared_with'])) }}</div>
                <div>{{ __('LOW up to :low h, MEDIUM up to :threshold h, HIGH above', ['low' => $eta['values']['low_max_hours'], 'threshold' => $eta['values']['threshold_hours']]) }}</div>
            </dl>
        </div>
        <div class="rounded-lg border border-slate-200 bg-white p-4">
            <h2 class="mb-2 font-semibold">{{ __('Weather at current position') }}</h2>
            <div id="weather" class="text-sm text-slate-600">{{ __('Loading...') }}</div>
        </div>
    </div>
</div>

<div class="mt-4 rounded-lg border border-slate-200 bg-white p-4">
    <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
        <h2 class="font-semibold">{{ __('Route map') }}</h2>
        @if($mapData['active_corridor'])
            <div class="text-xs text-slate-500">
                {{ __('Active lane:') }} <span class="font-medium text-slate-700">{{ $mapData['active_corridor']['name'] }}</span>
            </div>
        @endif
    </div>
    @if($mapData['corridor_advisory'])
        <div class="mb-3 rounded-md border px-3 py-2 text-xs {{ $mapData['is_detoured'] ? 'border-rose-200 bg-rose-50 text-rose-900' : 'border-amber-200 bg-amber-50 text-amber-900' }}">
            {{ $mapData['corridor_advisory'] }}
        </div>
    @endif
    <div id="map" class="h-96 rounded-md"></div>

    @if($sharedShipments->isNotEmpty())
        <div class="mt-4 border-t border-slate-100 pt-3">
            <h3 class="mb-2 text-sm font-semibold text-slate-700">{{ __('Other shipments on this corridor') }}</h3>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="text-slate-500">
                        <tr><th class="py-1.5">{{ __('Shipment') }}</th><th>{{ __('Mode / Vehicle') }}</th><th>{{ __('Carrier') }}</th><th>{{ __('Route') }}</th><th>{{ __('Status') }}</th></tr>
                    </thead>
                    <tbody>
                    @foreach($sharedShipments as $peer)
                        <tr class="border-t border-slate-100">
                            <td class="py-1.5"><a href="{{ route('shipments.show', $peer) }}" class="font-medium text-sky-700 underline">{{ $peer->shipment_number }}</a></td>
                            <td class="py-1.5">
                                <span class="inline-flex items-center gap-1">
                                    <x-mode-icon :mode="$peer->resolvedTransportMode()" class="h-3.5 w-3.5 text-slate-500" />
                                    <span>{{ $peer->vehicle_name ?? $peer->resolvedTransportMode()->shortLabel() }}</span>
                                </span>
                            </td>
                            <td>{{ $peer->carrier->name }}</td>
                            <td>{{ $peer->origin->name }} → {{ $peer->destination->name }}</td>
                            <td><x-status-badge :status="$peer->status" /></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>

<div class="mt-4 grid gap-4 lg:grid-cols-3">
    <div class="rounded-lg border border-slate-200 bg-white p-4 lg:col-span-2">
        <h2 class="mb-3 font-semibold">{{ __('Tracking timeline') }}</h2>
        <ol class="space-y-3 border-l-2 border-slate-200 pl-4">
            @foreach($timeline as $event)
                <li class="relative">
                    <span class="absolute -left-[1.4rem] top-1.5 h-3 w-3 rounded-full {{ $event->is_exception ? 'bg-rose-500' : 'bg-sky-500' }}"></span>
                    <div class="flex flex-wrap items-center gap-2 text-sm">
                        @if($event->status)<x-status-badge :status="$event->status" />@endif
                        @if($event->is_exception)<span class="rounded-full bg-rose-100 px-2 py-0.5 text-xs font-semibold text-rose-800">{{ __('EXCEPTION') }}</span>@endif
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
            <h2 class="mb-3 font-semibold">{{ __('Add tracking event') }}</h2>
            <form method="POST" action="{{ route('shipments.tracking.store', $shipment) }}" class="space-y-3">
                @csrf
                <x-select name="status" label="New status" :options="collect($shipment->status->allowedNext())->mapWithKeys(fn ($s) => [$s->value => $s->label()])" placeholder="No status change (checkpoint)" :required="false" />
                <x-field name="occurred_at" label="Occurred at (UTC)" type="datetime-local" :value="now()->format('Y-m-d\TH:i')" />
                <x-select name="location_id" label="Location" :options="$locations" placeholder="Select location" :required="false" />
                <div>
                    <label for="trackGeoQuery" class="mb-1 block text-xs font-medium text-slate-500">{{ __('Coordinate lookup (optional)') }}</label>
                    <div class="flex gap-2">
                        <input id="trackGeoQuery" type="text" placeholder="{{ __('e.g. Suez Canal or Colombo') }}" class="w-full rounded-md border border-slate-300 px-2.5 py-1.5 text-xs focus:border-sky-500 focus:outline-none">
                        <button type="button" id="trackGeoBtn" class="shrink-0 rounded-md border border-slate-300 px-2.5 py-1.5 text-xs text-slate-700 hover:bg-slate-100">{{ __('Lookup') }}</button>
                    </div>
                    <div id="trackGeoMsg" class="mt-1 text-xs text-slate-500"></div>
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <x-field name="latitude" label="Latitude" type="number" step="any" :required="false" />
                    <x-field name="longitude" label="Longitude" type="number" step="any" :required="false" />
                </div>
                <x-field name="estimated_arrival_at" label="Update ETA (optional, UTC)" type="datetime-local" :required="false" />
                <div>
                    <label for="description" class="mb-1 block text-sm font-medium text-slate-700">{{ __('Description') }}</label>
                    <textarea id="description" name="description" rows="2" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm">{{ old('description') }}</textarea>
                </div>
                <button type="submit" class="w-full rounded-md bg-sky-700 px-4 py-2 text-sm font-semibold text-white hover:bg-sky-800">{{ __('Add event') }}</button>
            </form>
        </div>
    @endif
</div>

<div class="mt-4 rounded-lg border border-slate-200 bg-white p-4">
    <h2 class="mb-3 font-semibold">{{ __('Exceptions') }}</h2>
    @forelse($exceptions as $exception)
        <div class="mb-3 rounded-md border border-slate-100 p-3 text-sm">
            <div class="flex flex-wrap items-center gap-2">
                <span class="font-medium">{{ $exception->type->label() }}</span>
                <x-severity-badge :severity="$exception->severity" />
                <x-status-badge :status="$exception->status" />
                <span class="text-slate-500">{{ __('detected') }} {{ $exception->detected_at->format('Y-m-d H:i') }} UTC</span>
                @if($exception->resolved_at)<span class="text-slate-500">{{ __('resolved') }} {{ $exception->resolved_at->format('Y-m-d H:i') }} UTC</span>@endif
            </div>
            @if($exception->description)<p class="mt-1 text-slate-600">{{ $exception->description }}</p>@endif
            @if($canManageExceptions && $exception->status->allowedNext() !== [])
                <form method="POST" action="{{ route('exceptions.update', $exception) }}" class="mt-2 flex items-center gap-2">
                    @csrf @method('PATCH')
                    <select name="status" class="rounded-md border border-slate-300 px-2 py-1 text-sm">
                        @foreach($exception->status->allowedNext() as $next)
                            <option value="{{ $next->value }}">{{ __(str_replace('_', ' ', $next->value)) }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="rounded-md border border-slate-300 px-3 py-1 text-sm hover:bg-slate-100">{{ __('Update status') }}</button>
                </form>
            @endif
        </div>
    @empty
        <p class="text-sm text-slate-500">{{ __('No exceptions recorded.') }}</p>
    @endforelse

    @if($canManageExceptions)
        <form method="POST" action="{{ route('shipments.exceptions.store', $shipment) }}" class="mt-4 grid gap-3 border-t border-slate-100 pt-4 md:grid-cols-4">
            @csrf
            <x-select name="type" label="Exception type" :options="collect($exceptionTypes)->mapWithKeys(fn ($t) => [$t->value => $t->label()])" placeholder="Select type" />
            <x-select name="severity" label="Severity" :options="collect($severities)->mapWithKeys(fn ($s) => [$s->value => __($s->value)])" placeholder="Select severity" />
            <x-field name="description" label="Description" :required="false" />
            <div class="flex items-end">
                <button type="submit" class="w-full rounded-md bg-rose-600 px-4 py-2 text-sm font-semibold text-white hover:bg-rose-700">{{ __('Report exception') }}</button>
            </div>
        </form>
    @endif
</div>
@endsection

@push('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
    const mapData = @json($mapData);
    window.CargoTraceI18n = {
        blockedCorridor: @json(__('Blocked corridor')),
        origin: @json(__('Origin')),
        destination: @json(__('Destination')),
        update: @json(__('Update')),
    };
    const showI18n = {
        enterPlace: @json(__('Enter a place name or select a location first.')),
        lookingUp: @json(__('Looking up coordinates...')),
        noCoords: @json(__('No matching coordinates found.')),
        filledFrom: @json(__('Filled from: ')),
        lookupFailed: @json(__('Coordinate lookup failed.')),
        weatherUnavailable: @json(__('Weather is currently unavailable.')),
        temperature: @json(__('Temperature: ')),
        wind: @json(__('Wind: ')),
        precipitation: @json(__('Precipitation: ')),
    };

    document.addEventListener('DOMContentLoaded', () => {
        if (window.CargoTraceMaps) {
            window.CargoTraceMaps.initShipmentMap('map', mapData);
        }
    });

    const trackGeoBtn = document.getElementById('trackGeoBtn');
    if (trackGeoBtn) {
        trackGeoBtn.addEventListener('click', () => {
            const queryInput = document.getElementById('trackGeoQuery');
            const msgEl = document.getElementById('trackGeoMsg');
            let q = queryInput.value.trim();

            if (!q) {
                const locSelect = document.getElementById('location_id');
                if (locSelect && locSelect.value && locSelect.selectedIndex > 0) {
                    q = locSelect.options[locSelect.selectedIndex].text.trim();
                }
            }

            if (q.length < 3) {
                msgEl.textContent = showI18n.enterPlace;
                return;
            }

            msgEl.textContent = showI18n.lookingUp;
            fetch(@json(route('geocode')) + '?q=' + encodeURIComponent(q), { headers: { 'Accept': 'application/json' } })
                .then((res) => res.json().then((body) => ({ ok: res.ok, body })))
                .then(({ ok, body }) => {
                    if (!ok || !body.data || !body.data.length) {
                        msgEl.textContent = body.message || showI18n.noCoords;
                        return;
                    }
                    const first = body.data[0];
                    document.getElementById('latitude').value = first.latitude;
                    document.getElementById('longitude').value = first.longitude;
                    msgEl.textContent = showI18n.filledFrom + first.name;
                })
                .catch(() => { msgEl.textContent = showI18n.lookupFailed; });
        });
    }

    const weatherBox = document.getElementById('weather');
    fetch(@json(route('shipments.weather', $shipment)), { headers: { 'Accept': 'application/json' } })
        .then((response) => response.json().then((body) => ({ ok: response.ok, body: body })))
        .then(({ ok, body }) => {
            if (!ok || !body.data) {
                weatherBox.textContent = body.message || showI18n.weatherUnavailable;
                return;
            }
            const w = body.data;
            weatherBox.replaceChildren();
            const heading = document.createElement('div');
            heading.className = 'text-lg font-semibold';
            heading.textContent = w.condition;
            weatherBox.appendChild(heading);

            [
                showI18n.temperature + w.temperature_c + ' °C',
                showI18n.wind + w.wind_speed_kmh + ' km/h',
                showI18n.precipitation + w.precipitation_mm + ' mm',
            ].forEach((line) => {
                const row = document.createElement('div');
                row.textContent = line;
                weatherBox.appendChild(row);
            });

            const note = document.createElement('div');
            note.className = 'mt-2 text-xs text-slate-400';
            note.textContent = body.message;
            weatherBox.appendChild(note);
        })
        .catch(() => { weatherBox.textContent = showI18n.weatherUnavailable; });
</script>
@endpush
