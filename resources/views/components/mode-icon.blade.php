@props(['mode' => 'sea'])
@php
    $value = $mode instanceof \BackedEnum ? $mode->value : strtolower((string) $mode);
@endphp
@switch($value)
    @case('air')
        <svg {{ $attributes->merge(['class' => 'h-4 w-4 shrink-0 text-slate-500']) }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M17.8 19.2 16 11l3.5-3.5C21 6 21.5 4 21 3c-1-.5-3 0-4.5 1.5L13 8 4.8 6.2c-.5-.1-.9.1-1.1.5l-.3.5c-.2.5-.1 1 .3 1.3L9 12l-2 3H4l-1 1 3 2 2 3 1-1v-3l3-2 3.5 5.3c.3.4.8.5 1.3.3l.5-.2c.4-.3.6-.7.5-1.2z" />
        </svg>
        @break
    @case('land')
        <svg {{ $attributes->merge(['class' => 'h-4 w-4 shrink-0 text-slate-500']) }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M10 17h4V5H2v12h3" />
            <path d="M14 9h4l4 4v4h-3" />
            <circle cx="7.5" cy="17.5" r="2.5" />
            <circle cx="17.5" cy="17.5" r="2.5" />
        </svg>
        @break
    @case('multimodal')
        <svg {{ $attributes->merge(['class' => 'h-4 w-4 shrink-0 text-slate-500']) }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M7 7h10v10H7z" />
            <path d="M3 12h4" />
            <path d="M17 12h4" />
            <path d="M12 3v4" />
            <path d="M12 17v4" />
        </svg>
        @break
    @default
        <svg {{ $attributes->merge(['class' => 'h-4 w-4 shrink-0 text-slate-500']) }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M2 21c.6.5 1.2 1 2.5 1 2.5 0 2.5-2 5-2 1.3 0 1.9.5 2.5 1 .6-.5 1.2-1 2.5-1 2.5 0 2.5 2 5 2 1.3 0 1.9-.5 2.5-1" />
            <path d="M19.38 20A11.6 11.6 0 0 0 21 14l-9-4-9 4c0 2.9.94 5.34 2.81 7.76" />
            <path d="M12 10V4" />
            <path d="M8 8v-3a1 1 0 0 1 1-1h6a1 1 0 0 1 1 1v3" />
        </svg>
@endswitch
