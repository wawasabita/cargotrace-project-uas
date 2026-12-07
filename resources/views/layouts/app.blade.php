<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'CargoTrace') · CargoTrace</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="min-h-screen bg-slate-50 text-slate-800">
@php($currentLocale = app()->getLocale())
@auth
    @php($unread = auth()->user()->appNotifications()->whereNull('read_at')->count())
    <header class="border-b border-slate-200 bg-white">
        <div class="mx-auto flex max-w-7xl flex-wrap items-center gap-x-6 gap-y-2 px-4 py-3">
            <a href="{{ route('dashboard') }}" class="text-lg font-bold text-sky-700">CargoTrace</a>
            <nav class="flex flex-wrap gap-4 text-sm font-medium text-slate-600">
                <a href="{{ route('dashboard') }}" class="hover:text-sky-700 {{ request()->routeIs('dashboard') ? 'text-sky-700 font-semibold' : '' }}">{{ __('Dashboard') }}</a>
                <a href="{{ route('shipments.index') }}" class="hover:text-sky-700 {{ request()->routeIs('shipments.*') ? 'text-sky-700 font-semibold' : '' }}">{{ __('Shipments') }}</a>
                @if(auth()->user()->isStaff())
                    <a href="{{ route('exceptions.index') }}" class="hover:text-sky-700 {{ request()->routeIs('exceptions.*') ? 'text-sky-700 font-semibold' : '' }}">{{ __('Exceptions') }}</a>
                    <a href="{{ route('corridors.index') }}" class="hover:text-sky-700 {{ request()->routeIs('corridors.*') ? 'text-sky-700 font-semibold' : '' }}">{{ __('Corridors') }}</a>
                    <a href="{{ route('carriers.index') }}" class="hover:text-sky-700 {{ request()->routeIs('carriers.*') ? 'text-sky-700 font-semibold' : '' }}">{{ __('Carriers') }}</a>
                    <a href="{{ route('locations.index') }}" class="hover:text-sky-700 {{ request()->routeIs('locations.*') ? 'text-sky-700 font-semibold' : '' }}">{{ __('Locations') }}</a>
                @endif
                @can('manage-users')
                    <a href="{{ route('users.index') }}" class="hover:text-sky-700 {{ request()->routeIs('users.*') ? 'text-sky-700 font-semibold' : '' }}">{{ __('Users') }}</a>
                @endcan
                @can('manage-settings')
                    <a href="{{ route('settings.edit') }}" class="hover:text-sky-700 {{ request()->routeIs('settings.*') ? 'text-sky-700 font-semibold' : '' }}">{{ __('Settings') }}</a>
                @endcan
                @can('view-audit-logs')
                    <a href="{{ route('audit.index') }}" class="hover:text-sky-700 {{ request()->routeIs('audit.*') ? 'text-sky-700 font-semibold' : '' }}">{{ __('Audit log') }}</a>
                @endcan
            </nav>
            <div class="ml-auto flex flex-wrap items-center gap-3 text-sm">
                <form method="POST" action="{{ route('locale.update') }}" class="inline-flex overflow-hidden rounded-md border border-slate-300 text-xs">
                    @csrf
                    <button type="submit" name="locale" value="en" class="px-2 py-1 {{ $currentLocale === 'en' ? 'bg-sky-700 font-semibold text-white' : 'bg-white text-slate-600 hover:bg-slate-50' }}">EN</button>
                    <button type="submit" name="locale" value="id" class="border-l border-slate-300 px-2 py-1 {{ $currentLocale === 'id' ? 'bg-sky-700 font-semibold text-white' : 'bg-white text-slate-600 hover:bg-slate-50' }}">ID</button>
                </form>
                <a href="{{ route('notifications.index') }}" class="text-slate-600 hover:text-sky-700">
                    {{ __('Notifications') }}
                    @if($unread > 0)
                        <span class="ml-1 rounded-full bg-rose-600 px-2 py-0.5 text-xs font-semibold text-white">{{ $unread }}</span>
                    @endif
                </a>
                <span class="text-slate-500">{{ auth()->user()->name }} · {{ auth()->user()->role->label() }}</span>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="rounded-md border border-slate-300 px-3 py-1 text-slate-700 hover:bg-slate-100">{{ __('Log out') }}</button>
                </form>
            </div>
        </div>
    </header>
@else
    <div class="mx-auto flex max-w-7xl justify-end px-4 pt-4">
        <form method="POST" action="{{ route('locale.update') }}" class="inline-flex overflow-hidden rounded-md border border-slate-300 text-xs">
            @csrf
            <button type="submit" name="locale" value="en" class="px-2.5 py-1 {{ $currentLocale === 'en' ? 'bg-sky-700 font-semibold text-white' : 'bg-white text-slate-600 hover:bg-slate-50' }}">EN</button>
            <button type="submit" name="locale" value="id" class="border-l border-slate-300 px-2.5 py-1 {{ $currentLocale === 'id' ? 'bg-sky-700 font-semibold text-white' : 'bg-white text-slate-600 hover:bg-slate-50' }}">ID</button>
        </form>
    </div>
@endauth

<main class="mx-auto max-w-7xl px-4 py-6">
    @if(session('status'))
        <div class="mb-4 rounded-md bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>
    @endif
    @if($errors->any())
        <div class="mb-4 rounded-md bg-rose-50 px-4 py-3 text-sm text-rose-800">
            <ul class="list-inside list-disc">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif
    @yield('content')
</main>
@stack('scripts')
</body>
</html>
