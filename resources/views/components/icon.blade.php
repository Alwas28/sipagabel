@props(['name'])
<svg {{ $attributes->merge(['class' => 'size-5 shrink-0']) }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
    @switch($name)
        @case('dashboard') <path d="M4 4h6v7H4zM14 4h6v4h-6zM14 12h6v8h-6zM4 15h6v5H4z" /> @break
        @case('users') <path d="M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM2 21a7 7 0 0 1 14 0M16 3.5a4 4 0 0 1 0 7M18.5 14.5A7 7 0 0 1 22 21" /> @break
        @case('key') <path d="M8 19a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM11 12l9-9M16 7l3 3" /> @break
        @case('logout') <path d="M10 4H5v16h5M15 8l4 4-4 4M19 12H9" /> @break
        @case('menu') <path d="M4 6h16M4 12h16M4 18h16" /> @break
        @case('close') <path d="M6 6l12 12M18 6L6 18" /> @break
    @endswitch
</svg>
