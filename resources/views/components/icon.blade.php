@props(['name'])
<svg {{ $attributes->merge(['class' => 'size-5 shrink-0']) }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
    @switch($name)
        @case('dashboard') <path d="M4 4h6v7H4zM14 4h6v4h-6zM14 12h6v8h-6zM4 15h6v5H4z" /> @break
        @case('users') <path d="M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM2 21a7 7 0 0 1 14 0M16 3.5a4 4 0 0 1 0 7M18.5 14.5A7 7 0 0 1 22 21" /> @break
        @case('key') <path d="M8 19a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM11 12l9-9M16 7l3 3" /> @break
        @case('clipboard') <path d="M9 4H5v17h14V4h-4M9 2.5h6v4H9zM9 12h6M9 16h4" /> @break
        @case('list') <path d="M9 6h12M9 12h12M9 18h12M4 6h.01M4 12h.01M4 18h.01" /> @break
        @case('building') <path d="M3 21h18M5 21V9l7-5 7 5v12M10 21v-5h4v5M9 11h.01M15 11h.01" /> @break
        @case('download') <path d="M12 3v12M7 10l5 5 5-5M4 20h16" /> @break
        @case('archive') <path d="M3 4h18v5H3zM5 9v11h14V9M10 13h4" /> @break
        @case('shield') <path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6zM9 12l2 2 4-4" /> @break
        @case('sliders') <path d="M4 7h9M17 7h3M4 17h3M11 17h9M13 7a2 2 0 1 0 4 0 2 2 0 0 0-4 0zM7 17a2 2 0 1 0 4 0 2 2 0 0 0-4 0z" /> @break
        @case('clock') <path d="M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18zM12 7v5l3 2" /> @break
        @case('logout') <path d="M10 4H5v16h5M15 8l4 4-4 4M19 12H9" /> @break
        @case('menu') <path d="M4 6h16M4 12h16M4 18h16" /> @break
        @case('close') <path d="M6 6l12 12M18 6L6 18" /> @break
    @endswitch
</svg>
