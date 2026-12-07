@extends('layouts.app')
@section('title', __('Dashboard'))
@push('head')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
@endpush
@section('content')
@php
    $t = $metrics['totals'];
    $r = $metrics['rates'];
    $a = $metrics['averages'];
@endphp
<div class="mb-6 flex flex-wrap items-end justify-between gap-2">
    <div>
        <h1 class="text-2xl font-bold">{{ __('Dashboard') }}</h1>
        <p class="text-sm text-slate-500">{{ __('All figures are calculated from the database.') }}</p>
    </div>
    <div class="rounded-md bg-sky-50 px-3 py-2 text-xs text-sky-800">
        {{ $group['name'] }} · {{ $group['route'] }} · {{ __('low') }} ≤ {{ $delay['low_max_hours'] }} {{ __('h') }} · {{ __('threshold') }} {{ $delay['threshold_hours'] }} {{ __('h') }} · KPI: {{ __($group['kpi']) }}
    </div>
</div>

<div class="grid grid-cols-2 gap-4 md:grid-cols-5">
    @foreach([
        [__('Total shipments'), $t['shipments']],
        [__('In transit'), $t['in_transit']],
        [__('Delivered'), $t['delivered']],
        [__('Delayed'), $t['delayed']],
        [__('Open exceptions'), $t['open_exceptions']],
    ] as [$label, $value])
        <div class="rounded-lg border border-slate-200 bg-white p-4">
            <div class="text-xs uppercase tracking-wide text-slate-500">{{ $label }}</div>
            <div class="mt-1 text-3xl font-bold text-slate-800">{{ $value }}</div>
        </div>
    @endforeach
</div>

<div class="mt-4 grid grid-cols-2 gap-4 md:grid-cols-5">
    @foreach([
        [__('Delay rate'), $r['delay_rate_percent'].'%'],
        [__('Exception rate'), $r['exception_rate_percent'].'%'],
        [__('On-time delivery rate'), $r['on_time_delivery_rate_percent'].'%'],
        [__('Average delay'), $a['delay_hours'] === null ? __('n/a') : $a['delay_hours'].' '.__('h')],
        [__('Avg exception resolution'), $a['exception_resolution_hours'] === null ? __('n/a') : $a['exception_resolution_hours'].' '.__('h')],
    ] as [$label, $value])
        <div class="rounded-lg border border-slate-200 bg-white p-4">
            <div class="text-xs uppercase tracking-wide text-slate-500">{{ $label }}</div>
            <div class="mt-1 text-2xl font-semibold text-slate-700">{{ $value }}</div>
        </div>
    @endforeach
</div>

<div class="mt-6 rounded-lg border border-slate-200 bg-white p-4">
    <div class="mb-3 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="font-semibold">{{ __('Global route visibility') }}</h2>
            <p class="text-xs text-slate-500">{{ __('Active multi-modal shipments across sea, air, and road corridors with parallel lane separation.') }}</p>
        </div>
        <div id="mapModeFilters" class="flex flex-wrap items-center gap-1.5 text-xs">
            <button type="button" data-mode-filter="all" class="rounded-md border border-sky-700 bg-sky-700 px-2.5 py-1 font-medium text-white hover:bg-sky-800">{{ __('All') }}</button>
            <button type="button" data-mode-filter="sea" class="rounded-md border border-slate-300 bg-white px-2.5 py-1 font-medium text-slate-600 hover:bg-slate-50">{{ __('Sea') }}</button>
            <button type="button" data-mode-filter="air" class="rounded-md border border-slate-300 bg-white px-2.5 py-1 font-medium text-slate-600 hover:bg-slate-50">{{ __('Air') }}</button>
            <button type="button" data-mode-filter="land" class="rounded-md border border-slate-300 bg-white px-2.5 py-1 font-medium text-slate-600 hover:bg-slate-50">{{ __('Road') }}</button>
            <button type="button" data-mode-filter="multimodal" class="rounded-md border border-slate-300 bg-white px-2.5 py-1 font-medium text-slate-600 hover:bg-slate-50">{{ __('Multimodal') }}</button>
            <button type="button" data-mode-filter="delayed" class="rounded-md border border-slate-300 bg-white px-2.5 py-1 font-medium text-slate-600 hover:bg-slate-50">{{ __('Delayed / Detour') }}</button>
        </div>
    </div>

    @if(! empty($mapData['advisories']))
        <div class="mb-3 space-y-1.5">
            @foreach($mapData['advisories'] as $adv)
                @php($blocked = $adv['status'] === 'BLOCKED')
                <div class="flex flex-wrap items-center justify-between gap-2 rounded-md border px-3 py-2 text-xs {{ $blocked ? 'border-rose-200 bg-rose-50 text-rose-900' : 'border-amber-200 bg-amber-50 text-amber-900' }}">
                    <div>
                        <span class="font-semibold">{{ __($adv['status']) }} · {{ $adv['name'] }} ({{ $adv['code'] }}):</span>
                        <span>{{ $adv['advisory'] }}</span>
                        @if($blocked && $adv['detour_name'])
                            <span class="font-medium">{{ __('Active detour:') }} {{ $adv['detour_name'] }}@if($adv['extra_hours'] > 0) (+{{ $adv['extra_hours'] }}{{ __('h') }})@endif.</span>
                        @endif
                    </div>
                    @if(auth()->user()->isStaff())
                        <a href="{{ route('corridors.index') }}" class="underline">{{ __('Manage corridors') }}</a>
                    @endif
                </div>
            @endforeach
        </div>
    @endif

    <div id="globalMap" class="h-96 w-full rounded-md border border-slate-100"></div>

    <div class="mt-2.5 flex flex-wrap items-center gap-4 text-xs text-slate-500">
        <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-sky-700"></span> {{ __('On schedule') }}</span>
        <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-amber-600"></span> {{ __('Detoured corridor') }}</span>
        <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-rose-600"></span> {{ __('Delayed') }}</span>
        <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-emerald-600"></span> {{ __('Delivered') }}</span>
    </div>
