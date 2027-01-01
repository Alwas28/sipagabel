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
        @case('eye') <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12zM12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6z" /> @break
        @case('ear') <path d="M6 8.5a6.5 6.5 0 1 1 13 0c0 6-6 6-6 10a3.5 3.5 0 1 1-7 0M15 8.5a2.5 2.5 0 0 0-5 0v1a2 2 0 1 1 0 4" /> @break
        @case('hand') <path d="M18 11V6a2 2 0 0 0-4 0M14 10V4a2 2 0 0 0-4 0v2M10 10.5V6a2 2 0 0 0-4 0v8M18 8a2 2 0 1 1 4 0v6a8 8 0 0 1-8 8h-2c-2.8 0-4.5-.86-5.99-2.34l-3.6-3.6a2 2 0 0 1 2.83-2.82L7 15" /> @break
        @case('close') <path d="M6 6l12 12M18 6L6 18" /> @break
    @endswitch
</svg>
