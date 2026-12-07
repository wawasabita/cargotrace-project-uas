@extends('layouts.app')
@section('title', __('Register'))
@section('content')
<div class="mx-auto mt-6 max-w-md rounded-lg border border-slate-200 bg-white p-8 shadow-sm">
    <h1 class="mb-1 text-2xl font-bold text-sky-700">{{ __('Create customer account') }}</h1>
    <p class="mb-6 text-sm text-slate-500">{{ __('Self-registered accounts always get the Customer role.') }}</p>
    <form method="POST" action="{{ url('/register') }}" class="space-y-4">
        @csrf
        <x-field name="name" label="Name" />
        <x-field name="email" label="Email" type="email" />
        <x-field name="password" label="Password" type="password" />
        <x-field name="password_confirmation" label="Confirm password" type="password" />
        <button type="submit" class="w-full rounded-md bg-sky-700 px-4 py-2 font-semibold text-white hover:bg-sky-800">{{ __('Register') }}</button>
    </form>
    <p class="mt-4 text-sm text-slate-500">{{ __('Already registered?') }} <a href="{{ route('login') }}" class="text-sky-700 underline">{{ __('Log in') }}</a></p>
</div>
@endsection
