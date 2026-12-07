@extends('layouts.app')
@section('title', __('Users'))
@section('content')
<h1 class="mb-4 text-2xl font-bold">{{ __('Users') }}</h1>
<div class="overflow-x-auto rounded-lg border border-slate-200 bg-white">
    <table class="w-full text-left text-sm">
        <thead class="bg-slate-50 text-xs uppercase text-slate-500">
            <tr><th class="px-4 py-3">{{ __('Name') }}</th><th>{{ __('Email') }}</th><th>{{ __('Role') }}</th><th></th></tr>
        </thead>
        <tbody>
        @foreach($users as $user)
            <tr class="border-t border-slate-100">
                <td class="px-4 py-3 font-medium">{{ $user->name }}</td>
                <td>{{ $user->email }}</td>
                <td colspan="2">
                    @if($user->id === auth()->id())
                        <span class="text-slate-500">{{ $user->role->label() }} ({{ __('you') }})</span>
                    @else
                        <form method="POST" action="{{ route('users.update', $user) }}" class="flex items-center gap-2">
                            @csrf @method('PATCH')
                            <select name="role" class="rounded-md border border-slate-300 bg-white px-2 py-1 text-sm">
                                @foreach($roles as $role)
                                    <option value="{{ $role->value }}" @selected($user->role === $role)>{{ $role->label() }}</option>
                                @endforeach
                            </select>
                            <button type="submit" class="rounded-md border border-slate-300 px-3 py-1 text-sm hover:bg-slate-100">{{ __('Save') }}</button>
                        </form>
                    @endif
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $users->links() }}</div>
@endsection
