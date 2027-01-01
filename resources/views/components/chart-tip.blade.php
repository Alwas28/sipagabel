@props(['text'])
<span aria-hidden="true" {{ $attributes->merge(['class' => 'pointer-events-none absolute bottom-full z-10 mb-2 hidden w-max max-w-52 rounded-lg bg-slate-900 px-3 py-2 text-xs font-normal text-white shadow-lg group-hover:block group-focus-visible:block']) }}>{{ $text }}</span>
