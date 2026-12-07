@extends('layouts.app')
@section('title', __('Edit carrier'))
@section('content')
<h1 class="mb-4 text-2xl font-bold">{{ __('Edit carrier') }}</h1>
<form method="POST" action="{{ route('carriers.update', $carrier) }}" class="max-w-xl space-y-4 rounded-lg border border-slate-200 bg-white p-6">
    @csrf @method('PUT')
    <x-field name="name" label="Name" :value="$carrier->name" />
    <x-field name="code" label="Code" :value="$carrier->code" />
    <x-field name="contact_email" label="Contact email" type="email" :value="$carrier->contact_email" :required="false" />
    <label class="flex items-center gap-2 text-sm text-slate-600">
        <input type="hidden" name="is_active" value="0">
        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $carrier->is_active)) > {{ __('Active') }}
    </label>
    <div class="flex gap-2">
        <button type="submit" class="rounded-md bg-sky-700 px-4 py-2 text-sm font-semibold text-white hover:bg-sky-800">{{ __('Save') }}</button>
        <a href="{{ route('carriers.index') }}" class="rounded-md border border-slate-300 px-4 py-2 text-sm text-slate-700 hover:bg-slate-100">{{ __('Cancel') }}</a>
    </div>
</form>
@endsection
