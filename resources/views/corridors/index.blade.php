@extends('layouts.app')
@section('title', __('Route Corridors'))
@section('content')
<div class="mb-4">
    <h1 class="text-2xl font-bold">{{ __('Route Corridors') }}</h1>
    <p class="text-sm text-slate-500">{{ __('Manage sea, air, and land freight lanes, disruption advisories, and automatic detour routes.') }}</p>
</div>

<div class="overflow-x-auto rounded-lg border border-slate-200 bg-white">
    <table class="w-full text-left text-sm">
        <thead class="bg-slate-50 text-xs uppercase text-slate-500">
            <tr>
                <th class="px-4 py-3">{{ __('Corridor') }}</th>
                <th class="px-3 py-3">{{ __('Mode') }}</th>
                <th class="px-3 py-3">{{ __('Status') }}</th>
                <th class="px-3 py-3">{{ __('Shipments') }}</th>
                <th class="px-3 py-3">{{ __('Detour & advisory controls') }}</th>
                <th class="px-4 py-3"></th>
            </tr>
        </thead>
        <tbody>
        @foreach($corridors as $corridor)
            <tr class="border-t border-slate-100 align-top">
                <td class="px-4 py-3">
                    <div class="font-medium text-slate-800">{{ $corridor->name }}</div>
                    <div class="text-xs text-slate-400">{{ $corridor->code }} · {{ count($corridor->waypointCoordinates()) }} {{ __('waypoints') }}</div>
                </td>
                <td class="whitespace-nowrap px-3 py-3">
                    <span class="inline-flex items-center gap-1.5 text-slate-700">
                        <x-mode-icon :mode="$corridor->transport_mode" />
                        <span>{{ $corridor->transport_mode->shortLabel() }}</span>
                    </span>
                </td>
                <td class="whitespace-nowrap px-3 py-3">
                    <x-status-badge :status="$corridor->status" />
                    @if($corridor->detourCorridor)
                        <div class="mt-1 text-xs text-slate-500">{{ __('Fallback:') }} {{ $corridor->detourCorridor->code }}</div>
                    @endif
                </td>
                <td class="px-3 py-3">{{ $corridor->shipments_count }}</td>
                <td class="px-3 py-3">
                    <form method="POST" action="{{ route('corridors.update', $corridor) }}" class="grid gap-2 md:grid-cols-4">
                        @csrf
                        @method('PATCH')
                        <select name="status" class="rounded-md border border-slate-300 bg-white px-2 py-1 text-xs">
                            @foreach($statuses as $st)
                                <option value="{{ $st->value }}" @selected($corridor->status === $st)>{{ $st->label() }}</option>
                            @endforeach
                        </select>
                        <select name="detour_corridor_id" class="rounded-md border border-slate-300 bg-white px-2 py-1 text-xs">
                            <option value="">{{ __('No detour') }}</option>
                            @foreach($detourOptions as $id => $name)
                                @if((int) $id !== (int) $corridor->id)
                                    <option value="{{ $id }}" @selected((int) $corridor->detour_corridor_id === (int) $id)>{{ $name }}</option>
                                @endif
                            @endforeach
                        </select>
                        <input type="number" step="0.5" min="0" name="extra_hours" value="{{ $corridor->extra_hours }}" placeholder="{{ __('+Hours') }}" class="rounded-md border border-slate-300 px-2 py-1 text-xs">
                        <button type="submit" class="rounded-md bg-sky-700 px-3 py-1 text-xs font-semibold text-white hover:bg-sky-800">{{ __('Save') }}</button>
                        <input type="text" name="advisory" value="{{ $corridor->advisory }}" placeholder="{{ __('Operational advisory note...') }}" class="rounded-md border border-slate-300 px-2 py-1 text-xs md:col-span-4">
                    </form>
                </td>
                <td class="px-4 py-3 whitespace-nowrap">
                    @can('manage-master-data')
                        <form method="POST" action="{{ route('corridors.destroy', $corridor) }}" onsubmit="return confirm(@json(__('Delete this corridor?')))">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-xs text-rose-700 underline">{{ __('Delete') }}</button>
                        </form>
                    @endcan
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>

<div class="mt-6 rounded-lg border border-slate-200 bg-white p-5">
    <h2 class="mb-3 font-semibold">{{ __('Add route corridor') }}</h2>
    <form method="POST" action="{{ route('corridors.store') }}" class="grid gap-4 md:grid-cols-3">
        @csrf
        <x-field name="code" label="Corridor code" placeholder="e.g. SEA_SG_ID" />
        <x-field name="name" label="Corridor name" placeholder="e.g. Singapore-Jakarta Express" />
        <x-select name="transport_mode" label="Transport mode" :options="$modeOptions" :value="old('transport_mode', 'sea')" />
        <x-select name="status" label="Initial status" :options="$statusOptions" :value="old('status', 'ACTIVE')" />
        <x-select name="detour_corridor_id" label="Fallback detour corridor (optional)" :options="$detourOptions" placeholder="None" :required="false" />
        <x-field name="extra_hours" label="Extra transit buffer (hours)" type="number" step="0.5" :value="old('extra_hours', 0)" :required="false" />
        <div class="md:col-span-3">
            <x-field name="advisory" label="Advisory notice (optional)" :required="false" />
        </div>
        <div class="md:col-span-3">
            <label for="waypoints_text" class="mb-1 block text-sm font-medium text-slate-700">{{ __('Waypoints (one lat, lng, label per line)') }}</label>
            <textarea id="waypoints_text" name="waypoints_text" rows="4" required
                      placeholder="1.2644, 103.8200, Singapore Strait&#10;-2.1500, 106.2000, Bangka Strait&#10;-6.1040, 106.8800, Tanjung Priok"
                      class="w-full rounded-md border border-slate-300 px-3 py-2 font-mono text-xs focus:border-sky-500 focus:outline-none">{{ old('waypoints_text') }}</textarea>
            @error('waypoints')
                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
            @enderror
        </div>
        <div class="md:col-span-3">
            <button type="submit" class="rounded-md bg-sky-700 px-4 py-2 text-sm font-semibold text-white hover:bg-sky-800">{{ __('Add corridor') }}</button>
        </div>
    </form>
</div>
@endsection
