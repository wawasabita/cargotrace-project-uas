@extends('layouts.app')
@section('title', __('Edit location'))
@section('content')
<h1 class="mb-4 text-2xl font-bold">{{ __('Edit location') }}</h1>
<form method="POST" action="{{ route('locations.update', $location) }}" class="max-w-xl space-y-4 rounded-lg border border-slate-200 bg-white p-6">
    @csrf @method('PUT')
    <x-field name="name" label="Name" :value="$location->name" />
    <x-field name="code" label="Code" :value="$location->code" />
    <x-select name="type" label="Type" :options="['port' => __('Port'), 'airport' => __('Airport'), 'warehouse' => __('Warehouse'), 'hub' => __('Hub')]" :value="$location->type" />
    <x-field name="city" label="City" :value="$location->city" />
    <x-field name="country" label="Country" :value="$location->country" />
    <x-field name="latitude" label="Latitude" type="number" step="any" :value="$location->latitude" />
    <x-field name="longitude" label="Longitude" type="number" step="any" :value="$location->longitude" />
    <div class="flex gap-2">
        <button type="submit" class="rounded-md bg-sky-700 px-4 py-2 text-sm font-semibold text-white hover:bg-sky-800">{{ __('Save') }}</button>
        <a href="{{ route('locations.index') }}" class="rounded-md border border-slate-300 px-4 py-2 text-sm text-slate-700 hover:bg-slate-100">{{ __('Cancel') }}</a>
    </div>
</form>
@endsection
