@extends('layouts.app')
@section('title', __('Carriers'))
@section('content')
<h1 class="mb-4 text-2xl font-bold">{{ __('Carriers') }}</h1>

@can('manage-master-data')
    <form method="POST" action="{{ route('carriers.store') }}" class="mb-6 grid gap-3 rounded-lg border border-slate-200 bg-white p-4 md:grid-cols-5">
        @csrf
        <x-field name="name" label="Name" />
        <x-field name="code" label="Code" />
        <x-field name="contact_email" label="Contact email" type="email" :required="false" />
        <div class="flex items-end">
            <label class="flex items-center gap-2 text-sm text-slate-600">
                <input type="hidden" name="is_active" value="0">
                <input type="checkbox" name="is_active" value="1" checked> {{ __('Active') }}
            </label>
        </div>
        <div class="flex items-end">
            <button type="submit" class="w-full rounded-md bg-sky-700 px-4 py-2 text-sm font-semibold text-white hover:bg-sky-800">{{ __('Add carrier') }}</button>
        </div>
    </form>
@endcan

<div class="overflow-x-auto rounded-lg border border-slate-200 bg-white">
    <table class="w-full text-left text-sm">
        <thead class="bg-slate-50 text-xs uppercase text-slate-500">
            <tr><th class="px-4 py-3">{{ __('Name') }}</th><th>{{ __('Code') }}</th><th>{{ __('Email') }}</th><th>{{ __('Active') }}</th><th>{{ __('Shipments') }}</th><th></th></tr>
        </thead>
        <tbody>
        @foreach($carriers as $carrier)
            <tr class="border-t border-slate-100">
                <td class="px-4 py-3 font-medium">{{ $carrier->name }}</td>
                <td>{{ $carrier->code }}</td>
                <td>{{ $carrier->contact_email ?? '-' }}</td>
                <td>{{ $carrier->is_active ? __('Yes') : __('No') }}</td>
                <td>{{ $carrier->shipments_count }}</td>
                <td class="space-x-2 whitespace-nowrap">
                    @can('manage-master-data')
                        <a href="{{ route('carriers.edit', $carrier) }}" class="text-sky-700 underline">{{ __('Edit') }}</a>
                        <form method="POST" action="{{ route('carriers.destroy', $carrier) }}" class="inline" onsubmit="return confirm(@json(__('Delete this carrier?')))">
                            @csrf @method('DELETE')
                            <button type="submit" class="text-rose-700 underline">{{ __('Delete') }}</button>
                        </form>
                    @endcan
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $carriers->links() }}</div>
@endsection
