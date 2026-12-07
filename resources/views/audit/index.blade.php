@extends('layouts.app')
@section('title', __('Audit log'))
@section('content')
<h1 class="mb-4 text-2xl font-bold">{{ __('Audit log') }}</h1>
<div class="overflow-x-auto rounded-lg border border-slate-200 bg-white">
    <table class="w-full text-left text-sm">
        <thead class="bg-slate-50 text-xs uppercase text-slate-500">
            <tr><th class="px-4 py-3">{{ __('Time (UTC)') }}</th><th>{{ __('Actor') }}</th><th>{{ __('Action') }}</th><th>{{ __('Entity') }}</th><th>{{ __('Changes') }}</th></tr>
        </thead>
        <tbody>
        @forelse($logs as $log)
            <tr class="border-t border-slate-100 align-top">
                <td class="whitespace-nowrap px-4 py-3">{{ $log->created_at->format('Y-m-d H:i:s') }}</td>
                <td>{{ $log->user?->name ?? __('System') }}</td>
                <td><code class="text-xs">{{ $log->action }}</code></td>
                <td>{{ $log->entity_type }} #{{ $log->entity_id }}</td>
                <td class="max-w-md break-words text-xs text-slate-500">
                    @if($log->old_values)<div>{{ __('from:') }} {{ json_encode($log->old_values) }}</div>@endif
                    @if($log->new_values)<div>{{ __('to:') }} {{ json_encode($log->new_values) }}</div>@endif
                </td>
            </tr>
        @empty
            <tr><td colspan="5" class="px-4 py-6 text-slate-500">{{ __('No audit entries yet.') }}</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $logs->links() }}</div>
@endsection
