@extends('layouts.app')
@section('title', __('Log in'))
@section('content')
<div class="mx-auto mt-6 max-w-md rounded-lg border border-slate-200 bg-white p-8 shadow-sm">
    <h1 class="mb-1 text-2xl font-bold text-sky-700">CargoTrace</h1>
    <p class="mb-6 text-sm text-slate-500">{{ __('Global shipment visibility and tracking platform.') }}</p>
    <form method="POST" action="{{ url('/login') }}" class="space-y-4">
        @csrf
        <x-field name="email" label="Email" type="email" />
        <x-field name="password" label="Password" type="password" />
        <label class="flex items-center gap-2 text-sm text-slate-600">
            <input type="checkbox" name="remember" value="1"> {{ __('Remember me') }}
        </label>
        <button type="submit" class="w-full rounded-md bg-sky-700 px-4 py-2 font-semibold text-white hover:bg-sky-800">{{ __('Log in') }}</button>
    </form>
    <p class="mt-4 text-sm text-slate-500">{{ __('Customer without an account?') }} <a href="{{ route('register') }}" class="text-sky-700 underline">{{ __('Register') }}</a></p>
    <div class="mt-6 rounded-md border border-slate-200 bg-slate-50 p-3 text-xs text-slate-600">
        <div class="mb-2 font-medium text-slate-700">{{ __('Quick fill demo accounts (password: password)') }}</div>
        <div class="flex flex-wrap gap-2">
            @foreach([
                [__('Admin'), 'admin@cargotrace.test'],
                [__('Operator'), 'operator@cargotrace.test'],
                [__('Customer'), 'customer@cargotrace.test'],
            ] as [$roleLabel, $email])
                <button type="button"
                        data-fill-email="{{ $email }}"
                        class="rounded border border-slate-300 bg-white px-2.5 py-1 text-slate-700 hover:border-sky-600 hover:text-sky-700">
                    {{ $roleLabel }}
                </button>
            @endforeach
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.querySelectorAll('[data-fill-email]').forEach((button) => {
        button.addEventListener('click', () => {
            document.getElementById('email').value = button.getAttribute('data-fill-email');
            document.getElementById('password').value = 'password';
        });
    });
</script>
@endpush
