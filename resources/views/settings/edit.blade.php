@extends('layouts.app')
@section('title', __('Delay Rules'))
@section('content')
<div class="mx-auto max-w-2xl">
    <div class="mb-4">
        <h1 class="text-2xl font-bold">{{ __('Delay Rules & ETA Thresholds') }}</h1>
        <p class="text-sm text-slate-500">{{ __('Configure how delay hours classify shipment severity across web tracking, alerts, and API responses.') }}</p>
    </div>

    <form method="POST" action="{{ route('settings.update') }}" class="space-y-4 rounded-lg border border-slate-200 bg-white p-6">
        @csrf
        @method('PATCH')

        <div class="grid gap-4 md:grid-cols-2">
            <x-field name="delay_low_max_hours"
                     label="Low severity max delay (hours)"
                     type="number"
                     step="0.5"
                     :value="$thresholds['low_max_hours']" />
            <x-field name="delay_threshold_hours"
                     label="High escalation threshold (hours)"
                     type="number"
                     step="0.5"
                     :value="$thresholds['threshold_hours']" />
        </div>

        <div class="rounded-md border border-slate-200 bg-slate-50 p-3 text-xs text-slate-600">
            <div class="font-medium text-slate-700">{{ __('Active severity evaluation') }}</div>
            <ul class="mt-1 list-inside list-disc space-y-0.5">
                <li><strong>{{ __('On time:') }}</strong> {{ __('0 hours or earlier than expected arrival') }}</li>
                <li><strong>{{ __('LOW') }}:</strong> > 0 {{ __('up to') }} {{ $thresholds['low_max_hours'] }} {{ __('hours late') }}</li>
                <li><strong>{{ __('MEDIUM') }}:</strong> > {{ $thresholds['low_max_hours'] }} {{ __('up to') }} {{ $thresholds['threshold_hours'] }} {{ __('hours late') }}</li>
                <li><strong>{{ __('HIGH') }}:</strong> {{ __('more than') }} {{ $thresholds['threshold_hours'] }} {{ __('hours late') }}</li>
            </ul>
            <div class="mt-2 text-slate-400">{{ __('Config defaults:') }} {{ __('LOW') }} {{ $defaults['low_max_hours'] }}{{ __('h') }} · {{ __('Threshold') }} {{ $defaults['threshold_hours'] }}{{ __('h') }}</div>
        </div>

        <button type="submit" class="rounded-md bg-sky-700 px-4 py-2 text-sm font-semibold text-white hover:bg-sky-800">{{ __('Save rules') }}</button>
    </form>
</div>
@endsection
