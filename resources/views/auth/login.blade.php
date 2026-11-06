@extends('layouts.app')
@section('title', 'Log in')
@section('content')
<div class="mx-auto mt-10 max-w-md rounded-lg border border-slate-200 bg-white p-8 shadow-sm">
    <h1 class="mb-1 text-2xl font-bold text-sky-700">CargoTrace</h1>
    <p class="mb-6 text-sm text-slate-500">Global shipment visibility and tracking platform.</p>
    <form method="POST" action="{{ url('/login') }}" class="space-y-4">
        @csrf
        <x-field name="email" label="Email" type="email" />
        <x-field name="password" label="Password" type="password" />
        <label class="flex items-center gap-2 text-sm text-slate-600">
            <input type="checkbox" name="remember" value="1"> Remember me
        </label>
        <button type="submit" class="w-full rounded-md bg-sky-700 px-4 py-2 font-semibold text-white hover:bg-sky-800">Log in</button>
    </form>
    <p class="mt-4 text-sm text-slate-500">Customer without an account? <a href="{{ route('register') }}" class="text-sky-700 underline">Register</a></p>
    <div class="mt-6 rounded-md bg-slate-50 p-3 text-xs text-slate-500">
        Demo accounts (password: <code>password</code>): admin@cargotrace.test, operator@cargotrace.test, customer@cargotrace.test
    </div>
</div>
@endsection
