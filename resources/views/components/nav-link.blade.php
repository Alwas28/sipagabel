@props(['route', 'icon', 'pattern' => null])
@php($isActive = request()->routeIs($pattern ?? $route))
<a href="{{ route($route) }}" @if ($isActive) aria-current="page" @endif @class([
    'flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-brand-600',
    'bg-brand-600 text-white' => $isActive,
    'text-slate-700 hover:bg-slate-100' => ! $isActive,
])>
    <x-icon :name="$icon" />
    {{ $slot }}
</a>
