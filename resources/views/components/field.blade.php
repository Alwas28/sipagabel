@props(['name', 'label', 'type' => 'text', 'value' => null, 'hint' => null])
<div class="flex flex-col gap-1.5">
    <label for="{{ $name }}" class="text-sm font-medium text-slate-700">{{ $label }}</label>
    <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}"
        @if ($type !== 'password') value="{{ old($name, $value) }}" @endif
        @error($name) aria-invalid="true" @enderror
        @if ($hint || $errors->has($name)) aria-describedby="{{ $name }}-help" @endif
        {{ $attributes->merge(['class' => 'w-full rounded-lg border bg-white px-3 py-2 text-base focus:outline-2 focus:outline-brand-600 '.($errors->has($name) ? 'border-red-500' : 'border-slate-300')]) }}>
    @if ($errors->has($name))
        <p id="{{ $name }}-help" class="text-sm text-red-700">{{ $errors->first($name) }}</p>
    @elseif ($hint)
        <p id="{{ $name }}-help" class="text-sm text-slate-500">{{ $hint }}</p>
    @endif
</div>
