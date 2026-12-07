@extends('layouts.app')
@php($editing = $shipment->exists)
@section('title', $editing ? __('Edit shipment') : __('New shipment'))
@section('content')
<h1 class="mb-4 text-2xl font-bold">{{ $editing ? __('Edit').' '.$shipment->shipment_number : __('New shipment') }}</h1>

<form method="POST" action="{{ $editing ? route('shipments.update', $shipment) : route('shipments.store') }}"
      class="space-y-4 rounded-lg border border-slate-200 bg-white p-6">
    @csrf
    @if($editing) @method('PATCH') @endif

    <div class="grid gap-4 md:grid-cols-3">
        <x-field name="reference_number" label="Reference number (optional)" :value="$shipment->reference_number" :required="false" />
        <x-select name="customer_id" label="Customer" :options="$customers" :value="$shipment->customer_id" placeholder="Select customer" />
        <x-select name="carrier_id" label="Carrier" :options="$carriers" :value="$shipment->carrier_id" placeholder="Select carrier" />
        <x-select name="transport_mode" label="Transport mode" :options="$modes" :value="$shipment->transport_mode?->value ?? 'sea'" />
        <x-field name="vehicle_name" label="Vessel / flight / truck name (optional)" :value="$shipment->vehicle_name" :required="false" />
        <x-field name="voyage_number" label="Voyage / flight / trip no. (optional)" :value="$shipment->voyage_number" :required="false" />
        <x-select name="corridor_id" label="Route corridor (optional)" :options="$corridors" :value="$shipment->corridor_id" placeholder="Direct / automatic lane" :required="false" />
        <x-select name="origin_id" label="Origin" :options="$locations" :value="$shipment->origin_id" placeholder="Select origin" />
        <x-select name="destination_id" label="Destination" :options="$locations" :value="$shipment->destination_id" placeholder="Select destination" />
        <x-field name="cargo_type" label="Cargo type" :value="$shipment->cargo_type" />
        <x-field name="weight_kg" label="Weight (kg)" type="number" step="0.01" :value="$shipment->weight_kg" />
        <x-field name="volume_cbm" label="Volume (CBM)" type="number" step="0.01" :value="$shipment->volume_cbm" />
        <x-field name="expected_departure_at" label="Expected departure (UTC)" type="datetime-local" :value="$shipment->expected_departure_at?->format('Y-m-d\TH:i')" />
        <x-field name="expected_arrival_at" label="Expected arrival (UTC)" type="datetime-local" :value="$shipment->expected_arrival_at?->format('Y-m-d\TH:i')" />
    </div>

    @unless($editing)
        <div>
            <div class="mb-2 flex items-center justify-between">
                <h2 class="font-semibold">{{ __('Items') }}</h2>
                <button type="button" id="addItem" class="rounded-md border border-slate-300 px-3 py-1 text-sm hover:bg-slate-100">{{ __('Add item') }}</button>
            </div>
            <div id="items" class="space-y-2">
                @foreach(old('items', [['description' => '', 'quantity' => 1, 'weight_kg' => '']]) as $i => $item)
                    <div class="item-row grid gap-2 md:grid-cols-[2fr_1fr_1fr_auto]">
                        <input name="items[{{ $i }}][description]" value="{{ $item['description'] ?? '' }}" placeholder="{{ __('Description') }}" class="rounded-md border border-slate-300 px-3 py-2 text-sm">
                        <input name="items[{{ $i }}][quantity]" type="number" min="1" value="{{ $item['quantity'] ?? 1 }}" placeholder="{{ __('Qty') }}" class="rounded-md border border-slate-300 px-3 py-2 text-sm">
                        <input name="items[{{ $i }}][weight_kg]" type="number" step="0.01" min="0" value="{{ $item['weight_kg'] ?? '' }}" placeholder="{{ __('Weight kg') }}" class="rounded-md border border-slate-300 px-3 py-2 text-sm">
                        <button type="button" class="removeItem rounded-md border border-rose-200 px-3 text-sm text-rose-700 hover:bg-rose-50">{{ __('Remove') }}</button>
                    </div>
                @endforeach
            </div>
        </div>
    @endunless

    <div class="flex gap-2">
        <button type="submit" class="rounded-md bg-sky-700 px-4 py-2 text-sm font-semibold text-white hover:bg-sky-800">{{ $editing ? __('Save changes') : __('Create shipment') }}</button>
        <a href="{{ $editing ? route('shipments.show', $shipment) : route('shipments.index') }}" class="rounded-md border border-slate-300 px-4 py-2 text-sm text-slate-700 hover:bg-slate-100">{{ __('Cancel') }}</a>
    </div>
</form>
@endsection

@unless($editing)
@push('scripts')
<script>
    const itemsBox = document.getElementById('items');
    let nextIndex = itemsBox.querySelectorAll('.item-row').length;

    document.getElementById('addItem').addEventListener('click', () => {
        const row = itemsBox.querySelector('.item-row').cloneNode(true);
        row.querySelectorAll('input').forEach((input) => {
            input.name = input.name.replace(/items\[\d+\]/, 'items[' + nextIndex + ']');
            input.value = input.name.includes('[quantity]') ? 1 : '';
        });
        itemsBox.appendChild(row);
        nextIndex++;
    });

    itemsBox.addEventListener('click', (event) => {
        if (event.target.classList.contains('removeItem') && itemsBox.querySelectorAll('.item-row').length > 1) {
            event.target.closest('.item-row').remove();
        }
    });
</script>
@endpush
@endunless
