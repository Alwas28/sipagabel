@props(['route', 'pattern' => null])
@php($isActive = request()->routeIs($pattern ?? $route))
<a href="{{ route($route) }}" @if ($isActive) aria-current="page" @endif @class([
    'rounded-lg px-3 py-2 text-sm font-medium',
    'bg-brand-50 text-brand-700' => $isActive,
    'text-slate-600 hover:bg-slate-100' => ! $isActive,
])>{{ $slot }}</a>
