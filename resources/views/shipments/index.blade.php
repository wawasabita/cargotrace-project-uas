@extends('layouts.app')
@section('title', __('Shipments'))
@section('content')
<div class="mb-4 flex items-center justify-between">
    <h1 class="text-2xl font-bold">{{ __('Shipments') }}</h1>
    @if(auth()->user()->isStaff())
        <a href="{{ route('shipments.create') }}" class="rounded-md bg-sky-700 px-4 py-2 text-sm font-semibold text-white hover:bg-sky-800">{{ __('New shipment') }}</a>
    @endif
</div>

<form method="GET" action="{{ route('shipments.index') }}" class="mb-4 grid gap-3 rounded-lg border border-slate-200 bg-white p-4 md:grid-cols-4">
    <x-field name="q" label="Shipment / reference no." :value="$filters['q'] ?? null" :required="false" />
    <x-select name="status" label="Status" :options="collect($statuses)->mapWithKeys(fn ($s) => [$s->value => $s->label()])" :value="$filters['status'] ?? null" placeholder="All" :required="false" />
    <x-select name="transport_mode" label="Mode" :options="collect($modes)->mapWithKeys(fn ($m) => [$m->value => $m->label()])" :value="$filters['transport_mode'] ?? null" placeholder="All" :required="false" />
    <x-select name="carrier_id" label="Carrier" :options="$carriers" :value="$filters['carrier_id'] ?? null" placeholder="All" :required="false" />
    <x-select name="delayed" label="Delay" :options="['1' => __('Delayed only'), '0' => __('On time only')]" :value="$filters['delayed'] ?? null" placeholder="All" :required="false" />
    <x-select name="origin_id" label="Origin" :options="$locations" :value="$filters['origin_id'] ?? null" placeholder="All" :required="false" />
    <x-select name="destination_id" label="Destination" :options="$locations" :value="$filters['destination_id'] ?? null" placeholder="All" :required="false" />
    <x-field name="date_from" label="Departure from" type="date" :value="$filters['date_from'] ?? null" :required="false" />
    <x-field name="date_to" label="Departure to" type="date" :value="$filters['date_to'] ?? null" :required="false" />
    <x-select name="sort" label="Sort by" :options="['created_at' => __('Created'), 'shipment_number' => __('Shipment number'), 'expected_arrival_at' => __('Expected arrival'), 'expected_departure_at' => __('Expected departure'), 'delay_hours' => __('Delay hours'), 'status' => __('Status')]" :value="$filters['sort'] ?? 'created_at'" :required="false" />
    <x-select name="direction" label="Direction" :options="['desc' => __('Descending'), 'asc' => __('Ascending')]" :value="$filters['direction'] ?? 'desc'" :required="false" />
    <div class="flex items-end gap-2">
        <button type="submit" class="rounded-md bg-sky-700 px-4 py-2 text-sm font-semibold text-white hover:bg-sky-800">{{ __('Apply') }}</button>
        <a href="{{ route('shipments.index') }}" class="rounded-md border border-slate-300 px-4 py-2 text-sm text-slate-700 hover:bg-slate-100">{{ __('Reset') }}</a>
    </div>
</form>

<div class="overflow-x-auto rounded-lg border border-slate-200 bg-white">
    <table class="w-full text-left text-sm">
        <thead class="bg-slate-50 text-xs uppercase text-slate-500">
            <tr>
                <th class="px-4 py-3">{{ __('Shipment') }}</th>
                <th>{{ __('Customer') }}</th>
                <th>{{ __('Mode & carrier') }}</th>
                <th>{{ __('Route') }}</th>
                <th>{{ __('Status') }}</th>
                <th>{{ __('Expected arrival') }}</th>
                <th>{{ __('Delay') }}</th>
            </tr>
        </thead>
        <tbody>
        @forelse($shipments as $shipment)
            <tr class="border-t border-slate-100">
                <td class="px-4 py-3">
                    <a class="font-medium text-sky-700 underline" href="{{ route('shipments.show', $shipment) }}">{{ $shipment->shipment_number }}</a>
                    @if($shipment->reference_number)<div class="text-xs text-slate-400">{{ $shipment->reference_number }}</div>@endif
                </td>
                <td>{{ $shipment->customer->name }}</td>
                <td>
                    <div class="inline-flex items-center gap-1.5 font-medium text-slate-700">
                        <x-mode-icon :mode="$shipment->resolvedTransportMode()" />
                        <span>{{ $shipment->carrier->name }}</span>
                    </div>
                    @if($shipment->vehicle_name)
                        <div class="text-xs text-slate-400">{{ $shipment->vehicle_name }}@if($shipment->voyage_number) · {{ $shipment->voyage_number }}@endif</div>
                    @endif
                </td>
                <td>
                    <div>{{ $shipment->origin->name }} → {{ $shipment->destination->name }}</div>
                    @if($shipment->corridor)
                        <div class="text-xs text-slate-400">{{ $shipment->corridor->name }}</div>
                    @endif
                </td>
                <td><x-status-badge :status="$shipment->status" /></td>
                <td>{{ $shipment->expected_arrival_at->format('Y-m-d H:i') }}</td>
                <td>
                    @if($shipment->is_delayed)
                        <x-severity-badge :severity="$shipment->delay_severity" />
                        <span class="text-xs text-slate-500">{{ $shipment->delay_hours }} {{ __('h') }}</span>
                    @else
                        <span class="text-slate-400">{{ __('On time') }}</span>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="7" class="px-4 py-6 text-slate-500">{{ __('No shipments match your filters.') }}</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $shipments->links() }}</div>
@endsection
