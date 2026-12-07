@props(['status'])
@php
    $value = $status instanceof \BackedEnum ? $status->value : (string) $status;
    $classes = match ($value) {
        'CREATED' => 'bg-slate-100 text-slate-700',
        'BOOKED' => 'bg-indigo-100 text-indigo-700',
        'PICKED_UP' => 'bg-amber-100 text-amber-800',
        'IN_TRANSIT' => 'bg-sky-100 text-sky-800',
        'DELIVERED' => 'bg-emerald-100 text-emerald-800',
        'CANCELLED' => 'bg-zinc-200 text-zinc-700',
        'OPEN' => 'bg-rose-100 text-rose-800',
        'INVESTIGATING' => 'bg-amber-100 text-amber-800',
        'RESOLVED' => 'bg-emerald-100 text-emerald-800',
        'ACTIVE' => 'bg-emerald-100 text-emerald-800',
        'RESTRICTED' => 'bg-amber-100 text-amber-800',
        'BLOCKED' => 'bg-rose-100 text-rose-800',
        default => 'bg-slate-100 text-slate-700',
    };
@endphp
<span class="inline-block rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $classes }}">{{ __(str_replace('_', ' ', $value)) }}</span>