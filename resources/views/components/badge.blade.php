@props(['tone' => 'slate'])
<span {{ $attributes->merge(['class' => 'inline-flex w-fit rounded-full px-2 py-0.5 text-xs font-medium whitespace-nowrap '.match ($tone) {
    'brand' => 'bg-brand-50 text-brand-700',
    'green' => 'bg-emerald-50 text-emerald-800',
    'amber' => 'bg-amber-50 text-amber-800',
    'slate' => 'bg-slate-100 text-slate-700',
}]) }}>{{ $slot }}</span>
