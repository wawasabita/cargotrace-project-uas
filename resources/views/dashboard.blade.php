@extends('layouts.app')
@section('title', 'Dashboard')
@section('content')
@php
    $t = $metrics['totals'];
    $r = $metrics['rates'];
    $a = $metrics['averages'];
@endphp
<div class="mb-6 flex flex-wrap items-end justify-between gap-2">
    <div>
        <h1 class="text-2xl font-bold">Dashboard</h1>
        <p class="text-sm text-slate-500">All figures are calculated from the database.</p>
    </div>
    <div class="rounded-md bg-sky-50 px-3 py-2 text-xs text-sky-800">
        {{ $group['name'] }} · {{ $group['route'] }} · delay threshold {{ $delay['threshold_hours'] }} h · KPI: {{ $group['kpi'] }}
    </div>
</div>

<div class="grid grid-cols-2 gap-4 md:grid-cols-5">
    @foreach([
        ['Total shipments', $t['shipments']],
        ['In transit', $t['in_transit']],
        ['Delivered', $t['delivered']],
        ['Delayed', $t['delayed']],
        ['Open exceptions', $t['open_exceptions']],
    ] as [$label, $value])
        <div class="rounded-lg border border-slate-200 bg-white p-4">
            <div class="text-xs uppercase tracking-wide text-slate-500">{{ $label }}</div>
            <div class="mt-1 text-3xl font-bold text-slate-800">{{ $value }}</div>
        </div>
    @endforeach
</div>

<div class="mt-4 grid grid-cols-2 gap-4 md:grid-cols-5">
    @foreach([
        ['Delay rate', $r['delay_rate_percent'].'%'],
        ['Exception rate', $r['exception_rate_percent'].'%'],
        ['On-time delivery rate', $r['on_time_delivery_rate_percent'].'%'],
        ['Average delay', $a['delay_hours'] === null ? 'n/a' : $a['delay_hours'].' h'],
        ['Avg exception resolution', $a['exception_resolution_hours'] === null ? 'n/a' : $a['exception_resolution_hours'].' h'],
    ] as [$label, $value])
        <div class="rounded-lg border border-slate-200 bg-white p-4">
            <div class="text-xs uppercase tracking-wide text-slate-500">{{ $label }}</div>
            <div class="mt-1 text-2xl font-semibold text-slate-700">{{ $value }}</div>
        </div>
    @endforeach
</div>

<div class="mt-6 grid gap-4 md:grid-cols-2">
    <div class="rounded-lg border border-slate-200 bg-white p-4">
        <h2 class="mb-3 font-semibold">Shipments by status</h2>
        <div class="mx-auto h-64"><canvas id="statusChart"></canvas></div>
    </div>
    <div class="rounded-lg border border-slate-200 bg-white p-4">
        <h2 class="mb-3 font-semibold">Shipments by carrier</h2>
        <div class="h-64"><canvas id="carrierChart"></canvas></div>
    </div>
</div>

<div class="mt-6 rounded-lg border border-slate-200 bg-white p-4">
    <h2 class="mb-3 font-semibold">Recent shipments</h2>
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="text-xs uppercase text-slate-500">
                <tr><th class="py-2">Shipment</th><th>Route</th><th>Status</th><th>Delay</th></tr>
            </thead>
            <tbody>
            @forelse($metrics['recent_shipments'] as $s)
                <tr class="border-t border-slate-100">
                    <td class="py-2"><a class="text-sky-700 underline" href="{{ route('shipments.show', $s['id']) }}">{{ $s['shipment_number'] }}</a></td>
                    <td>{{ $s['route'] }}</td>
                    <td><x-status-badge :status="$s['status']" /></td>
                    <td>@if($s['is_delayed'])<x-severity-badge :severity="$s['delay_severity']" />@else<span class="text-slate-400">On time</span>@endif</td>
                </tr>
            @empty
                <tr><td colspan="4" class="py-4 text-slate-500">No shipments yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
    const byStatus = @json($metrics['by_status']);
    const byCarrier = @json($metrics['by_carrier']);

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
            datasets: [{ label: 'Shipments', data: Object.values(byCarrier), backgroundColor: '#0ea5e9' }],
        },
        options: { maintainAspectRatio: false, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } },
    });
</script>
@endpush
