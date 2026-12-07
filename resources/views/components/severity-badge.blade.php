@props(['severity' => null])
@php
    $value = $severity instanceof \App\Enums\Severity ? $severity->value : $severity;
    $classes = match ($value) {
        'LOW' => 'bg-yellow-100 text-yellow-800',
        'MEDIUM' => 'bg-orange-100 text-orange-800',
        'HIGH' => 'bg-rose-100 text-rose-800',
        default => 'bg-slate-100 text-slate-600',
    };
@endphp
<span class="inline-block rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $classes }}">{{ __($value ?? 'NONE') }}</span>