</div>

<div class="mt-6 grid gap-4 md:grid-cols-2">
    <div class="rounded-lg border border-slate-200 bg-white p-4">
        <h2 class="mb-3 font-semibold">{{ __('Shipments by status') }}</h2>
        <div class="mx-auto h-64"><canvas id="statusChart"></canvas></div>
    </div>
    <div class="rounded-lg border border-slate-200 bg-white p-4">
        <h2 class="mb-3 font-semibold">{{ __('Shipments by carrier') }}</h2>
        <div class="h-64"><canvas id="carrierChart"></canvas></div>
    </div>
</div>

<div class="mt-6 rounded-lg border border-slate-200 bg-white p-4">
    <h2 class="mb-3 font-semibold">{{ __('Recent shipments') }}</h2>
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="text-xs uppercase text-slate-500">
                <tr><th class="py-2">{{ __('Shipment') }}</th><th>{{ __('Mode') }}</th><th>{{ __('Route') }}</th><th>{{ __('Status') }}</th><th>{{ __('Delay') }}</th></tr>
            </thead>
            <tbody>
            @forelse($metrics['recent_shipments'] as $s)
                <tr class="border-t border-slate-100">
                    <td class="py-2"><a class="text-sky-700 underline" href="{{ route('shipments.show', $s['id']) }}">{{ $s['shipment_number'] }}</a></td>
                    <td>
                        <div class="inline-flex items-center gap-1.5 text-slate-700">
                            <x-mode-icon :mode="$s['transport_mode'] ?? 'sea'" />
                            <span>{{ __($s['transport_label'] ?? 'Sea') }}</span>
                        </div>
                        @if(! empty($s['vehicle_name']))
                            <div class="text-xs text-slate-400">{{ $s['vehicle_name'] }}</div>
                        @endif
                    </td>
                    <td>{{ $s['route'] }}</td>
                    <td><x-status-badge :status="$s['status']" /></td>
                    <td>@if($s['is_delayed'])<x-severity-badge :severity="$s['delay_severity']" />@else<span class="text-slate-400">{{ __('On time') }}</span>@endif</td>
                </tr>
            @empty
                <tr><td colspan="5" class="py-4 text-slate-500">{{ __('No shipments yet.') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
    const byStatus = @json($metrics['by_status']);
    const byCarrier = @json($metrics['by_carrier']);
    const globalMapPayload = @json($mapData);
    const chartShipmentsLabel = @json(__('Shipments'));

    window.CargoTraceI18n = {
        directRoute: @json(__('Direct route')),
        laneOf: @json(__('Lane :idx of :count')),
        blockedCorridor: @json(__('Blocked corridor')),
        origin: @json(__('Origin')),
        destination: @json(__('Destination')),
        update: @json(__('Update')),
    };

    document.addEventListener('DOMContentLoaded', () => {
        if (window.CargoTraceMaps) {
            window.CargoTraceMaps.initGlobalMap('globalMap', globalMapPayload, '#mapModeFilters');
        }
    });

    new Chart(document.getElementById('statusChart'), {
        type: 'doughnut',
        data: {
            labels: Object.keys(byStatus),
            datasets: [{
                data: Object.values(byStatus),
                backgroundColor: ['#94a3b8', '#6366f1', '#f59e0b', '#0ea5e9', '#10b981', '#71717a'],
            }],
        },
        options: { maintainAspectRatio: false },
    });

    new Chart(document.getElementById('carrierChart'), {
        type: 'bar',
        data: {
            labels: Object.keys(byCarrier),
            datasets: [{ label: chartShipmentsLabel, data: Object.values(byCarrier), backgroundColor: '#0ea5e9' }],
        },
        options: { maintainAspectRatio: false, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } },
    });
</script>
@endpush
