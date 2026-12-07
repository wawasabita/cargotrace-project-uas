@props(['name', 'label', 'options', 'value' => null, 'placeholder' => null, 'required' => true])
<div>
    <label for="{{ $name }}" class="mb-1 block text-sm font-medium text-slate-700">{{ __($label) }}</label>
    <select id="{{ $name }}" name="{{ $name }}" @required($required)
            {{ $attributes->merge(['class' => 'w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm focus:border-sky-500 focus:outline-none']) }}>
        @if($placeholder !== null)
            <option value="">{{ __($placeholder) }}</option>
        @endif
        @foreach($options as $key => $text)
            <option value="{{ $key }}" @selected((string) old($name, $value) === (string) $key)>{{ $text }}</option>
        @endforeach
    </select>
    @error($name)
        <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
    @enderror
</div>
