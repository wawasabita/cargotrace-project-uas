@extends('layouts.app')
@section('title', __('Exceptions'))
@section('content')
<div class="mb-4 flex flex-wrap items-center justify-between gap-2">
    <h1 class="text-2xl font-bold">{{ __('Exceptions') }}</h1>
    <form method="GET" action="{{ route('exceptions.index') }}" class="flex items-center gap-2">
        <select name="status" class="rounded-md border border-slate-300 bg-white px-3 py-2 text-sm">
            <option value="">{{ __('All statuses') }}</option>
            @foreach($statuses as $s)
                <option value="{{ $s->value }}" @selected($statusFilter === $s->value)>{{ __(str_replace('_', ' ', $s->value)) }}</option>
            @endforeach
        </select>
        <button type="submit" class="rounded-md bg-sky-700 px-4 py-2 text-sm font-semibold text-white hover:bg-sky-800">{{ __('Filter') }}</button>
    </form>
</div>

<div class="overflow-x-auto rounded-lg border border-slate-200 bg-white">
    <table class="w-full text-left text-sm">
        <thead class="bg-slate-50 text-xs uppercase text-slate-500">
            <tr><th class="px-4 py-3">{{ __('Shipment') }}</th><th>{{ __('Type') }}</th><th>{{ __('Severity') }}</th><th>{{ __('Status') }}</th><th>{{ __('Detected (UTC)') }}</th><th>{{ __('Resolved (UTC)') }}</th></tr>
        </thead>
        <tbody>
        @forelse($exceptions as $exception)
            <tr class="border-t border-slate-100">
                <td class="px-4 py-3"><a class="text-sky-700 underline" href="{{ route('shipments.show', $exception->shipment) }}">{{ $exception->shipment->shipment_number }}</a></td>
                <td>{{ $exception->type->label() }}</td>
                <td><x-severity-badge :severity="$exception->severity" /></td>
                <td><x-status-badge :status="$exception->status" /></td>
                <td>{{ $exception->detected_at->format('Y-m-d H:i') }}</td>
                <td>{{ $exception->resolved_at?->format('Y-m-d H:i') ?? '-' }}</td>
            </tr>
        @empty
            <tr><td colspan="6" class="px-4 py-6 text-slate-500">{{ __('No exceptions found.') }}</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $exceptions->links() }}</div>
@endsection
