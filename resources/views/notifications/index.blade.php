@extends('layouts.app')
@section('title', __('Notifications'))
@section('content')
<div class="mb-4 flex items-center justify-between">
    <h1 class="text-2xl font-bold">{{ __('Notifications') }}</h1>
    <form method="POST" action="{{ route('notifications.readAll') }}">
        @csrf
        <button type="submit" class="rounded-md border border-slate-300 px-4 py-2 text-sm hover:bg-slate-100">{{ __('Mark all as read') }}</button>
    </form>
</div>

<div class="space-y-2">
    @forelse($notifications as $notification)
        <div class="flex items-start justify-between gap-4 rounded-lg border bg-white p-4 {{ $notification->read_at ? 'border-slate-200' : 'border-sky-300' }}">
            <div>
                <div class="font-medium">{{ $notification->title }}</div>
                <p class="text-sm text-slate-600">{{ $notification->message }}</p>
                <div class="mt-1 text-xs text-slate-400">
                    {{ $notification->created_at->format('Y-m-d H:i') }} UTC
                    @if($notification->shipment)
                        · <a class="text-sky-700 underline" href="{{ route('shipments.show', $notification->shipment) }}">{{ __('Open shipment') }}</a>
                    @endif
                </div>
            </div>
            @unless($notification->read_at)
                <form method="POST" action="{{ route('notifications.read', $notification) }}">
                    @csrf
                    <button type="submit" class="whitespace-nowrap text-sm text-sky-700 underline">{{ __('Mark as read') }}</button>
                </form>
            @endunless
        </div>
    @empty
        <p class="text-slate-500">{{ __('You have no notifications.') }}</p>
    @endforelse
</div>
<div class="mt-4">{{ $notifications->links() }}</div>
@endsection
